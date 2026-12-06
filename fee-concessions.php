<?php
$page_title = 'Fee Concessions';
require_once '../includes/header.php';
requireAuth();

// School context
$schoolId = currentSchoolId();
if (!$schoolId) {
    header('Location: ../dashboard.php');
    exit;
}

$isAdmin = isAdmin();
$isSchoolAdmin = isSchoolAdmin();
$canManage = $isAdmin || $isSchoolAdmin;

// Handle form submission for new concession
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_concession') {
    $studentId = (int)($_POST['student_id'] ?? 0);
    $concessionType = trim($_POST['concession_type'] ?? '');
    $concessionPercentage = (float)($_POST['concession_percentage'] ?? 0);
    $concessionAmount = (float)($_POST['concession_amount'] ?? 0);
    $reason = trim($_POST['reason'] ?? '');
    $authorizedBy = (int)($_POST['authorized_by'] ?? $_SESSION['user_id']);
    $effectiveFrom = $_POST['effective_from'] ?? date('Y-m-d');
    $effectiveTo = $_POST['effective_to'] ? $_POST['effective_to'] : NULL;
    
    if (!$studentId || empty($concessionType)) {
        $error = 'Student and concession type are required.';
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO fee_concessions (school_id, student_id, concession_type, concession_percentage, concession_amount, reason, authorized_by, effective_from, effective_to, is_active)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
        ");
        $stmt->execute([$schoolId, $studentId, $concessionType, $concessionPercentage, $concessionAmount, $reason, $authorizedBy, $effectiveFrom, $effectiveTo]);
        $success = 'Concession granted successfully.';
    }
}

// Handle form submission for updating concession
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_concession') {
    $concessionId = (int)($_POST['concession_id'] ?? 0);
    $concessionType = trim($_POST['concession_type'] ?? '');
    $concessionPercentage = (float)($_POST['concession_percentage'] ?? 0);
    $concessionAmount = (float)($_POST['concession_amount'] ?? 0);
    $reason = trim($_POST['reason'] ?? '');
    $authorizedBy = (int)($_POST['authorized_by'] ?? $_SESSION['user_id']);
    
    if (!$concessionId) {
        $error = 'Concession not found.';
    } else {
        $stmt = $pdo->prepare("
            UPDATE fee_concessions SET concession_type = ?, concession_percentage = ?, concession_amount = ?, reason = ?, authorized_by = ?, updated_at = NOW()
            WHERE id = ? AND school_id = ?
        ");
        $stmt->execute([$concessionType, $concessionPercentage, $concessionAmount, $reason, $authorizedBy, $concessionId, $schoolId]);
        $success = 'Concession updated successfully.';
    }
}

// Get all concessions for this school
$concessions = [];
$stmt = $pdo->prepare("SELECT fc.*, u.full_name as authorized_by_name FROM fee_concessions fc LEFT JOIN users u ON fc.authorized_by = u.id WHERE fc.school_id = ORDER BY fc.effective_from DESC");
$stmt->execute([$schoolId]);
$concessions = $stmt->fetchAll();
?>
<div class="d-flex gap-3 mb-3 flex-wrap">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a></li>
            <li class="breadcrumb-item active" aria-current="page">Fee Concessions</li>
        </ol>
    </nav>
</div>

<?php if (!$canManage): ?>
<div class="alert alert-info">
    Only administrators can manage fee concessions.
</div>
<?php else: ?>
<!-- Add New Concession Form -->
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-user-percentage me-2 text-primary"></i> Grant Concession</h4>
    </div>
    <div class="card-body p-0">
        <form method="post">
            <input type="hidden" name="action" value="add_concession">
            <input type="hidden" name="school_id" value="<?php echo (int)$schoolId; ?>">
            <div class="mb-3">
                <label class="form-label small fw-medium">Student</label>
                <select name="student_id" class="form-select" required>
                    <option value="">Select student</option>
                    <?php
                    $studentsStmt = $pdo->prepare("SELECT s.id, s.full_name, s.student_number FROM students s WHERE s.school_id = ORDER BY s.full_name");
                    $studentsStmt->execute([$schoolId]);
                    foreach ($studentsStmt->fetchAll() as $s) {
                        echo '<option value="' . $s['id'] . '">' . e($s['student_number'] . ' - ' . $s['full_name']) . '</option>';
                    }
                    ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Concession Type</label>
                <select name="concession_type" class="form-select" required>
                    <option value="sibling">Sibling Discount</option>
                    <option value="merit">Merit Scholarship</option>
                    <option value="need_based">Need-based Concession</option>
                    <option value="staff_child">Staff Child</option>
                    <option value="special">Special Approved</option>
                    <option value="fixed_amount">Fixed Amount</option>
                    <option value="percentage">Percentage-based</option>
                </select>
            </div>
            <div class="row mb-3">
                <div class="col-md-6 mb-2">
                    <label class="form-label small fw-medium">Percentage</label>
                    <input type="number" name="concession_percentage" class="form-control" step="0.01" min="0" max="100" value="10.00">
                    <small class="text-muted">e.g., 10.00 for 10%</small>
                </div>
                <div class="col-md-6 mb-2">
                    <label class="form-label small fw-medium">Fixed Amount</label>
                    <input type="number" name="concession_amount" class="form-control" step="0.01" min="0">
                    <small class="text-muted">e.g., 5000.00 for Rs. 5000</small>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Reason</label>
                <textarea name="reason" class="form-control" rows="3"></textarea>
            </div>
            <input type="hidden" name="authorized_by" value="<?php echo $_SESSION['user_id']; ?>">
            <div class="mb-3">
                <label class="form-label small fw-medium">Effective From</label>
                <input type="date" name="effective_from" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Effective To</label>
                <input type="date" name="effective_to" class="form-control">
                <small class="text-muted">Leave blank for indefinite</small>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Grant Concession</button>
            <a href="fee-concessions.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>

<!-- Existing Concessions Table -->
<div class="card mt-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-list me-2 text-primary"></i> Existing Concessions (<span><?php echo count($concessions); ?></span>)</h4>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Student</th><th>Type</th><th>% / Amount</th><th>Reason</th><th>Authorized</th><th>Period</th><th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($concessions as $c): ?>
                    <tr>
                        <td><?php echo e($c['full_name'] ?: 'Unknown'); ?></td>
                        <td><?php echo e($c['concession_type']); ?></td>
                        <td>
                            <?php if ($c['concession_type'] === 'percentage'): ?>
                            <?php echo number_format($c['concession_percentage'], 2) . '%'; ?>
                            <?php else: ?>
                            ₹<?php echo number_format($c['concession_amount'], 2); ?>
                            <?php endif; ?>
                        </td>
                        <td><?php echo e($c['reason'] ?: '-'); ?></td>
                        <td><?php echo $c['authorized_by_name'] ?: 'Unknown'; ?></td>
                        <td>
                            <?php 
                            $from = $c['effective_from'];
                            $to = $c['effective_to'] ? ' - ' . $c['effective_to'] : ' - Present';
                            echo e($from . $to);
                            ?>
                        </td>
                        <td class="text-end">
                            <?php if ($canManage): ?>
                            <a href="?section=update&id=<?php echo (int)$c['id']; ?>" class="btn btn-sm btn-outline-primary" title="Update"><i class="fas fa-edit"></i></a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if (isset($success)): ?>
<div class="alert alert-success mt-3"><?php echo $success; ?></div>
<?php endif; ?>
if (isset($error)): ?>
<div class="alert alert-danger mt-3"><?php echo $error; ?></div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>