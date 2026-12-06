<?php
$page_title = 'Leave Management';
require_once '../includes/header.php';
requireAuth();

$schoolId = currentSchoolId();
if (!$schoolId) {
    header('Location: ../dashboard.php');
    exit;
}

// Handle form submission for leave application
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'apply_leave') {
    $studentId = (int)($_POST['student_id'] ?? 0);
    $leaveType = trim($_POST['leave_type'] ?? '');
    $startDate = trim($_POST['start_date'] ?? '');
    $endDate = trim($_POST['end_date'] ?? '');
    $reason = trim($_POST['reason'] ?? '');
    $days = (int)($_POST['days'] ?? 0);
    
    if (!$studentId || empty($leaveType) || !$startDate) {
        $error = 'Student, leave type and start date are required.';
    } else {
        // Check existing leave balance
        $balanceStmt = $pdo->prepare("
            SELECT IFNULL(SUM(
                CASE WHEN status = 'approved' THEN 
                    CASE WHEN DUE_DATE >= CURDATE() THEN 
                        DATEDIFF(DUE_DATE, CURDATE()) + 1 
                    ELSE 0 END 
                ELSE 0 END
            ), 0) as remaining
            FROM leave_balance lb
            WHERE lb.student_id = ? AND lb.school_id = ?
        ");
        $balanceStmt->execute([$studentId, $schoolId]);
        $balance = $balanceStmt->fetch();
        
        // Calculate requested days
        $requestedDays = 0;
        if ($startDate && $endDate) {
            $requestedDays = max(0, (strtotime($endDate) - strtotime($startDate)) / 86400) + 1;
        }
        
        if ($requestedDays > ($balance['remaining'] ?? 0)) {
            $error = 'Insufficient leave balance. Remaining: ' . ($balance['remaining'] ?? 0) . ' days.';
        } else {
            // Apply leave
            $stmt = $pdo->prepare("
                INSERT INTO leave_applications (student_id, school_id, leave_type, start_date, end_date, reason, days_requested, status, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', ?)
            ");
            $stmt->execute([$studentId, $schoolId, $leaveType, $startDate, $endDate, $reason, $requestedDays, $_SESSION['user_id']]);
            $success = 'Leave application submitted successfully. Awaiting approval.';
        }
    }
}

// Handle approval/rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'approve_leave') {
    $appId = (int)($_POST['app_id'] ?? 0);
    $status = trim($_POST['status'] ?? '');
    
    if (!$appId || !$status) {
        $error = 'Invalid request.';
    } else {
        $stmt = $pdo->prepare("
            UPDATE leave_applications SET status = ?, approved_by = ?, approved_at = NOW()
            WHERE id = ? AND school_id = ?
        ");
        $stmt->execute([$status, $_SESSION['user_id'], $appId, $schoolId]);
        $success = 'Leave application ' . $status . ' successfully.';
    }
}

// Get pending leave applications for this school
$pendingLeaves = [];
if (isAdmin() || isSchoolAdmin()) {
    $stmt = $pdo->prepare("
        SELECT la.*, s.full_name as student_name, s.student_number 
        FROM leave_applications la 
        JOIN students s ON la.student_id = s.id 
        WHERE la.school_id = AND la.status = 'pending'
        ORDER BY la.created_at DESC
    ");
    $stmt->execute([$schoolId]);
    $pendingLeaves = $stmt->fetchAll();
}
?>
<div class="d-flex gap-3 mb-3 flex-wrap">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a></li>
            <li class="breadcrumb-item active" aria-current="page">Leave Management</li>
        </ol>
    </nav>
</div>

<!-- Leave Application Form -->
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-calendar me-2 text-primary"></i> Apply for Leave</h4>
    </div>
    <div class="card-body p-0">
        <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        <?php if (isset($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        <form method="post">
            <input type="hidden" name="action" value="apply_leave">
            <input type="hidden" name="school_id" value="<?php echo (int)$schoolId; ?>">
            <div class="mb-3">
                <label class="form-label small fw-medium">Student</label>
                <select name="student_id" class="form-select" required>
                    <option value="">Select student</option>
                    <?php
                    $studentsStmt = $pdo->prepare("SELECT id, full_name, student_number FROM students WHERE school_id = ORDER BY full_name");
                    $studentsStmt->execute([$schoolId]);
                    foreach ($studentsStmt->fetchAll() as $s) {
                        echo '<option value="' . $s['id'] . '">' . e($s['student_number'] . ' - ' . $s['full_name']) . '</option>';
                    }
                    ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Leave Type</label>
                <select name="leave_type" class="form-select" required>
                    <option value="casual">Casual Leave</option>
                    <option value="sick">Sick Leave</option>
                    <option value="earned">Earned/Privileged Leave</option>
                    <option value="half_day">Half Day</option>
                    <option value="casual">Medical Leave</option>
                </select>
            </div>
            <div class="row mb-3">
                <div class="col-md-6 mb-2">
                    <label class="form-label small fw-medium">Start Date</label>
                    <input type="date" name="start_date" class="form-control" required>
                </div>
                <div class="col-md-6 mb-2">
                    <label class="form-label small fw-medium">End Date</label>
                    <input type="date" name="end_date" class="form-control" required>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Number of Days</label>
                <input type="number" name="days" class="form-control" min="1" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Reason</label>
                <textarea name="reason" class="form-control" rows="3"></textarea>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Submit Application</button>
            <a href="hr/leave.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>

<!-- Pending Leave Applications -->
<div class="card mt-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-clock me-2 text-primary"></i> Pending Approvals (<span><?php echo count($pendingLeaves); ?></span>)</h4>
    </div>
    <div class="card-body p-0">
        <?php if (empty($pendingLeaves)): ?>
        <p class="text-muted">No pending leave applications.</p>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Student</th><th>Leave Type</th><th>Dates</th><th>Days</th><th>Reason</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pendingLeaves as $l): ?>
                    <tr>
                        <td><?php echo e($l['student_number'] . ' - ' . $l['student_name']); ?></td>
                        <td><?php echo e($l['leave_type']); ?></td>
                        <td><?php echo e($l['start_date']) . ' - ' . $l['end_date']; ?></td>
                        <td><?php echo (int)$l['days_requested']; ?></td>
                        <td><?php echo e($l['reason'] ?: '-'); ?></td>
                        <td class="text-end">
                            <form method="post" class="d-inline">
                                <input type="hidden" name="app_id" value="<?php echo (int)$l['id']; ?>">
                                <input type="hidden" name="action" value="approve_leave">
                                <button type="submit" class="btn btn-sm btn-outline-success" title="Approve"><i class="fas fa-check"></i></button>
                            </form>
                            <form method="post" class="d-inline">
                                <input type="hidden" name="app_id" value="<?php echo (int)$l['id']; ?>">
                                <input type="hidden" name="action" value="reject_leave">
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Reject"><i class="fas fa-times"></i></button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>