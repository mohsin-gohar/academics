<?php
/**
 * Payment receipt (printable).
 */
$page_title = 'Payment Receipt';
require_once __DIR__ . '/../includes/header.php';
requireAuth();

$schoolId = (int)(currentSchoolId() ?? 0);
$paymentId = (int)($_GET['payment_id'] ?? 0);
if ($schoolId <= 0 || $paymentId <= 0) {
    header('Location: ../dashboard.php');
    exit;
}

$receipt = getPaymentReceipt($pdo, $schoolId, $paymentId);
if (!$receipt) {
    http_response_code(404);
    exit('Receipt not found.');
}

// RBAC: finance/school management only; student/parent only own.
$allowed = isSchoolManagement();
if (!$allowed && isStudent()) {
    $stmt = $pdo->prepare("SELECT id FROM students WHERE id = ? AND user_id = ? AND school_id = ? LIMIT 1");
    $stmt->execute([(int)$receipt['student_id'], (int)($_SESSION['user_id'] ?? 0), $schoolId]);
    $allowed = (bool)$stmt->fetchColumn();
}
if (!$allowed && isParent()) {
    $stmt = $pdo->prepare("SELECT 1 FROM parent_student ps JOIN students s ON s.id = ps.student_id AND s.school_id = ps.school_id WHERE ps.parent_id = ? AND ps.school_id = ? AND s.id = ? LIMIT 1");
    $stmt->execute([(int)($_SESSION['user_id'] ?? 0), $schoolId, (int)$receipt['student_id']]);
    $allowed = (bool)$stmt->fetchColumn();
}
if (!$allowed) {
    http_response_code(403);
    exit('Forbidden');
}

$payments = getInvoicePayments($pdo, $schoolId, (int)$receipt['invoice_id']);
$grossPaid = 0.0;
$refundTotal = 0.0;
foreach ($payments as $p) {
    $grossPaid += (float)$p['amount'];
    $refundTotal += (float)($p['refunded_amount'] ?? 0);
}
$paidTotal = max(0, $grossPaid - $refundTotal);
$balance = max(0, (float)$receipt['invoice_amount'] - $paidTotal);
$paymentRefunded = (float)($receipt['refunded_amount'] ?? 0);
$paymentNet = max(0, (float)$receipt['amount'] - $paymentRefunded);
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h2 class="page-title mb-1"><i class="fas fa-receipt me-2 text-primary"></i>Payment Receipt</h2>
        <p class="text-muted mb-0 small">Receipt #<?php echo (int)$receipt['id']; ?> · Invoice <?php echo e($receipt['invoice_number']); ?></p>
    </div>
    <div class="d-flex gap-2">
        <button onclick="window.print()" class="btn btn-outline-secondary btn-sm"><i class="fas fa-print me-1"></i>Print</button>
        <a href="invoices.php" class="btn btn-outline-primary btn-sm">Back</a>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <div class="text-muted small">Student</div>
                <div class="fw-semibold"><?php echo e($receipt['student_name']); ?></div>
                <div class="small text-muted"><?php echo e($receipt['student_number'] ?? ''); ?></div>
            </div>
            <div class="col-md-6 text-md-end">
                <div class="text-muted small">Payment Date</div>
                <div class="fw-semibold"><?php echo e(formatDate($receipt['payment_date'])); ?></div>
                <div class="small text-muted">Method: <?php echo e(ucfirst((string)$receipt['method'])); ?></div>
            </div>
            <div class="col-md-6">
                <div class="text-muted small">Invoice</div>
                <div class="fw-semibold"><?php echo e($receipt['invoice_number']); ?></div>
                <div class="small text-muted"><?php echo e($receipt['invoice_title']); ?></div>
            </div>
            <div class="col-md-6 text-md-end">
                <div class="text-muted small">Amount Paid</div>
                <div class="fs-3 fw-bold text-success"><?php echo number_format($paymentNet, 2); ?></div>
                <?php if ($paymentRefunded > 0): ?><div class="small text-danger">Refunded: <?php echo number_format($paymentRefunded, 2); ?></div><?php endif; ?>
            </div>
        </div>
        <hr>
        <div class="row g-3">
            <div class="col-md-4"><div class="text-muted small">Invoice Total</div><div class="fw-semibold"><?php echo number_format((float)$receipt['invoice_amount'], 2); ?></div></div>
            <div class="col-md-4"><div class="text-muted small">Net Total Paid</div><div class="fw-semibold"><?php echo number_format($paidTotal, 2); ?></div><div class="small text-muted">Total refunded: <?php echo number_format($refundTotal, 2); ?></div></div>
            <div class="col-md-4"><div class="text-muted small">Outstanding Balance</div><div class="fw-semibold"><?php echo number_format($balance, 2); ?></div></div>
        </div>
        <hr>
        <div class="row g-3">
            <div class="col-md-6"><div class="text-muted small">Reference</div><div><?php echo e($receipt['reference'] ?: '—'); ?></div></div>
            <div class="col-md-6"><div class="text-muted small">Received By</div><div><?php echo e($receipt['received_by_name'] ?: '—'); ?></div></div>
            <div class="col-12"><div class="text-muted small">Notes</div><div><?php echo e($receipt['notes'] ?: '—'); ?></div></div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
