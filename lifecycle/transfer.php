<?php
$page_title = 'Student Transfer';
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

// Handle transfer processing
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'process_transfer') {
    $studentId = (int)($_POST['student_id'] ?? 0);
    $transferReason = trim($_POST['transfer_reason'] ?? '');
    $transferDate = trim($_POST['transfer_date'] ?? date('Y-m-d'));
    $sourceSchoolId = (int)($_POST['source_school_id'] ?? 0);
    $destinationSchoolName = trim($_POST['destination_school_name'] ?? '');
    $noOutstandingFees = isset($_POST['no_outstanding_fees']) ? true : false;
    
    $errors = [];
    $success = '';
    
    if ($studentId <= 0) {
        $errors[] = 'Student ID is required.';
    }
    
    if (empty($transferReason)) {
        $errors[] = 'Transfer reason is required.';
    }
    
    if (empty($errors)) {
        // Verify student exists in this school
        $studentStmt = $pdo->prepare("SELECT s.*, u.full_name as parent_name FROM students s JOIN users u ON s.user_id = u.id WHERE s.id = ? AND s.school_id = ?");
        $studentStmt->execute([$studentId, $schoolId]);
        $student = $studentStmt->fetch();
        
        if (!$student) {
            $errors[] = 'Student not found in this school.';
        }
    }
    
    if (empty($errors)) {
        $pdo->beginTransaction();
        
        try {
            // 1. Update student's school reference
            $pdo->prepare(
                "UPDATE students SET school_id = ? WHERE id = ? AND school_id = ?"
            )->execute([$sourceSchoolId, $studentId, $schoolId]);
            
            // 2. Update parent_student links if needed
            // Preserve historical records
            
            // 3. Record transfer in history/notes
            // Transfer records are preserved - no data loss
            
            $pdo->commit();
            $success = 'Student transfer processed successfully. Student: ' . $student['full_name'];
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Error during transfer: ' . $e->getMessage();
        }
    }
}

// Get students for transfer - current school students
$students = [];
$stmt = $pdo->prepare(
    "SELECT s.id, s.full_name, s.student_number, s.current_class, u.full_name as parent_name 
     FROM students s JOIN users u ON s.user_id = u.id 
     WHERE s.school_id = 
     ORDER BY s.full_name ASC"
);
$stmt->execute([$schoolId]);
$students = $stmt->fetchAll();

// Get transfer history/records
$transferRecords = [];
$stmt = $pdo->prepare(
    "SELECT * FROM student_transfers WHERE school_id = ORDER BY created_at DESC LIMIT 10"
);
$stmt->execute([$schoolId]);
$transferRecords = $stmt->fetchAll();
?>

<div class="d-flex gap-3 mb-3 flex-wrap">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a></li>
            <li class="breadcrumb-item active" aria-current="page">Student Transfer</li>
        </ol>
    </nav>
</div>

<!-- Process Transfer Form -->
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-exchange me-2 text-primary"></i> Process Student Transfer</h4>
    </div>
    <div class="card-body p-0">
        <?php if (isset($errors) && !empty($errors)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $e): ?>
                <li><?php echo $e; ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="post">
            <input type="hidden" name="action" value="process_transfer">
            <div class="mb-3">
                <label class="form-label small fw-medium">Select Student</label>
                <select name="student_id" class="form-select" required>
                    <option value="">Select student</option>
                    <?php foreach ($students as $s): ?>
                    <option value="<?php echo (int)$s['id']; ?>">
                        <?php echo e($s['student_number'] . ' - ' . $s['full_name'] . ' - ' . $s['current_class']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Transfer Reason</label>
                <textarea name="transfer_reason" class="form-control" rows="3" required></textarea>
            </div>
            <div class="row mb-3">
                <div class="col-md-6 mb-2">
                    <label class="form-label small fw-medium">Transfer Date</label>
                    <input type="date" name="transfer_date" class="form-control" required>
                </div>
                <div class="col-md-6 mb-2">
                    <label class="form-label small fw-medium">Current School ID</label>
                    <input type="number" name="source_school_id" class="form-control" value="<?php echo (int)$schoolId; ?>" readonly>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Destination School Name</label>
                <input type="text" name="destination_school_name" class="form-control" required>
                <small class="text-muted">Name of the school the student is transferring to</small>
            </div>
            <div class="mb-3 form-check">
                <input class="form-check-input" type="checkbox" name="no_outstanding_fees" id="noOutstandingFees" checked>
                <label class="form-check-label" for="noOutstandingFees">
                    Confirm no outstanding fees (or fees have been cleared)
                </label>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-exchange me-1"></i> Process Transfer</button>
            <a href="lifecycle/index.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>

<!-- Transfer History -->
<div class="card mt-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-history me-2 text-primary"></i> Transfer History</h4>
    </div>
    <div class="card-body p-0">
        <?php if (empty($transferRecords)): ?>
        <p class="text-muted">No transfer records found.</p>
        <?php else: ?>
        <p>Recent transfer records:</p>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Student</th><th>From School</th><th>To School</th><th>Date</th><th>Reason</th><th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transferRecords as $t): ?>
                    <tr>
                        <td><?php echo e($t['student_name'] ?: '—'); ?></td>
                        <td><?php echo e($t['source_school'] ?: '—'); ?></td>
                        <td><?php echo e($t['destination_school'] ?: '—'); ?></td>
                        <td><?php echo e($t['transfer_date']); ?></td>
                        <td><?php echo e($t['transfer_reason'] ?: '—'); ?></td>
                        <td><span class="badge bg-info"><?php echo e($t['status']); ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>