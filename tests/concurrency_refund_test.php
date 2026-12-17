<?php
/**
 * Two real PHP processes compete to refund the same payment.
 *
 * Both attempt a 70 refund against a 100 payment. The invoice row lock must
 * allow only one distinct request to succeed and must prevent over-refunding.
 *
 * Run after the test fixtures are loaded:
 * APP_ENV=test DB_NAME_TEST=... php tests/concurrency_refund_test.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';

$failed = 0;
$passed = 0;

function refundConcurrencyCheck(string $name, bool $ok): void
{
    global $failed, $passed;
    if ($ok) {
        $passed++;
        echo "[PASS] {$name}\n";
        return;
    }
    $failed++;
    echo "[FAIL] {$name}\n";
}

$student = $pdo->query(
    "SELECT id, school_id FROM students WHERE school_id IS NOT NULL ORDER BY id LIMIT 1"
)->fetch(PDO::FETCH_ASSOC);
if (!$student) {
    fwrite(STDERR, "No student fixture found. Run tests/run_tests.php first.\n");
    exit(1);
}

$schoolId = (int)$student['school_id'];
$studentId = (int)$student['id'];
$actorStmt = $pdo->prepare(
    "SELECT id FROM users
     WHERE school_id = ? AND role IN ('school_admin', 'admin') AND is_active = 1
     ORDER BY id LIMIT 1"
);
$actorStmt->execute([$schoolId]);
$actorId = (int)$actorStmt->fetchColumn();
if ($actorId <= 0) {
    fwrite(STDERR, "No school-management actor fixture found.\n");
    exit(1);
}

$suffix = bin2hex(random_bytes(5));
$invoiceNumber = 'REFCON-' . strtoupper($suffix);
$invoiceId = 0;
$paymentId = 0;
$processes = [];

try {
    $insertInvoice = $pdo->prepare(
        "INSERT INTO invoices
            (school_id, student_id, fee_structure_id, invoice_number, title, amount, due_date, status, created_by)
         VALUES (?, ?, NULL, ?, 'Refund concurrency probe', 100.00, DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'unpaid', ?)"
    );
    $insertInvoice->execute([$schoolId, $studentId, $invoiceNumber, $actorId]);
    $invoiceId = (int)$pdo->lastInsertId();

    $paymentOk = recordPayment(
        $pdo,
        $schoolId,
        $invoiceId,
        100.00,
        date('Y-m-d'),
        'cash',
        'REFCON-PAY-' . $suffix,
        $actorId,
        'Refund concurrency test payment'
    );
    refundConcurrencyCheck('test payment created', $paymentOk);
    if (!$paymentOk) {
        exit(1);
    }

    $paymentStmt = $pdo->prepare(
        "SELECT id FROM payments WHERE school_id = ? AND invoice_id = ? ORDER BY id DESC LIMIT 1"
    );
    $paymentStmt->execute([$schoolId, $invoiceId]);
    $paymentId = (int)$paymentStmt->fetchColumn();

    $keys = [
        hash('sha256', 'refund-concurrency-a-' . $suffix),
        hash('sha256', 'refund-concurrency-b-' . $suffix),
    ];
    $pipesByProcess = [];

    foreach ($keys as $key) {
        $command = escapeshellarg(PHP_BINARY)
            . ' ' . escapeshellarg(__DIR__ . '/refund_worker.php')
            . ' ' . $schoolId
            . ' ' . $paymentId
            . ' 70'
            . ' ' . $actorId
            . ' ' . escapeshellarg($key);

        $pipes = [];
        $process = proc_open($command, [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ], $pipes);
        $processes[] = $process;
        $pipesByProcess[] = $pipes;
        if (is_resource($process)) {
            fclose($pipes[0]);
        }
    }

    $codes = [];
    foreach ($processes as $index => $process) {
        if (!is_resource($process)) {
            $codes[] = 99;
            continue;
        }
        // Drain both streams before closing to avoid a blocked child process.
        stream_get_contents($pipesByProcess[$index][1]);
        stream_get_contents($pipesByProcess[$index][2]);
        fclose($pipesByProcess[$index][1]);
        fclose($pipesByProcess[$index][2]);
        $codes[] = proc_close($process);
    }

    $successes = count(array_filter($codes, static fn(int $code): bool => $code === 0));
    refundConcurrencyCheck(
        'two concurrent 70 refunds produce exactly one success against a 100 payment',
        $successes === 1
    );

    $sumStmt = $pdo->prepare(
        "SELECT COALESCE(SUM(amount), 0) FROM payment_refunds
         WHERE school_id = ? AND payment_id = ?"
    );
    $sumStmt->execute([$schoolId, $paymentId]);
    $refunded = round((float)$sumStmt->fetchColumn(), 2);
    refundConcurrencyCheck(
        'concurrent distinct refunds never exceed the original payment',
        $successes === 1 && abs($refunded - 70.00) < 0.005
    );

    // Race two identical retries with the same idempotency key. Both callers
    // should observe success, but the database must contain exactly one refund.
    $idempotencyKey = hash('sha256', 'refund-concurrency-idempotent-' . $suffix);
    $retryProcesses = [];
    $retryPipes = [];
    foreach ([1, 2] as $_) {
        $command = escapeshellarg(PHP_BINARY)
            . ' ' . escapeshellarg(__DIR__ . '/refund_worker.php')
            . ' ' . $schoolId
            . ' ' . $paymentId
            . ' 30'
            . ' ' . $actorId
            . ' ' . escapeshellarg($idempotencyKey)
            . ' 250';
        $pipes = [];
        $process = proc_open($command, [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ], $pipes);
        $retryProcesses[] = $process;
        $retryPipes[] = $pipes;
        if (is_resource($process)) {
            fclose($pipes[0]);
        }
    }

    $retryCodes = [];
    foreach ($retryProcesses as $index => $process) {
        if (!is_resource($process)) {
            $retryCodes[] = 99;
            continue;
        }
        stream_get_contents($retryPipes[$index][1]);
        stream_get_contents($retryPipes[$index][2]);
        fclose($retryPipes[$index][1]);
        fclose($retryPipes[$index][2]);
        $retryCodes[] = proc_close($process);
    }

    $sumStmt->execute([$schoolId, $paymentId]);
    $finalTotal = round((float)$sumStmt->fetchColumn(), 2);
    $keyCountStmt = $pdo->prepare(
        "SELECT COUNT(*) FROM payment_refunds WHERE school_id = ? AND request_key = ?"
    );
    $keyCountStmt->execute([$schoolId, $idempotencyKey]);
    refundConcurrencyCheck(
        'concurrent identical retries both succeed but create exactly one refund row',
        count(array_filter($retryCodes, static fn(int $code): bool => $code === 0)) === 2
            && (int)$keyCountStmt->fetchColumn() === 1
            && abs($finalTotal - 100.00) < 0.005
    );

    $extraRefund = recordRefund(
        $pdo,
        $schoolId,
        $paymentId,
        0.01,
        date('Y-m-d'),
        'cash',
        'Must fail because payment is fully refunded',
        $actorId,
        hash('sha256', 'refund-concurrency-overflow-' . $suffix)
    );
    refundConcurrencyCheck('no additional refund is accepted after the payment is exhausted', $extraRefund === false);
} finally {
    if ($invoiceId > 0) {
        $pdo->prepare('DELETE FROM payment_refunds WHERE school_id = ? AND invoice_id = ?')
            ->execute([$schoolId, $invoiceId]);
        $pdo->prepare('DELETE FROM payments WHERE school_id = ? AND invoice_id = ?')
            ->execute([$schoolId, $invoiceId]);
        $pdo->prepare('DELETE FROM invoices WHERE school_id = ? AND id = ?')
            ->execute([$schoolId, $invoiceId]);
    }
}

echo "\nPassed: {$passed}  Failed: {$failed}\n";
exit($failed === 0 ? 0 : 1);
