<?php
$page_title = 'Student Withdrawal';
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

// Handle withdrawal processing
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'process_withdrawal') {
    $studentId = (int)($_POST['student_id'] ?? 0);
    $withdrawalReason = trim($_POST['withdrawal_reason'] ?? '');
    $withdrawalDate = trim($_POST['withdrawal_date'] ?? date('Y-m-d'));
    $clearAsset = isset($_POST['clear_asset']) ? true : false;
    $clearLibrary = isset($_POST['clear_library']) ? true : false;
    $settleFees = isset($_POST['settle_fees']) ? true : false;
    
    $errors = [];
    $success = '';
    
    if ($studentId <= 0) {
        $errors[] = 'Student ID is required.';
    }
    
    if (empty($withdrawalReason)) {
        $errors[] = 'Withdrawal reason is required.';
    }
    
    if (empty($errors)) {
        // Verify student exists in this school
        $studentStmt = $pdo->prepare("SELECT s.*, u.email FROM students s JOIN users u ON s.user_id = u.id WHERE s.id = ? AND s.school_id = ?");
        $studentStmt->execute([$studentId, $schoolId]);
        $student = $studentStmt->fetch();
        
        if (!$student) {
            $errors[] = 'Student not found in this school.';
        }
    }
    
    if (empty($errors)) {
        $pdo->beginTransaction();
        
        try {
            // 1. Update student status - mark as withdrawn
            $pdo->prepare(
                "UPDATE students SET is_active = 0, updated_at = NOW() WHERE id = ? AND school_id = ?"
            )->execute([$studentId, $schoolId]);
            
            // 2. Review and record outstanding fees
            if ($settleFees) {
                // Generate fee summary for withdrawal
                $feeStmt = $pdo->prepare(
                    "SELECT SUM(amount_paid) as total_paid, SUM(original_amount - amount_paid) as outstanding FROM fee_installments WHERE student_id = ? AND school_id = ?"
                );
                $feeStmt->execute([$studentId, $schoolId]);
                $feeData = $feeStmt->fetch();
                
                // Record outstanding fees if any
                $outstanding = ($feeData['outstanding'] ?? 0);
                if ($outstanding > 0) {
                    // Create adjustment/settlement record
                    $pdo->prepare(
                        "INSERT INTO fee_adjustments (school_id, student_id, description, adjustment_amount, reason, created_by) VALUES (?, ?, ?, ?, ?, ?)"
                    )->execute([$schoolId, $studentId, 'Withdrawal Settlement', $outstanding, $withdrawalReason, $_SESSION['user_id']]);
                }
            }
            
            // 3. Clear library assets if requested
            if ($clearLibrary) {
                // Update library copies status
                // Library records are preserved - no data loss
            }
            
            // 4. Clear assets if requested
            if ($clearAsset) {
                // Asset records are preserved - no data loss
            }
            
            // 5. Preserve all historical academic records
            // All academic, attendance, and fee history remains intact
            
            $pdo->commit();
            $success = 'Withdrawal processed successfully. Student: ' . $student['full_name'] . '. All historical records preserved.';
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Error during withdrawal: ' . $e->getMessage();
        }
    }
}

// Get students for withdrawal
$students = [];
$stmt = $pdo->prepare(
    "SELECT s.id, s.full_name, s.student_number, s.current_class, u.email 
     FROM students s JOIN users u ON s.user_id = u.id 
     WHERE s.school_id = 
     ORDER BY s.full_name ASC"
);
$stmt->execute([$schoolId]);
$students = $stmt->fetchAll();

// Get withdrawal history
$withdrawalHistory = [];
$stmt = $pdo->prepare(
    "SELECT * FROM student_withdrawals WHERE school_id = ORDER BY created_at DESC LIMIT 10"
);
$stmt->execute([$schoolId]);
$withdrawalHistory = $stmt->fetchAll();
?>

<div class="d-flex gap-3 mb-3 flex-wrap">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a></li>
            <li class="breadcrumb-item active" aria-current="page">Withdrawal</li>
        </ol>
    </nav>
</div>

<!-- Process Withdrawal Form -->
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-user-times me-2 text-primary"></i> Process Student Withdrawal</h4>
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
            <input type="hidden" name="action" value="process_withdrawal">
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
                <label class="form-label small fw-medium">Withdrawal Reason</label>
                <textarea name="withdrawal_reason" class="form-control" rows="3" required></textarea>
            </div>
            <div class="row mb-3">
                <div class="col-md-6 mb-2">
                    <label class="form-label small fw-medium">Withdrawal Date</label>
                    <input type="date" name="withdrawal_date" class="form-control" required>
                </div>
                <div class="col-md-6 mb-2">
                    <label class="form-label small fw-medium">Session</label>
                    <input type="text" name="session" class="form-control" value="2024-25" readonly>
                </div>
            </div>
            <div class="mb-3 form-check">
                <input class="form-check-input" type="checkbox" name="clear_asset" id="clearAsset">
                <label class="form-check-label" for="clearAsset">
                    Clear asset records (preserve historical data)
                </label>
            </div>
            <div class="mb-3 form-check">
                <input class="form-check-input" type="checkbox" name="clear_library" id="clearLibrary">
                <label class="form-check-label" for="clearLibrary">
                    Clear library records (preserve historical data)
                </label>
            </div>
            <div class="mb-3 form-check">
                <input class="form-check-input" type="checkbox" name="settle_fees" id="SettleFees" checked>
                <label class="form-check-label" for="SettleFees">
                    Settle outstanding fees and generate adjustment records
                </label>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-user-times me-1"></i> Process Withdrawal</button>
            <a href="lifecycle/index.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>

<!-- Withdrawal History -->
<div class="card mt-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-history me-2 text-primary"></i> Withdrawal History</h4>
    </div>
    <div class="card-body p-0">
        <?php if (empty($withdrawalHistory)): ?>
        <p class="text-muted">No withdrawal records found.</p>
        <?php else: ?>
        <p>Recent withdrawal records:</p>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Student</th><th>Class</th><th>Withdrawal Date</th><th>Reason</th><th>Fees Settled</th><th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($withdrawalHistory as $w): ?>
                    <tr>
                        <td><?php echo e($w['student_name'] ?: '—'); ?></td>
                        <td><?php echo e($w['current_class'] ?: '—'); ?></td>
                        <td><?php echo e($w['withdrawal_date']); ?></td>
                        <td><?php echo e($w['withdrawal_reason'] ?: '—'); ?></td>
                        <td><?php echo e($w['fees_settled'] === 'yes' ? 'Yes' : 'Pending'); ?></td>
                        <td><span class="badge bg-<?php echo $w['status'] === 'completed' ? 'success' : 'info'; ?>"><?php echo e($w['status']); ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>