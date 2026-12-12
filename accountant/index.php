<?php
/**
 * Accountant Workspace — finance desk.
 * Records payments through the shared transactional recordPayment() helper.
 * Access: accountant (fees.manage) or school management.
 */
$page_title = 'Finance Desk';
require_once __DIR__ . '/../includes/header.php';
requireAuth();
requireAnyRole(['accountant', 'school_admin', 'admin', 'super_admin']);

$schoolId = (int)(currentSchoolId() ?? 0);
if ($schoolId <= 0) { header('Location: ../dashboard.php'); exit; }
$userId = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('danger', 'Invalid security token. Please try again.');
    } elseif (($_POST['action'] ?? '') === 'record_payment' && can('payments.record')) {
        $invoiceId = (int)($_POST['invoice_id'] ?? 0);
        $amount = (float)($_POST['amount'] ?? 0);
        $date = trim((string)($_POST['payment_date'] ?? date('Y-m-d')));
        $method = trim((string)($_POST['method'] ?? 'cash'));
        $reference = trim((string)($_POST['reference'] ?? ''));
        $ok = recordPayment($pdo, $schoolId, $invoiceId, $amount, $date, $method, $reference !== '' ? $reference : null, $userId, null);
        setFlashMessage($ok ? 'success' : 'danger', $ok ? 'Payment recorded successfully.' : 'Payment could not be recorded. Check the amount, date, invoice state and permissions.');
    } else {
        setFlashMessage('danger', 'You are not allowed to perform that action.');
    }
    header('Location: index.php');
    exit;
}

$invoices = [];
$kpi = ['unpaid' => 0.0, 'collected' => 0.0, 'overdue' => 0.0];
try {
    $stmt = $pdo->prepare("SELECT i.*, st.full_name, st.student_number,
        COALESCE((SELECT SUM(p.amount) FROM payments p WHERE p.invoice_id = i.id AND p.school_id = i.school_id), 0) AS paid_amount
        FROM invoices i JOIN students st ON st.id = i.student_id
        WHERE i.school_id = ? AND i.status IN ('unpaid','overdue')
        ORDER BY i.due_date IS NULL, i.due_date ASC, i.id DESC LIMIT 40");
    $stmt->execute([$schoolId]);
    $invoices = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM invoices WHERE school_id = ? AND status IN ('unpaid','overdue')");
    $stmt->execute([$schoolId]);
    $kpi['unpaid'] = (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM payments WHERE school_id = ?");
    $stmt->execute([$schoolId]);
    $kpi['collected'] = (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM invoices WHERE school_id = ? AND status = 'overdue'");
    $stmt->execute([$schoolId]);
    $kpi['overdue'] = (float)$stmt->fetchColumn();
} catch (Throwable $ex) {
    error_log('accountant workspace: ' . $ex->getMessage());
}

$flash = consumeFlashMessage();
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h2 class="page-title mb-1"><i class="fas fa-calculator me-2 text-primary"></i>Finance Desk</h2>
        <p class="text-muted mb-0 small">Record payments and monitor outstanding fees. Offline payment methods only.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="../fees/invoices.php" class="btn btn-outline-primary btn-sm"><i class="fas fa-file-invoice me-1"></i>All Invoices</a>
        <a href="../expenses/index.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-money-bill-wave me-1"></i>Expenses</a>
    </div>
</div>

<?php if ($flash): ?>
<div class="alert alert-<?php echo e($flash['type']); ?> alert-dismissible fade show">
    <?php echo e($flash['text']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
        <div class="card border-0 shadow-sm"><div class="card-body text-center">
            <div class="text-muted small">Outstanding (open invoices)</div>
            <div class="fw-bold fs-4 text-danger"><?php echo number_format($kpi['unpaid'], 2); ?></div>
        </div></div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card border-0 shadow-sm"><div class="card-body text-center">
            <div class="text-muted small">Total Collected</div>
            <div class="fw-bold fs-4 text-success"><?php echo number_format($kpi['collected'], 2); ?></div>
        </div></div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card border-0 shadow-sm"><div class="card-body text-center">
            <div class="text-muted small">Overdue Invoices</div>
            <div class="fw-bold fs-4 text-warning"><?php echo (int)$kpi['overdue']; ?></div>
        </div></div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white"><h5 class="mb-0 fw-semibold"><i class="fas fa-file-invoice-dollar me-2 text-primary"></i>Open Invoices</h5></div>
    <div class="card-body p-0">
        <?php if (empty($invoices)): ?>
        <div class="text-center text-muted py-5"><i class="fas fa-circle-check fa-2x mb-2 d-block opacity-50"></i><h6 class="mb-0">No open invoices</h6></div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Invoice</th><th>Student</th><th class="text-end">Amount</th><th class="text-end">Paid</th><th class="text-end">Balance</th><th>Due</th><th>Status</th><th style="min-width:320px;">Record Payment</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($invoices as $inv):
                        $balance = max(0, (float)$inv['amount'] - (float)$inv['paid_amount']);
                    ?>
                    <tr>
                        <td class="small fw-medium"><?php echo e($inv['invoice_number']); ?></td>
                        <td class="small"><?php echo e($inv['full_name']); ?><div class="text-muted"><?php echo e($inv['student_number']); ?></div></td>
                        <td class="text-end small"><?php echo number_format((float)$inv['amount'], 2); ?></td>
                        <td class="text-end small text-success"><?php echo number_format((float)$inv['paid_amount'], 2); ?></td>
                        <td class="text-end small fw-semibold text-danger"><?php echo number_format($balance, 2); ?></td>
                        <td class="small text-muted"><?php echo e($inv['due_date'] ? formatDate($inv['due_date']) : '—'); ?></td>
                        <td><span class="badge bg-<?php echo $inv['status'] === 'overdue' ? 'warning' : 'info'; ?>"><?php echo e(ucfirst($inv['status'])); ?></span></td>
                        <td>
                            <?php if (can('payments.record') && $balance > 0): ?>
                            <form method="post" class="row g-1 align-items-center">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="action" value="record_payment">
                                <input type="hidden" name="invoice_id" value="<?php echo (int)$inv['id']; ?>">
                                <div class="col-4"><input type="number" step="0.01" min="0.01" max="<?php echo e((string)$balance); ?>" name="amount" value="<?php echo e(number_format($balance, 2, '.', '')); ?>" class="form-control form-control-sm" required></div>
                                <div class="col-3"><input type="date" name="payment_date" value="<?php echo date('Y-m-d'); ?>" max="<?php echo date('Y-m-d'); ?>" class="form-control form-control-sm" required></div>
                                <div class="col-2">
                                    <select name="method" class="form-select form-select-sm">
                                        <option value="cash">Cash</option>
                                        <option value="bank">Bank</option>
                                        <option value="cheque">Cheque</option>
                                    </select>
                                </div>
                                <div class="col-2"><input type="text" name="reference" class="form-control form-control-sm" placeholder="Ref"></div>
                                <div class="col-1"><button class="btn btn-sm btn-success w-100" title="Record"><i class="fas fa-check"></i></button></div>
                            </form>
                            <?php else: ?>
                            <span class="text-muted small">Read only</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
