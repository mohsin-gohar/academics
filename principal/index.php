<?php
/**
 * Principal Workspace — school oversight and approvals.
 * Approves/rejects leave and expenses with school-scoped, permission-checked writes.
 */
$page_title = 'Principal Workspace';
require_once __DIR__ . '/../includes/header.php';
requireAuth();
requireAnyRole(['principal', 'school_admin', 'admin', 'super_admin']);

$schoolId = (int)(currentSchoolId() ?? 0);
if ($schoolId <= 0) { header('Location: ../dashboard.php'); exit; }
$userId = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('danger', 'Invalid security token. Please try again.');
    } else {
        $action = trim((string)$_POST['action']);
        $id = (int)($_POST['id'] ?? 0);

        if ($action === 'leave_decide' && can('leave.approve') && $id > 0) {
            $decision = ($_POST['decision'] ?? '') === 'approve' ? 'Approved' : 'Rejected';
            $stmt = $pdo->prepare("UPDATE leave_requests SET status = ?, approved_by = ?, approved_at = NOW() WHERE id = ? AND school_id = ? AND status = 'Pending'");
            $stmt->execute([$decision, $userId, $id, $schoolId]);
            setFlashMessage($stmt->rowCount() ? 'success' : 'warning', $stmt->rowCount() ? "Leave request $decision." : 'Leave request was not found or already decided.');
        } elseif ($action === 'expense_decide' && can('expenses.approve') && $id > 0) {
            $decision = ($_POST['decision'] ?? '') === 'approve' ? 'approved' : 'rejected';
            $stmt = $pdo->prepare("UPDATE expenses SET status = ?, approved_by = ?, approved_at = NOW() WHERE id = ? AND school_id = ? AND status = 'pending'");
            $stmt->execute([$decision, $userId, $id, $schoolId]);
            setFlashMessage($stmt->rowCount() ? 'success' : 'warning', $stmt->rowCount() ? "Expense $decision." : 'Expense was not found or already decided.');
        } else {
            setFlashMessage('danger', 'You are not allowed to perform that action.');
        }
    }
    header('Location: index.php');
    exit;
}

$pendingLeave = [];
$pendingExpenses = [];
$teacherRows = [];
try {
    $stmt = $pdo->prepare("SELECT lr.*, u.full_name, u.role FROM leave_requests lr JOIN users u ON u.id = lr.user_id WHERE lr.school_id = ? AND lr.status = 'Pending' ORDER BY lr.created_at ASC");
    $stmt->execute([$schoolId]);
    $pendingLeave = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT ex.*, u.full_name AS creator FROM expenses ex LEFT JOIN users u ON u.id = ex.created_by WHERE ex.school_id = ? AND ex.status = 'pending' ORDER BY ex.expense_date ASC");
    $stmt->execute([$schoolId]);
    $pendingExpenses = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT id, full_name, email, is_active FROM users WHERE school_id = ? AND role = 'teacher' ORDER BY full_name LIMIT 20");
    $stmt->execute([$schoolId]);
    $teacherRows = $stmt->fetchAll();
} catch (Throwable $ex) {
    error_log('principal workspace: ' . $ex->getMessage());
}

$flash = consumeFlashMessage();
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h2 class="page-title mb-1"><i class="fas fa-user-tie me-2 text-primary"></i>Principal Workspace</h2>
        <p class="text-muted mb-0 small">Oversight, approvals and academic monitoring for your school.</p>
    </div>
</div>

