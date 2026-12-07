<?php
$page_title = 'Examination Results';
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

// Handle result publication
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = trim($_POST['action']);
    
    if ($action === 'publish_result') {
        $recordId = (int)($_POST['record_id'] ?? 0);
        $status = trim($_POST['status'] ?? '');
        
        if ($recordId > 0 && $status !== '') {
            // Publish the result - mark as published
            $stmt = $pdo->prepare(
                "UPDATE examination_results SET status = ?, published_at = NOW(), published_by = ? WHERE id = ? AND school_id = ?"
            );
            $stmt->execute([$status, $_SESSION['user_id'], $recordId, $schoolId]);
            $success = 'Result published successfully.';
        } else {
            $error = 'Invalid result record.';
        }
    }
    
    if ($action === 'edit_result') {
        $recordId = (int)($_POST['record_id'] ?? 0);
        $marksObtained = (float)($_POST['marks_obtained'] ?? 0);
        
        if ($recordId > 0 && $marksObtained >= 0) {
            $stmt = $pdo->prepare(
                "UPDATE examination_results SET marks_obtained = ?, updated_at = NOW() WHERE id = ? AND school_id = ?"
            );
            $stmt->execute([$marksObtained, $recordId, $schoolId]);
            $success = 'Result updated successfully.';
        } else {
            $error = 'Invalid result record or marks.';
        }
    }
}

// Get examination results for this school
$results = [];
$stmt = $pdo->prepare(
    "SELECT er.*, s.full_name as student_name, s.student_number, ex.title as examination_title, ex.class_grade, ex.subject, ex.max_marks
     FROM examination_results er
     JOIN students s ON er.student_id = s.id
     JOIN examinations ex ON er.examination_id = ex.id
     WHERE er.school_id = ?
     ORDER BY er.created_at DESC"
);
$stmt->execute([$schoolId]);
$results = $stmt->fetchAll();
?>

<div class="d-flex gap-3 mb-3 flex-wrap">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a></li>
            <li class="breadcrumb-item active" aria-current="page">Examination Results</li>
        </ol>
    </nav>
</div>

<!-- Publish Result Form -->
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-file-exam me-2 text-primary"></i> Publish Examination Result</h4>
    </div>
    <div class="card-body p-0">
        <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        <?php if (isset($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="post">
            <input type="hidden" name="action" value="publish_result">
            <div class="mb-3">
                <label class="form-label small fw-medium">Select Examination Record</label>
                <select name="record_id" class="form-select" required>
                    <option value="">Select a record</option>
                    <?php foreach ($results as $r): ?>
                    <option value="<?php echo (int)$r['id']; ?>">
                        <?php echo e($r['student_number'] . ' - ' . $r['student_name'] . ' - ' . $r['examination_title'] . ' - ' . $r['subject']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Result Status</label>
                <select name="status" class="form-select" required>
                    <option value="">Select status</option>
                    <option value="published">Published</option>
                    <option value="pending">Pending</option>
                    <option value="review">Under Review</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane me-1"></i> Publish Result</button>
            <a href="examinations/index.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>

<!-- Edit Result Form -->
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-edit me-2 text-primary"></i> Edit Result Marks</h4>
    </div>
    <div class="card-body p-0">
        <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        <?php if (isset($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="post">
            <input type="hidden" name="action" value="edit_result">
            <div class="mb-3">
                <label class="form-label small fw-medium">Select Examination Record</label>
                <select name="record_id" class="form-select" required>
                    <option value="">Select a record</option>
                    <?php foreach ($results as $r): ?>
                    <option value="<?php echo (int)$r['id']; ?>">
                        <?php echo e($r['student_number'] . ' - ' . $r['student_name'] . ' - ' . $r['examination_title']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Marks Obtained</label>
                <input type="number" name="marks_obtained" class="form-control" min="0" step="1" required>
                <small class="text-muted">Enter marks obtained (max: <?php echo isset($results[0]['max_marks']) ? $results[0]['max_marks'] : 100; ?>)</small>
            </div>
            <input type="hidden" name="max_marks" value="<?php echo isset($results[0]['max_marks']) ? $results[0]['max_marks'] : 100; ?>">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Update Marks</button>
            <a href="examinations/index.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>

<!-- Results Table -->
<div class="card mt-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-table me-2 text-primary"></i> Examination Results (<span><?php echo count($results); ?></span>)</h4>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Student</th><th>Examination</th><th>Subject</th><th>Class</th><th>Max Marks</th><th>Obtained</th><th>Percentage</th><th>Grade</th><th>Status</th><th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($results as $r): 
                        $percentage = $r['max_marks'] > 0 ? ($r['marks_obtained'] / $r['max_marks']) * 100 : 0;
                        $grade = '';
                        if ($percentage >= 80) $grade = 'A+';
                        elseif ($percentage >= 70) $grade = 'A';
                        elseif ($percentage >= 60) $grade = 'B';
                        elseif ($percentage >= 50) $grade = 'C';
                        elseif ($percentage >= 40) $grade = 'D';
                        else $grade = 'F';
                    ?>
                    <tr>
                        <td><?php echo e($r['student_number'] . ' - ' . $r['student_name']); ?></td>
                        <td><?php echo e($r['examination_title']); ?></td>
                        <td><?php echo e($r['subject'] ?: '-'); ?></td>
                        <td><?php echo e($r['class_grade'] ?: '-'); ?></td>
                        <td><?php echo $r['max_marks'] ?: '-'; ?></td>
                        <td><?php echo $r['marks_obtained'] ?: '-'; ?></td>
                        <td><?php echo number_format($percentage, 2); ?>%</td>
                        <td><?php echo $grade; ?></td>
                        <td><span class="badge bg-<?php echo $r['status'] === 'published' ? 'success' : 'info'; ?>"><?php echo e($r['status']); ?></span></td>
                        <td class="text-end">
                            <?php if ($canManage): ?>
                            <a href="?section=edit&id=<?php echo (int)$r['id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="fas fa-edit"></i></a>
                            <?php endif; ?>
                            <?php if ($canManage && $r['status'] !== 'published'): ?>
                            <form method="post" class="d-inline" onreturn="return confirm('Publish this result?');">
                                <input type="hidden" name="action" value="publish_result">
                                <input type="hidden" name="record_id" value="<?php echo (int)$r['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-outline-success" title="Publish"><i class="fas fa-check"></i></button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>