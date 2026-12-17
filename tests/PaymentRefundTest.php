<?php
/**
 * Regression coverage for transactional, tenant-scoped payment refunds.
 */
class PaymentRefundTest
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function run(): array
    {
        $results = [];
        $schoolId = 1;
        $studentId = 2; // isolated fixture student
        $actorId = 4;   // isolated fixture school administrator
        $suffix = strtoupper(bin2hex(random_bytes(5)));
        $invoiceNumber = 'RFND-' . $suffix;
        $invoiceId = 0;
        $paymentId = 0;
        $requestKey = hash('sha256', 'refund-' . $suffix);
        $secondKey = hash('sha256', 'refund-second-' . $suffix);
        $today = date('Y-m-d');

        $check = static function (string $name, bool $pass) use (&$results): void {
            $results[] = ['name' => $name, 'pass' => $pass];
        };

        try {
            $stmt = $this->pdo->prepare(
                "INSERT INTO invoices
                    (school_id, student_id, fee_structure_id, invoice_number, title, amount, due_date, status, created_by)
                 VALUES (?, ?, NULL, ?, 'Refund regression invoice', 100.00, DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'unpaid', ?)"
            );
            $stmt->execute([$schoolId, $studentId, $invoiceNumber, $actorId]);
            $invoiceId = (int)$this->pdo->lastInsertId();

            $paymentCreated = recordPayment(
                $this->pdo, $schoolId, $invoiceId, 100.00, $today, 'cash',
                'REFUND-' . $suffix, $actorId, 'Refund test payment'
            );
            $check('Refund fixture payment is recorded against the scoped invoice', $paymentCreated === true);
            if (!$paymentCreated) {
                return $results;
            }

            $lookup = $this->pdo->prepare(
                'SELECT id FROM payments WHERE school_id = ? AND invoice_id = ? ORDER BY id DESC LIMIT 1'
            );
            $lookup->execute([$schoolId, $invoiceId]);
            $paymentId = (int)$lookup->fetchColumn();

            $foreignActorRefund = recordRefund(
                $this->pdo, $schoolId, $paymentId, 1.00, $today, 'cash',
                'Cross-tenant actor attempt', 8, hash('sha256', 'foreign-actor-' . $suffix)
            );
            $teacherActorRefund = recordRefund(
                $this->pdo, $schoolId, $paymentId, 1.00, $today, 'cash',
                'Teacher actor attempt', 5, hash('sha256', 'teacher-actor-' . $suffix)
            );
            $check(
                'Refund write helper rejects an administrator actor from another school and a teacher actor',
                $foreignActorRefund === false && $teacherActorRefund === false
                    && getPaymentRefundTotal($this->pdo, $schoolId, $paymentId) < 0.005
            );

            $partial = recordRefund(
                $this->pdo, $schoolId, $paymentId, 40.00, $today, 'cash',
                'Approved partial refund', $actorId, $requestKey
            );
            $check('A valid partial refund is recorded', $partial === true);

            $replay = recordRefund(
                $this->pdo, $schoolId, $paymentId, 40.00, $today, 'cash',
                'Approved partial refund', $actorId, $requestKey
            );
            $totalAfterReplay = getPaymentRefundTotal($this->pdo, $schoolId, $paymentId);
            $check(
                'Repeating the same refund request is idempotent and does not duplicate money',
                $replay === true && abs($totalAfterReplay - 40.00) < 0.005
            );

            $mismatchedReplay = recordRefund(
                $this->pdo, $schoolId, $paymentId, 41.00, $today, 'cash',
                'Changed payload', $actorId, $requestKey
            );
            $check('A reused idempotency key with a different payload is rejected', $mismatchedReplay === false);

            $overRefund = recordRefund(
                $this->pdo, $schoolId, $paymentId, 60.01, $today, 'cash',
                'Must exceed remaining refundable amount', $actorId, $secondKey
            );
            $check('Refunding more than the remaining payment amount is blocked', $overRefund === false);

            $remainingRefund = recordRefund(
                $this->pdo, $schoolId, $paymentId, 60.00, $today, 'bank',
                'Final refund balance', $actorId, $secondKey
            );
            $totalAfterFullRefund = getPaymentRefundTotal($this->pdo, $schoolId, $paymentId);
            $statusStmt = $this->pdo->prepare('SELECT status FROM invoices WHERE id = ? AND school_id = ?');
            $statusStmt->execute([$invoiceId, $schoolId]);
            $invoiceStatus = (string)$statusStmt->fetchColumn();
            $check(
                'A second partial refund can exhaust the remaining balance and recalculate invoice status',
                $remainingRefund === true && abs($totalAfterFullRefund - 100.00) < 0.005
                    && in_array($invoiceStatus, ['unpaid', 'overdue'], true)
            );

            $foreignTenantRefund = recordRefund(
                $this->pdo, 2, $paymentId, 1.00, $today, 'cash',
                'Cross-tenant attempt', 8, hash('sha256', 'foreign-' . $suffix)
            );
            $check('A different school cannot refund this payment', $foreignTenantRefund === false);

            $this->pdo->prepare("UPDATE invoices SET status = 'cancelled' WHERE id = ? AND school_id = ?")
                ->execute([$invoiceId, $schoolId]);
            $cancelledRefund = recordRefund(
                $this->pdo, $schoolId, $paymentId, 1.00, $today, 'cash',
                'Cancelled invoice attempt', $actorId, hash('sha256', 'cancelled-' . $suffix)
            );
            $check('Refunds against a cancelled invoice are rejected', $cancelledRefund === false);
        } finally {
            if ($invoiceId > 0) {
                $this->pdo->prepare('DELETE FROM payment_refunds WHERE school_id = ? AND invoice_id = ?')
                    ->execute([$schoolId, $invoiceId]);
                $this->pdo->prepare('DELETE FROM payments WHERE school_id = ? AND invoice_id = ?')
                    ->execute([$schoolId, $invoiceId]);
                $this->pdo->prepare('DELETE FROM invoices WHERE school_id = ? AND id = ?')
                    ->execute([$schoolId, $invoiceId]);
            }
        }

        return $results;
    }
}
