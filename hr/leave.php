<?php
/**
 * HR Leave Management — review and decide leave applications.
 */
$page_title = 'Leave Management';
require_once __DIR__ . '/../includes/header.php';
requireAuth();
requireAnyRole(['hr_manager', 'school_admin', 'admin', 'super_admin']);

$schoolId = (int)(currentSchoolId() ?? 0);
if ($schoolId <= 0) { header('Location: ../dashboard.php'); exit; }
$userId = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('danger', 'Invalid security token.');
    } elseif (($_POST['action'] ?? '') === 'decide' && can('leave.approve')) {
        $id = (int)($_POST['id'] ?? 0);
        $decision = ($_POST['decision'] ?? '') === 'approve' ? 'Approved' : 'Rejected';
        $stmt = $pdo->prepare("UPDATE leave_requests SET status = ?, approved_by = ?, approved_at = NOW() WHERE id = ? AND school_id = ? AND status = 'Pending'");
        $stmt->execute([$decision, $userId, $id, $schoolId]);
        setFlashMessage($stmt->rowCount() ? 'success' : 'warning', $stmt->rowCount() ? "Leave $decision." : 'Request not found or already decided.');
    } else {
        setFlashMessage('danger', 'Not allowed.');
    }
    header('Location: leave.php');
    exit;
}

$statusFilter = trim((string)($_GET['status'] ?? ''));
$where = ['lr.school_id = ?'];
$params = [$schoolId];
if (in_array($statusFilter, ['Pending', 'Approved', 'Rejected', 'Cancelled'], true)) {
    $where[] = 'lr.status = ?';
    $params[] = $statusFilter;
}
$rows = [];
try {
    $stmt = $pdo->prepare("SELECT lr.*, u.full_name, u.role, a.full_name AS approver_name
        FROM leave_requests lr
        JOIN users u ON u.id = lr.user_id
        LEFT JOIN users a ON a.id = lr.approved_by
        WHERE " . implode(' AND ', $where) . "
        ORDER BY lr.created_at DESC LIMIT 100");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
} catch (Throwable $ex) {
    error_log('hr leave: ' . $ex->getMessage());
}

$flash = consumeFlashMessage();
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h2 class="page-title mb-1"><i class="fas fa-calendar-check me-2 text-primary"></i>Leave Management</h2>
        <p class="text-muted mb-0 small">Review leave applications from staff and students.</p>
    </div>
    <a href="index.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left me-1"></i>HR Workspace</a>
</div>

<?php if ($flash): ?>
<div class="alert alert-<?php echo e($flash['type']); ?> alert-dismissible fade show"><?php echo e($flash['text']); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="get" class="row g-2 align-items-end">
            <div class="col-auto">
                <label class="form-label small fw-semibold mb-1">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All</option>
                    <?php foreach (['Pending', 'Approved', 'Rejected', 'Cancelled'] as $s): ?>
                    <option value="<?php echo $s; ?>" <?php echo $statusFilter === $s ? 'selected' : ''; ?>><?php echo $s; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto"><button class="btn btn-sm btn-primary"><i class="fas fa-filter me-1"></i>Filter</button></div>
            <div class="col-auto"><a href="leave.php" class="btn btn-sm btn-outline-secondary"><i class="fas fa-times"></i></a></div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <?php if (empty($rows)): ?>
        <div class="text-center text-muted py-5"><i class="fas fa-calendar fa-2x mb-2 d-block opacity-50"></i><h6 class="mb-0">No leave requests</h6></div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Applicant</th><th>Role</th><th>Type</th><th>Dates</th><th>Reason</th><th>Status</th><th>Decided By</th><th class="text-end">Action</th></tr></thead>
                <tbody>
                    <?php foreach ($rows as $r): ?>
                    <tr>
                        <td class="small fw-medium"><?php echo e($r['full_name']); ?></td>
                        <td class="small text-muted"><?php echo e(tenant_role_label((string)$r['role'])); ?></td>
                        <td class="small"><?php echo e($r['leave_type']); ?></td>
                        <td class="small text-muted"><?php echo e(formatDate($r['start_date']) . ' → ' . formatDate($r['end_date'])); ?></td>
                        <td class="small text-muted"><?php echo e(mb_substr((string)$r['reason'], 0, 70)); ?></td>
                        <td><span class="badge bg-<?php echo ['Pending' => 'warning', 'Approved' => 'success', 'Rejected' => 'danger', 'Cancelled' => 'secondary'][$r['status']] ?? 'secondary'; ?>"><?php echo e($r['status']); ?></span></td>
                        <td class="small text-muted"><?php echo e($r['approver_name'] ?: '—'); ?></td>
                        <td class="text-end">
                            <?php if ($r['status'] === 'Pending' && can('leave.approve')): ?>
                            <form method="post" class="d-inline">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="action" value="decide">
                                <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
                                <button type="submit" name="decision" value="approve" class="btn btn-sm btn-outline-success" title="Approve"><i class="fas fa-check"></i></button>
                                <button type="submit" name="decision" value="reject" class="btn btn-sm btn-outline-danger" title="Reject"><i class="fas fa-times"></i></button>
                            </form>
                            <?php else: ?>
                            <span class="text-muted small">—</span>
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