<?php if ($flash): ?>
<div class="alert alert-<?php echo e($flash['type']); ?> alert-dismissible fade show">
    <?php echo e($flash['text']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <?php
    $tiles = [
        ['Pending Leave', count($pendingLeave), 'fa-calendar-xmark', 'amber', 'leave'],
        ['Pending Expenses', count($pendingExpenses), 'fa-money-bill-wave', 'rose', 'expenses'],
        ['Teachers', count($teacherRows), 'fa-chalkboard-teacher', 'emerald', 'teachers'],
    ];
    foreach ($tiles as [$label, $count, $icon, $color, $anchor]): ?>
    <div class="col-12 col-md-4">
        <a href="#<?php echo $anchor; ?>" class="card border-0 shadow-sm text-decoration-none h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="rounded-circle bg-<?php echo $color; ?> bg-opacity-10 text-<?php echo $color; ?> d-flex align-items-center justify-content-center" style="width:46px;height:46px;">
                    <i class="fas <?php echo $icon; ?>"></i>
                </div>
                <div>
                    <div class="text-muted small"><?php echo e($label); ?></div>
                    <div class="fw-bold fs-5"><?php echo (int)$count; ?></div>
                </div>
            </div>
        </a>
    </div>
    <?php endforeach; ?>
</div>

<div class="card border-0 shadow-sm mb-4" id="leave">
    <div class="card-header bg-white"><h5 class="mb-0 fw-semibold"><i class="fas fa-calendar-check me-2 text-warning"></i>Pending Leave Requests</h5></div>
    <div class="card-body p-0">
        <?php if (empty($pendingLeave)): ?>
        <div class="text-center text-muted py-4"><i class="fas fa-circle-check fa-2x mb-2 d-block opacity-50"></i><h6 class="mb-0">Nothing pending</h6></div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Employee</th><th>Role</th><th>Type</th><th>Dates</th><th>Reason</th><th class="text-end">Decision</th></tr></thead>
                <tbody>
                    <?php foreach ($pendingLeave as $lr): ?>
                    <tr>
                        <td class="small fw-medium"><?php echo e($lr['full_name']); ?></td>
                        <td class="small text-muted"><?php echo e(tenant_role_label((string)$lr['role'])); ?></td>
                        <td class="small"><?php echo e($lr['leave_type']); ?></td>
                        <td class="small text-muted"><?php echo e(formatDate($lr['start_date']) . ' → ' . formatDate($lr['end_date'])); ?></td>
                        <td class="small text-muted"><?php echo e(mb_substr((string)$lr['reason'], 0, 80)); ?></td>
                        <td class="text-end">
                            <?php if (can('leave.approve')): ?>
                            <form method="post" class="d-inline">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="action" value="leave_decide">
                                <input type="hidden" name="id" value="<?php echo (int)$lr['id']; ?>">
                                <button type="submit" name="decision" value="approve" class="btn btn-sm btn-outline-success" title="Approve"><i class="fas fa-check"></i></button>
                                <button type="submit" name="decision" value="reject" class="btn btn-sm btn-outline-danger" title="Reject"><i class="fas fa-times"></i></button>
                            </form>
                            <?php else: ?>
                            <span class="text-muted small">View only</span>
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

<div class="card border-0 shadow-sm mb-4" id="expenses">
    <div class="card-header bg-white"><h5 class="mb-0 fw-semibold"><i class="fas fa-money-bill-wave me-2 text-danger"></i>Pending Expense Approvals</h5></div>
    <div class="card-body p-0">
        <?php if (empty($pendingExpenses)): ?>
        <div class="text-center text-muted py-4"><i class="fas fa-circle-check fa-2x mb-2 d-block opacity-50"></i><h6 class="mb-0">Nothing pending</h6></div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Title</th><th>Created By</th><th class="text-end">Amount</th><th>Date</th><th class="text-end">Decision</th></tr></thead>
                <tbody>
                    <?php foreach ($pendingExpenses as $ex): ?>
                    <tr>
                        <td class="small fw-medium"><?php echo e($ex['title']); ?></td>
                        <td class="small text-muted"><?php echo e($ex['creator'] ?: '—'); ?></td>
                        <td class="text-end fw-semibold"><?php echo number_format((float)$ex['amount'], 2); ?></td>
                        <td class="small text-muted"><?php echo e(formatDate($ex['expense_date'])); ?></td>
                        <td class="text-end">
                            <?php if (can('expenses.approve')): ?>
                            <form method="post" class="d-inline">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="action" value="expense_decide">
                                <input type="hidden" name="id" value="<?php echo (int)$ex['id']; ?>">
                                <button type="submit" name="decision" value="approve" class="btn btn-sm btn-outline-success" title="Approve"><i class="fas fa-check"></i></button>
                                <button type="submit" name="decision" value="reject" class="btn btn-sm btn-outline-danger" title="Reject"><i class="fas fa-times"></i></button>
                            </form>
                            <?php else: ?>
                            <span class="text-muted small">View only</span>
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

<div class="card border-0 shadow-sm" id="teachers">
    <div class="card-header bg-white"><h5 class="mb-0 fw-semibold"><i class="fas fa-chalkboard-teacher me-2 text-success"></i>Teaching Staff</h5></div>
    <div class="card-body p-0">
        <?php if (empty($teacherRows)): ?>
        <p class="text-muted text-center py-4 mb-0">No teachers registered.</p>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Name</th><th>Email</th><th>Status</th></tr></thead>
                <tbody>
                    <?php foreach ($teacherRows as $t): ?>
                    <tr>
                        <td class="small fw-medium"><?php echo e($t['full_name']); ?></td>
                        <td class="small text-muted"><?php echo e($t['email']); ?></td>
                        <td><span class="badge bg-<?php echo (int)$t['is_active'] === 1 ? 'success' : 'secondary'; ?>"><?php echo (int)$t['is_active'] === 1 ? 'Active' : 'Inactive'; ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
