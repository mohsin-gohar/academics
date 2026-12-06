<?php
$page_title = 'Class Promotion';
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

// Handle promotion processing
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'process_promotion') {
    $sourceClass = trim($_POST['source_class'] ?? '');
    $destinationClass = trim($_POST['destination_class'] ?? '');
    $academicYear = $_POST['academic_year'] ?? '2024-25';
    $session = $_POST['session'] ?? '2024';
    $includeFeeHistory = isset($_POST['include_fee_history']) ? true : false;
    $includeAttendance = isset($_POST['include_attendance']) ? true : false;
    
    $errors = [];
    $success = '';
    
    if (empty($sourceClass) || empty($destinationClass)) {
        $errors[] = 'Source class and destination class are required.';
    }
    
    if (empty($errors)) {
        // Check for students in source class
        $studentsStmt = $pdo->prepare(
            "SELECT s.id, s.full_name, s.student_number, s.current_class, s.session 
             FROM students s 
             WHERE s.school_id = ? AND s.current_class = ? AND s.session = ?
             ORDER BY s.full_name ASC"
        );
        $studentsStmt->execute([$schoolId, $sourceClass, $session]);
        $students = $studentsStmt->fetchAll();
        
        if (empty($students)) {
            $errors[] = 'No students found in source class ' . $sourceClass . ' for session ' . $session;
        }
    }
    
    if (empty($errors)) {
        $pdo->beginTransaction();
        
        try {
            foreach ($students as $student) {
                // Update student record - promote to new class
                $pdo->prepare(
                    "UPDATE students SET current_class = ?, session = ? WHERE id = ? AND school_id = ?"
                )->execute([$destinationClass, $session, $student['id'], $schoolId]);
                
                // Preserve fee ledger history - create archive record if needed
                if ($includeFeeHistory) {
                    // Fee ledger entries are preserved - no data loss
                }
                
                // Preserve attendance history - no data loss
                if ($includeAttendance) {
                    // Attendance records are preserved - no data loss
                }
            }
            
            $pdo->commit();
            $success = 'Successfully promoted ' . count($students) . ' student(s) from ' . $sourceClass . ' to ' . $destinationClass . ' for ' . $academicYear;
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Error during promotion: ' . $e->getMessage();
        }
    }
}

// Get current class distribution
$classStats = [];
$stmt = $pdo->prepare(
    "SELECT current_class, COUNT(*) as count FROM students WHERE school_id = GROUP BY current_class ORDER BY current_class"
);
$stmt->execute([$schoolId]);
$classStats = $stmt->fetchAll();

// Get students eligible for promotion (currently in source class)
$eligibleStudents = [];
$sourceClass = $_GET['source'] ?? '';
if (!empty($sourceClass)) {
    $stmt = $pdo->prepare(
        "SELECT s.id, s.full_name, s.student_number, s.current_class, s.session, u.email 
         FROM students s JOIN users u ON s.user_id = u.id 
         WHERE s.school_id = ? AND s.current_class = ? AND s.session = ?
         ORDER BY s.full_name ASC"
    );
    $stmt->execute([$schoolId, $sourceClass, '2024-25']);
    $eligibleStudents = $stmt->fetchAll();
}
?>

<div class="d-flex gap-3 mb-3 flex-wrap">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a></li>
            <li class="breadcrumb-item active" aria-current="page">Class Promotion</li>
        </ol>
    </nav>
</div>

<!-- Process Promotion Form -->
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-arrow-up me-2 text-primary"></i> Process Class Promotion</h4>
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
            <input type="hidden" name="action" value="process_promotion">
            <div class="mb-3">
                <label class="form-label small fw-medium">Academic Year</label>
                <input type="text" name="academic_year" class="form-control" value="2024-25" required>
            </div>
            <div class="row mb-3">
                <div class="col-md-6 mb-2">
                    <label class="form-label small fw-medium">Source Class</label>
                    <select name="source_class" class="form-select" onchange="updateDestinationClass(this.value)">
                        <option value="">Select source class</option>
                        <?php foreach ($classStats as $stat): ?>
                        <option value="<?php echo $stat['current_class']; ?>" 
                            <?php echo ($stat['current_class'] == $sourceClass) ? 'selected' : ''; ?>>
                            <?php echo $stat['current_class']; ?> (<?php echo $stat['count']; ?> students)
                        </option>
                        <?php endforeach; ?>
                        </select>
                </div>
                <div class="col-md-6 mb-2">
                    <label class="form-label small fw-medium">Destination Class</label>
                    <select name="destination_class" class="form-select" id="destinationClassSelect">
                        <option value="">Select destination</option>
                        <option value="Grade 1">Grade 1</option>
                        <option value="Grade 2">Grade 2</option>
                        <option value="Grade 3">Grade 3</option>
                        <option value="Grade 4">Grade 4</option>
                        <option value="Grade 5">Grade 5</option>
                        <option value="Grade 6">Grade 6</option>
                        <option value="Grade 7">Grade 7</option>
                        <option value="Grade 8">Grade 8</option>
                        <option value="O-Level">O-Level</option>
                        <option value="A-Level">A-Level</option>
                        <?php foreach ($classStats as $stat): ?>
                        <option value="<?php echo $stat['current_class'] . '+1'; ?>" 
                            <?php echo ($stat['current_class'] . '+1' == $destinationClass) ? 'selected' : ''; ?>>
                            <?php echo $stat['current_class'] . ' → ' . ($stat['current_class'] . '+1'); ?>
                        </option>
                        <?php endforeach; ?>
                        </select>
                </div>
            </div>
            <div class="row mb-3">
                <div class="col-md-6 mb-2">
                    <label class="form-label small fw-medium">Current Session</label>
                    <input type="text" name="session" class="form-control" value="2024" required>
                </div>
                <div class="col-md-6 mb-2">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="include_fee_history" id="includeFeeHistory">
                        <label class="form-check-label" for="includeFeeHistory">
                            Include fee history (preserve ledger records)
                        </label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="include_attendance" id="includeAttendance">
                        <label class="form-check-label" for="includeAttendance">
                            Include attendance records
                        </label>
                    </div>
                </div>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-arrow-up me-1"></i> Process Promotion</button>
            <a href="lifecycle/index.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
        
        <script>
        function updateDestinationClass(sourceValue) {
            // Simple mapping: move up one class
            const mapping = {
                'Grade 1': 'Grade 2',
                'Grade 2': 'Grade 3',
                'Grade 3': 'Grade 4',
                'Grade 4': 'Grade 5',
                'Grade 5': 'Grade 6',
                'Grade 6': 'Grade 7',
                'Grade 7': 'Grade 8',
                'Grade 8': 'O-Level',
                'O-Level': 'A-Level'
            };
            const select = document.getElementById('destinationClassSelect');
            select.value = mapping[sourceValue] || '';
        }
        </script>
    </div>
</div>

<!-- Eligible Students for Promotion -->
<div class="card mt-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-user-check me-2 text-primary"></i> Eligible Students for Promotion</h4>
    </div>
    <div class="card-body p-0">
        <?php if (empty($eligibleStudents)): ?>
        <p class="text-muted">No students found in the selected source class.</p>
        <?php else: ?>
        <p>Students currently in <strong><?php echo !empty($sourceClass) ? $sourceClass : '—'; ?></strong> class for session <strong>2024-25</strong>:</p>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Student No</th><th>Name</th><th>Current Class</th><th>Session</th><th>Email</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($eligibleStudents as $s): ?>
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

<?php require_once '../includes/footer.php'; ?>