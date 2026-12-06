<?php
$page_title = 'Transport Fees';
require_once '../includes/header.php';
requireAuth();

$schoolId = currentSchoolId();
if (!$schoolId) {
    header('Location: ../dashboard.php');
    exit;
}

$isAdmin = isAdmin();
$isSchoolAdmin = isSchoolAdmin();
$canManage = $isAdmin || $isSchoolAdmin;

$section = $_GET['section'] ?? 'list';

if ($section === 'list') {
    $fees = [];
    if ($canManage) {
        $stmt = $pdo->prepare("SELECT tf.*, s.full_name as student_full_name, r.route_name FROM transport_fees tf LEFT JOIN students s ON tf.student_id = s.id LEFT JOIN routes r ON tf.route_id = r.id WHERE tf.school_id = ORDER BY tf.due_date ASC");
        $stmt->execute([$schoolId]);
        $fees = $stmt->fetchAll();
    }
?>
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-receipt me-2 text-primary"></i> Transport Fees</h4>
        <?php if ($canManage): ?>
        <a href="?section=add" class="btn btn-sm btn-outline-primary"><i class="fas fa-plus me-1"></i> Add Fee</a>
        <?php endif; ?>
    </div>
    <div class="card-body p-0">
        <?php if (empty($fees)): ?>
        <p class="text-muted">No transport fees found.</p>
        <?php else: ?>
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr><th>Student</th><th>Route</th><th>Amount</th><th>Frequency</th><th>Due Date</th><th>Status</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($fees as $f): ?>
                <tr>
                    <td><?php echo e($f['student_full_name'] ?: 'Unknown'); ?></td>
                    <td><?php echo e($f['route_name'] ?: 'General'); ?></td>
                    <td><?php echo e(number_format($f['amount'], 2)); ?></td>
                    <td><?php echo e($f['frequency']); ?></td>
                    <td><?php echo e($f['due_date'] ?: 'No due date'); ?></td>
                    <td><span class="badge bg-<?php echo $f['status'] === 'unpaid' ? 'warning' : ($f['status'] === 'paid' ? 'success' : 'danger'); ?>"><?php echo e($f['status']); ?></span></td>
                    <td class="text-end">
                        <?php if ($canManage): ?>
                        <form method="post" action="../delete.php" class="d-inline" onsubmit="return confirm('Mark fee as paid?');">
                            <?php echo csrfField(); ?><input type="hidden" name="id" value="<?php echo (int)$f['id']; ?><input type="hidden" name="action" value="mark_paid"><button type="submit" class="btn btn-sm btn-outline-success"><i class="fas fa-check"></i></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>
<?php
}

if ($section === 'add') {
?>
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-receipt me-2 text-primary"></i> Add Transport Fee</h4>
    </div>
    <div class="card-body p-0">
        <form method="post" action="../create.php?section=fee">
            <div class="mb-3">
                <label class="form-label small fw-medium">Student</label>
                <select name="student_id" class="form-select" required>
                    <option value="">Select student</option>
                    <?php
                    $stStmt = $pdo->prepare("SELECT id, full_name, student_number FROM students WHERE school_id = ORDER BY full_name");
                    $stStmt->execute([$schoolId]);
                    foreach ($stStmt->fetchAll() as $s) {
                        echo '<option value="' . $s['id'] . '">' . e($s['student_number'] . ' - ' . $s['full_name']) . '</option>';
                    }
                    ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Route</label>
                <select name="route_id" class="form-select">
                    <option value="">General (no route)</option>
                    <?php
                    if ($canManage) {
                        $rStmt = $pdo->prepare("SELECT id, route_name FROM routes WHERE school_id = ORDER BY route_name");
                        $rStmt->execute([$schoolId]);
                        foreach ($rStmt->fetchAll() as $r) {
                            echo '<option value="' . $r['id'] . '">' . e($r['route_name']) . '</option>';
                        }
                    }
                    ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Amount</label>
                <input type="number" name="amount" class="form-control" min="0" step="0.01" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Frequency</label>
                <select name="frequency" class="form-select">
                    <option value="monthly">Monthly</option>
                    <option value="termly">Termly</option>
                    <option value="yearly">Yearly</option>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Due Date</label>
                <input type="date" name="due_date" class="form-control">
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-plus me-1"></i> Add Fee</button>
            <a href="fees.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>
<?php
}

if ($section === 'pay') {
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) {
        header('Location: fees.php');
        exit;
    }

    if ($canManage) {
        $stmt = $pdo->prepare("UPDATE transport_fees SET status = 'paid', paid_at = NOW() WHERE id = ? AND school_id = ?");
        $stmt->execute([$id, $schoolId]);
    }
?>
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-check-circle me-2 text-success"></i> Mark Fee as Paid</h4>
    </div>
    <div class="card-body p-0">
        <p>The transport fee has been marked as paid.</p>
        <a href="fees.php" class="btn btn-primary">Back to Fees</a>
    </div>
</div>
<?php
}

require_once '../includes/footer.php';