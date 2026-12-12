<?php
/**
 * Accountant Dashboard — fee collection, outstanding balances and expenses.
 * Access: accountant, school_admin, admin, super_admin (with school context).
 */
$page_title = 'Accountant Dashboard';
require_once __DIR__ . '/../includes/header.php';
requireAuth();
requireAnyRole(['accountant', 'school_admin', 'admin', 'super_admin']);

$schoolId = (int)(currentSchoolId() ?? 0);
if ($schoolId <= 0) {
    header('Location: ../dashboard.php');
    exit;
}

$kpi = ['invoiced' => 0.0, 'collected' => 0.0, 'outstanding' => 0.0, 'today' => 0.0, 'month' => 0.0, 'pending_expenses' => 0.0];
try {
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM invoices WHERE school_id = ?");
    $stmt->execute([$schoolId]);
    $kpi['invoiced'] = (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM payments WHERE school_id = ?");
    $stmt->execute([$schoolId]);
    $kpi['collected'] = (float)$stmt->fetchColumn();

    $kpi['outstanding'] = max(0, $kpi['invoiced'] - $kpi['collected']);

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM payments WHERE school_id = ? AND payment_date = CURDATE()");
    $stmt->execute([$schoolId]);
    $kpi['today'] = (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM payments WHERE school_id = ? AND payment_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')");
    $stmt->execute([$schoolId]);
    $kpi['month'] = (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE school_id = ? AND status = 'pending'");
    $stmt->execute([$schoolId]);
    $kpi['pending_expenses'] = (float)$stmt->fetchColumn();
} catch (Throwable $ex) {
    error_log('accountant dashboard: ' . $ex->getMessage());
}

$recentPayments = [];
try {
    $stmt = $pdo->prepare("SELECT p.*, i.invoice_number, st.full_name FROM payments p JOIN invoices i ON i.id = p.invoice_id JOIN students st ON st.id = i.student_id WHERE p.school_id = ? ORDER BY p.created_at DESC LIMIT 8");
    $stmt->execute([$schoolId]);
    $recentPayments = $stmt->fetchAll();
} catch (Throwable $ex) {
    error_log('accountant dashboard payments: ' . $ex->getMessage());
}

$cards = [
    ['Invoiced', number_format($kpi['invoiced'], 2), 'fa-file-invoice', 'indigo'],
    ['Collected', number_format($kpi['collected'], 2), 'fa-sack-dollar', 'emerald'],
    ['Outstanding', number_format($kpi['outstanding'], 2), 'fa-triangle-exclamation', 'rose'],
    ["Today's Collection", number_format($kpi['today'], 2), 'fa-hand-holding-dollar', 'amber'],
    ['This Month', number_format($kpi['month'], 2), 'fa-chart-line', 'indigo'],
    ['Pending Expenses', number_format($kpi['pending_expenses'], 2), 'fa-money-bill-wave', 'rose'],
];
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h2 class="page-title mb-1">Accountant Dashboard</h2>
        <p class="text-muted mb-0 small">Fee collection, outstanding balances and expense tracking.</p>
    </div>
    <a href="../accountant/index.php" class="btn btn-primary btn-sm"><i class="fas fa-calculator me-1"></i>Finance Desk</a>
</div>

<div class="row g-3 mb-4">
    <?php foreach ($cards as [$label, $value, $icon, $color]): ?>
    <div class="col-12 col-md-6 col-xl-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="rounded-circle bg-<?php echo $color; ?> bg-opacity-10 text-<?php echo $color; ?> d-flex align-items-center justify-content-center" style="width:46px;height:46px;">
                    <i class="fas <?php echo $icon; ?>"></i>
                </div>
                <div>
                    <div class="text-muted small"><?php echo e($label); ?></div>
                    <div class="fw-bold fs-5"><?php echo e($value); ?></div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0 fw-semibold"><i class="fas fa-receipt me-2 text-primary"></i>Recent Payments</h5>
        <a href="../fees/invoices.php" class="btn btn-sm btn-outline-primary">All Invoices</a>
    </div>
    <div class="card-body p-0">
        <?php if (empty($recentPayments)): ?>
        <div class="text-center text-muted py-5">
            <i class="fas fa-receipt fa-2x mb-2 d-block opacity-50"></i>
            <h6 class="mb-0">No payments recorded yet</h6>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Invoice</th><th>Student</th><th class="text-end">Amount</th><th>Date</th><th>Method</th></tr></thead>
                <tbody>
                    <?php foreach ($recentPayments as $p): ?>
                    <tr>
                        <td class="small fw-medium"><?php echo e($p['invoice_number']); ?></td>
                        <td class="small"><?php echo e($p['full_name']); ?></td>
                        <td class="text-end fw-semibold"><?php echo number_format((float)$p['amount'], 2); ?></td>
                        <td class="small text-muted"><?php echo e(formatDate($p['payment_date'])); ?></td>
                        <td class="small"><?php echo e(ucfirst((string)($p['method'] ?: 'cash'))); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
