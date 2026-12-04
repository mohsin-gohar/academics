<?php
/**
 * Invoice detail and payment history.
 */
$page_title = 'Invoice Details';
require_once __DIR__ . '/../includes/header.php';
requireAuth();

$schoolId = (int)(currentSchoolId() ?? 0);
$invoiceId = (int)($_GET['id'] ?? 0);
if ($schoolId <= 0 || $invoiceId <= 0) { header('Location: ../dashboard.php'); exit; }

$stmt = $pdo->prepare("SELECT i.*, st.full_name, st.student_number FROM invoices i JOIN students st ON st.id = i.student_id AND st.school_id = i.school_id WHERE i.id = ? AND i.school_id = ? LIMIT 1");
$stmt->execute([$invoiceId, $schoolId]);
$invoice = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$invoice) { header('Location: invoices.php'); exit; }

// RBAC: finance/school management only; students/parents only their own records.
$allowed = isSchoolManagement();
if (!$allowed && isStudent()) {
    $own = $pdo->prepare("SELECT id FROM students WHERE id = ? AND user_id = ? AND school_id = ? LIMIT 1");
    $own->execute([(int)$invoice['student_id'], (int)($_SESSION['user_id'] ?? 0), $schoolId]);
    $allowed = (bool)$own->fetchColumn();
}
if (!$allowed && isParent()) {
    $own = $pdo->prepare("SELECT 1 FROM parent_student ps WHERE ps.parent_id = ? AND ps.school_id = ? AND ps.student_id = ? LIMIT 1");
    $own->execute([(int)($_SESSION['user_id'] ?? 0), $schoolId, (int)$invoice['student_id']]);
    $allowed = (bool)$own->fetchColumn();
}
if (!$allowed) { http_response_code(403); exit('Forbidden'); }

$payments = getInvoicePayments($pdo, $schoolId, $invoiceId);
$grossPaid = 0.0;
$refundTotal = 0.0;
foreach ($payments as $p) {
    $grossPaid += (float)$p['amount'];
    $refundTotal += (float)($p['refunded_amount'] ?? 0);
}
$paidTotal = max(0, $grossPaid - $refundTotal);
$refunds = getInvoiceRefunds($pdo, $schoolId, $invoiceId);
$balance = max(0, (float)$invoice['amount'] - $paidTotal);
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h2 class="page-title mb-1"><i class="fas fa-file-invoice me-2 text-primary"></i>Invoice <?php echo e($invoice['invoice_number']); ?></h2>
        <p class="text-muted mb-0 small"><?php echo e($invoice['full_name']); ?> · <?php echo e($invoice['title']); ?></p>
    </div>
    <div class="d-flex gap-2">
        <?php if (isSchoolManagement() && $invoice['status'] !== 'paid' && $invoice['status'] !== 'cancelled'): ?>
        <a href="pay.php?id=<?php echo $invoiceId; ?>" class="btn btn-primary btn-sm"><i class="fas fa-money-bill-wave me-1"></i>Record Payment</a>
        <?php endif; ?>
        <a href="invoices.php" class="btn btn-outline-secondary btn-sm">Back</a>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body"><div class="text-muted small">Amount</div><div class="fw-bold fs-5"><?php echo number_format((float)$invoice['amount'], 2); ?></div></div></div></div>
    <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body"><div class="text-muted small">Net Paid</div><div class="fw-bold fs-5 text-success"><?php echo number_format($paidTotal, 2); ?></div><div class="small text-muted">Refunded: <?php echo number_format($refundTotal, 2); ?></div></div></div></div>
    <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body"><div class="text-muted small">Balance</div><div class="fw-bold fs-5 text-danger"><?php echo number_format($balance, 2); ?></div></div></div></div>
    <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body"><div class="text-muted small">Status</div><div class="fw-bold fs-5"><?php echo e(ucfirst($invoice['status'])); ?></div></div></div></div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-bold">Payment History</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Date</th><th class="text-end">Amount</th><th>Method</th><th>Reference</th><th>Received By</th><th></th></tr></thead>
                <tbody>
                <?php if (empty($payments)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No payments recorded.</td></tr>
                <?php else: foreach ($payments as $p): ?>
                    <tr>
                        <td><?php echo e(formatDate($p['payment_date'])); ?></td>
                        <td class="text-end"><?php echo number_format((float)$p['amount'], 2); ?></td>
                        <td><?php echo e(ucfirst((string)$p['method'])); ?></td>
                        <td class="small text-muted"><?php echo e($p['reference'] ?: '—'); ?></td>
                        <td class="small text-muted"><?php echo e($p['received_by_name'] ?: '—'); ?></td>
                        <td class="text-end d-inline-flex gap-1 justify-content-end">
                            <?php if (isSchoolManagement() && ((float)$p['amount'] - (float)($p['refunded_amount'] ?? 0)) > 0.005): ?>
                                <a class="btn btn-sm btn-outline-warning" href="refund.php?payment_id=<?php echo (int)$p['id']; ?>" title="Refund payment"><i class="fas fa-undo"></i></a>
                            <?php endif; ?>
                            <a class="btn btn-sm btn-outline-primary" href="receipt.php?payment_id=<?php echo (int)$p['id']; ?>"><i class="fas fa-receipt"></i></a>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>


<div class="card border-0 shadow-sm mt-3">
    <div class="card-header bg-white fw-bold">Refund History</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Date</th><th class="text-end">Amount</th><th>Method</th><th>Reason</th><th>Processed By</th></tr></thead>
                <tbody>
                <?php if (!$refunds): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">No refunds recorded.</td></tr>
                <?php else: foreach ($refunds as $refund): ?>
                    <tr>
                        <td><?php echo e(formatDate($refund['refund_date'])); ?></td>
                        <td class="text-end text-danger"><?php echo number_format((float)$refund['amount'], 2); ?></td>
                        <td><?php echo e(ucfirst((string)$refund['method'])); ?></td>
                        <td><?php echo e($refund['reason']); ?></td>
                        <td class="small text-muted"><?php echo e($refund['processed_by_name'] ?: '—'); ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
