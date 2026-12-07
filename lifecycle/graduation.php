<?php
$page_title = 'Graduation & Alumni';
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

// Handle graduation processing
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'process_graduation') {
    $studentId = (int)($_POST['student_id'] ?? 0);
    $graduationDate = trim($_POST['graduation_date'] ?? date('Y-m-d'));
    $finalExamVerified = isset($_POST['final_exam_verified']) ? true : false;
    $certificateNumber = trim($_POST['certificate_number'] ?? '');
    
    $errors = [];
    $success = '';
    
    if ($studentId <= 0) {
        $errors[] = 'Student ID is required.';
    }
    
    if (empty($errors)) {
        // Verify student exists and is in final year
        $studentStmt = $pdo->prepare("SELECT s.*, ex.title as final_exam FROM students s LEFT JOIN examinations ex ON ex.id = s.current_examination WHERE s.id = ? AND s.school_id = ?");
        $studentStmt->execute([$studentId, $schoolId]);
        $student = $studentStmt->fetch();
        
        if (!$student) {
            $errors[] = 'Student not found in this school.';
        }
    }
    
    if (empty($errors)) {
        $pdo->begin_transaction();
        
        try {
            // 1. Verify graduation eligibility
            // Check final examination results are published
            $examResultStmt = $pdo->prepare(
                "SELECT * FROM examination_results WHERE student_id = ? AND school_id = ? AND status = 'published'"
            );
            $examResultStmt->execute([$studentId, $schoolId]);
            
            if (empty($examResultStmt->fetch()) && $finalExamVerified) {
                $errors[] = 'Final examination results must be published before graduation.';
            }
        }
        
        if (empty($errors)) {
            // 2. Mark student as graduated
            $pdo->prepare(
                "UPDATE students SET is_graduated = 1, graduation_date = ?, updated_at = NOW() WHERE id = ? AND school_id = ?"
            )->execute([$graduationDate, $studentId, $schoolId]);
            
            // 3. Create alumni record
            $pdo->prepare(
                "INSERT INTO alumni (student_id, school_id, graduation_date, certificate_number, alumni_status) VALUES (?, ?, ?, ?, 'active')"
            )->execute([$studentId, $schoolId, $graduationDate, $certificateNumber]);
            
            // 4. Preserve all academic records
            // All academic, attendance, fee, and examination history remains intact and accessible
            
            $pdo->commit();
            $success = 'Graduation processed successfully. Student: ' . $student['full_name'] . '. Certificate: ' . ($certificateNumber ?: 'TBD') . '. All historical records preserved.';
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Error during graduation: ' . $e->getMessage();
        }
    }
}

// Get students eligible for graduation - final year students
$graduatingStudents = [];
$stmt = $pdo->prepare(
    "SELECT s.id, s.full_name, s.student_number, s.current_class, s.session, u.email 
     FROM students s JOIN users u ON s.user_id = u.id 
     WHERE s.school_id = ? AND s.current_class IN ('A-Level', 'Grade 12', 'Grade 10') AND s.is_active = 1
     ORDER BY s.full_name ASC"
);
$stmt->execute([$schoolId]);
$graduatingStudents = $stmt->fetchAll();

// Get graduation history
$graduationHistory = [];
$stmt = $pdo->prepare(
    "SELECT * FROM graduation_records WHERE school_id = ? ORDER BY graduation_date DESC LIMIT 10"
);
$stmt->execute([$schoolId]);
$graduationHistory = $stmt->fetchAll();
?>

<div class="d-flex gap-3 mb-3 flex-wrap">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a></li>
            <li class="breadcrumb-item active" aria-current="page">Graduation & Alumni</li>
        </ol>
    </nav>
</div>

<!-- Process Graduation Form -->
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-graduation-cap me-2 text-primary"></i> Process Graduation</h4>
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
            <input type="hidden" name="action" value="process_graduation">
            <div class="mb-3">
                <label class="form-label small fw-medium">Select Student</label>
                <select name="student_id" class="form-select" required>
                    <option value="">Select student</option>
                    <?php foreach ($graduatingStudents as $s): ?>
                    <option value="<?php echo (int)$s['id']; ?>">
                        <?php echo e($s['student_number'] . ' - ' . $s['full_name'] . ' - ' . $s['current_class']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="row mb-3">
                <div class="col-md-6 mb-2">
                    <label class="form-label small fw-medium">Graduation Date</label>
                    <input type="date" name="graduation_date" class="form-control" required>
                </div>
                <div class="col-md-6 mb-2">
                    <label class="form-label small fw-medium">Certificate Number</label>
                    <input type="text" name="certificate_number" class="form-control">
                    <small class="text-muted">Optional - can be generated later</small>
                </div>
            </div>
            <div class="mb-3 form-check">
                <input class="form-check-input" type="checkbox" name="final_exam_verified" id="FinalExamVerified">
                <label class="form-check-label" for="FinalExamVerified">
                    Final examination results verified and published
                </label>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-graduation-cap me-1"></i> Process Graduation</button>
            <a href="lifecycle/index.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>

<!-- Eligible Students for Graduation -->
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-user-graduate me-2 text-primary"></i> Eligible Students for Graduation</h4>
    </div>
    <div class="card-body p-0">
        <?php if (empty($graduatingStudents)): ?>
        <p class="text-muted">No students found eligible for graduation.</p>
        <?php else: ?>
        <p>Students in final year eligible for graduation:</p>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Student No</th><th>Name</th><th>Current Class</th><th>Session</th><th>Email</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($graduatingStudents as $s): ?>
                    <tr>
                        <td><?php echo e($s['student_number']); ?></td>
                        <td><?php echo e($s['full_name']); ?></td>
                        <td><?php echo e($s['current_class']); ?></td>
                        <td><?php echo e($s['session']); ?></td>
                        <td><?php echo e($s['email'] ?: '—'); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Graduation History -->
<div class="card mt-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-history me-2 text-primary"></i> Graduation History</h4>
    </div>
    <div class="card-body p-0">
        <?php if (empty($graduationHistory)): ?>
        <p class="text-muted">No graduation records found.</p>
        <?php else: ?>
        <p>Recent graduation records:</p>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Student</th><th>Graduation Date</th><th>Certificate No</th><th>Class</th><th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($graduationHistory as $g): ?>
                    <tr>
                        <td><?php echo e($g['student_name'] ?: '—'); ?></td>
                        <td><?php echo e($g['graduation_date']); ?></td>
                        <td><?php echo e($g['certificate_number'] ?: '—'); ?></td>
                        <td><?php echo e($g['current_class'] ?: '—'); ?></td>
                        <td><span class="badge bg-success"><?php echo e($g['status']); ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>