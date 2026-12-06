<?php
$page_title = 'Admission Management';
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

// Handle admission processing
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'process_admission') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $parentName = trim($_POST['parent_name'] ?? '');
    $parentEmail = trim($_POST['parent_email'] ?? '');
    $parentPhone = trim($_POST['parent_phone'] ?? '');
    $studentNumber = trim($_POST['student_number'] ?? '');
    $currentClass = trim($_POST['current_class'] ?? '');
    $admissionClass = trim($_POST['admission_class'] ?? '');
    $section = trim($_POST['section'] ?? '');
    $dob = trim($_POST['dob'] ?? '');
    $bloodGroup = trim($_POST['blood_group'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $emergencyContactName = trim($_POST['emergency_contact_name'] ?? '');
    $emergencyContactPhone = trim($_POST['emergency_contact_phone'] ?? '');
    $previousSchool = trim($_POST['previous_school'] ?? '');
    $admissionDate = trim($_POST['admission_date'] ?? date('Y-m-d'));
    $admissionFee = (float)($_POST['admission_fee'] ?? 0);
    
    $errors = [];
    $success = '';
    
    if (empty($fullName) || empty($email) || empty($studentNumber)) {
        $errors[] = 'Full name, email and student number are required.';
    }
    
    if (empty($errors)) {
        // Check if student already exists
        $checkStmt = $pdo->prepare("SELECT id FROM students WHERE student_number = ? AND school_id = ?");
        $checkStmt->execute([$studentNumber, $schoolId]);
        
        if ($checkStmt->fetch()) {
            $errors[] = 'A student with this student number already exists in this school.';
        }
    }
    
    if (empty($errors)) {
        // Begin transaction for atomic admission
        $pdo->beginTransaction();
        
        try {
            // 1. Create user account
            $userStmt = $pdo->prepare("INSERT INTO users (full_name, email, role, is_active) VALUES (?, 'student', 1)");
            $userStmt->execute([$fullName]);
            $userId = $pdo->lastInsertId();
            
            // 2. Create student record
            $studentStmt = $pdo->prepare(
                "INSERT INTO students (user_id, school_id, full_name, student_number, current_class, section, dob, blood_group, address, emergency_contact_name, emergency_contact_phone, previous_school, admission_date, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)"
            );
            $studentStmt->execute([$userId, $schoolId, $fullName, $studentNumber, $admissionClass, $section, $dob, $bloodGroup, $address, $emergencyContactName, $emergencyContactPhone, $previousSchool, $admissionDate]);
            $studentId = $pdo->lastInsertId();
            
            // 3. Assign default fee structure for the class
            $feeStmt = $pdo->prepare(
                "SELECT id FROM fee_structures WHERE school_id = ? AND class_grade = ? AND is_active = 1 LIMIT 1"
            );
            $feeStmt->execute([$schoolId, $admissionClass]);
            if ($feeStmt->fetch()) {
                // Could assign default structure here
            }
            
            // 4. Create parent-student link (if parent different from student)
            if (!empty($parentEmail)) {
                $parentCheck = $pdo->prepare("SELECT id FROM users WHERE email = ? AND role = 'parent'");
                $parentCheck->execute([$parentEmail]);
                if ($parentCheck->fetch()) {
                    $pdo->prepare(
                        "INSERT INTO parent_student (parent_id, student_id, school_id) VALUES (?, ?, ?)"
                    )->execute([$parentCheck->fetch()['id'], $studentId, $schoolId]);
                } else {
                    $parentUserStmt = $pdo->prepare("INSERT INTO users (full_name, email, role, is_active) VALUES (?, 'parent', 1)");
                    $parentUserStmt->execute([$parentName . ' (Parent)']);
                    $parentId = $pdo->lastInsertId();
                    $pdo->prepare(
                        "INSERT INTO parent_student (parent_id, student_id, school_id) VALUES (?, ?, ?)"
                    )->execute([$parentId, $studentId, $schoolId]);
                }
            }
            
            $pdo->commit();
            $success = 'Admission processed successfully. Student ID: ' . $studentNumber;
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Error processing admission: ' . $e->getMessage();
        }
    }
}

// Get existing students for reference
$students = [];
$stmt = $pdo->prepare("SELECT s.*, u.email FROM students s JOIN users u ON s.user_id = u.id WHERE s.school_id = ORDER BY s.full_name ASC");
$stmt->execute([$schoolId]);
$students = $stmt->fetchAll();
?>

<div class="d-flex gap-3 mb-3 flex-wrap">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a></li>
            <li class="breadcrumb-item active" aria-current="page">Admission</li>
        </ol>
    </nav>
</div>

<!-- Process Admission Form -->
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-user-plus me-2 text-primary"></i> Process New Admission</h4>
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
            <input type="hidden" name="action" value="process_admission">
            <div class="mb-3">
                <label class="form-label small fw-medium">Student Full Name</label>
                <input type="text" name="full_name" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Email</label>
                <input type="email" name="email" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Student Number</label>
                <input type="text" name="student_number" class="form-control" required>
            </div>
            <div class="row mb-3">
                <div class="col-md-6 mb-2">
                    <label class="form-label small fw-medium">Admission Class</label>
                    <input type="text" name="admission_class" class="form-control" required>
                </div>
                <div class="col-md-6 mb-2">
                    <label class="form-label small fw-medium">Section</label>
                    <input type="text" name="section" class="form-control">
                </div>
            </div>
            <div class="row mb-3">
                <div class="col-md-6 mb-2">
                    <label class="form-label small fw-medium">Date of Birth</label>
                    <input type="date" name="dob" class="form-control">
                </div>
                <div class="col-md-6 mb-2">
                    <label class="form-label small fw-medium">Blood Group</label>
                    <input type="text" name="blood_group" class="form-control">
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Address</label>
                <textarea name="address" class="form-control" rows="3"></textarea>
            </div>
            <div class="row mb-3">
                <div class="col-md-6 mb-2">
                    <label class="form-label small fw-medium">Emergency Contact Name</label>
                    <input type="text" name="emergency_contact_name" class="form-control" required>
                </div>
                <div class="col-md-6 mb-2">
                    <label class="form-label small fw-medium">Emergency Contact Phone</label>
                    <input type="text" name="emergency_contact_phone" class="form-control" required>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Previous School</label>
                <input type="text" name="previous_school" class="form-control">
            </div>
            <div class="row mb-3">
                <div class="col-md-6 mb-2">
                    <label class="form-label small fw-medium">Admission Date</label>
                    <input type="date" name="admission_date" class="form-control" required>
                </div>
                <div class="col-md-6 mb-2">
                    <label class="form-label small fw-medium">Admission Fee</label>
                    <input type="number" name="admission_fee" class="form-control" step="0.01" min="0">
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Parent/Guardian Name</label>
                <input type="text" name="parent_name" class="form-control">
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Parent Email</label>
                <input type="email" name="parent_email" class="form-control">
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Parent Phone</label>
                <input type="text" name="parent_phone" class="form-control">
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Process Admission</button>
            <a href="lifecycle/index.php?action=admission" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>

<!-- Existing Students -->
<div class="card mt-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-user me-2 text-primary"></i> Existing Students</h4>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Student No</th><th>Name</th><th>Class</th><th>Section</th><th>Email</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $s): ?>
                    <tr>
                        <td><?php echo e($s['student_number']); ?></td>
                        <td><?php echo e($s['full_name']); ?></td>
                        <td><?php echo e($s['current_class'] ?: '—'); ?></td>
                        <td><?php echo e($s['section'] ?: '—'); ?></td>
                        <td><?php echo e($s['email'] ?: '—'); ?></td>
                        <td class="text-end">
                            <a href="lifecycle/index.php" class="btn btn-sm btn-outline-secondary">View</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>