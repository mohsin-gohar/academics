<?php
/**
 * Student report card / result summary (school-scoped).
 */
$page_title = 'Report Card';
require_once __DIR__ . '/../includes/header.php';
requireAuth();

$schoolId = (int)(currentSchoolId() ?? 0);
$actorId = (int)($_SESSION['user_id'] ?? 0);
$studentId = (int)($_GET['student_id'] ?? 0);
if ($schoolId <= 0 || $studentId <= 0) {
    header('Location: ../dashboard.php');
    exit;
}

// Authorization: staff can view school students; student can view own; parent only linked child.
$allowed = false;
if (isSchoolManagement() || isStaff()) {
    $stmt = $pdo->prepare("SELECT id FROM students WHERE id = ? AND school_id = ? LIMIT 1");
    $stmt->execute([$studentId, $schoolId]);
    $allowed = (bool)$stmt->fetchColumn();
} elseif (isStudent()) {
    $stmt = $pdo->prepare("SELECT id FROM students WHERE id = ? AND user_id = ? AND school_id = ? LIMIT 1");
    $stmt->execute([$studentId, $actorId, $schoolId]);
    $allowed = (bool)$stmt->fetchColumn();
} elseif (isParent()) {
    $stmt = $pdo->prepare("SELECT s.id FROM parent_student ps JOIN students s ON s.id = ps.student_id AND s.school_id = ps.school_id WHERE ps.parent_id = ? AND ps.school_id = ? AND s.id = ? LIMIT 1");
    $stmt->execute([$actorId, $schoolId, $studentId]);
    $allowed = (bool)$stmt->fetchColumn();
}
if (!$allowed) {
    http_response_code(403);
    exit('Forbidden');
}

$stmt = $pdo->prepare("SELECT s.*, u.email FROM students s JOIN users u ON u.id = s.user_id WHERE s.id = ? AND s.school_id = ? LIMIT 1");
$stmt->execute([$studentId, $schoolId]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$student) {
    http_response_code(404);
    exit('Student not found');
}

$publishedOnly = !isSchoolManagement() && !isStaff();
$summary = getStudentGradeSummary($pdo, $schoolId, $studentId, $publishedOnly);
$scale = $summary['scale'] ?? getDefaultGradeScale();
$overall = $summary['grade'] ?? calculateLetterGrade((float)($summary['average'] ?? 0), $scale);

$byCourse = [];
foreach (($summary['rows'] ?? []) as $row) {
    $key = (string)$row['course_code'] . '|' . (string)$row['course_name'];
    if (!isset($byCourse[$key])) {
        $byCourse[$key] = [
            'course_code' => $row['course_code'],
            'course_name' => $row['course_name'],
            'rows' => [],
            'weighted' => 0.0,
            'weight' => 0.0,
        ];
    }
    $byCourse[$key]['rows'][] = $row;
    if ($row['marks_obtained'] !== null && (float)$row['max_marks'] > 0) {
        $pct = ((float)$row['marks_obtained'] / (float)$row['max_marks']) * 100;
        $w = (float)$row['weight'];
        $byCourse[$key]['weighted'] += $pct * $w;
        $byCourse[$key]['weight'] += $w;
    }
}
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h2 class="page-title mb-1"><i class="fas fa-file-lines me-2 text-primary"></i>Report Card</h2>
        <p class="text-muted mb-0 small"><?php echo e($student['full_name']); ?> (<?php echo e($student['student_number']); ?>)<?php echo $publishedOnly ? ' — published results only' : ''; ?></p>
    </div>
    <div class="d-flex gap-2">
        <button onclick="window.print()" class="btn btn-outline-secondary btn-sm"><i class="fas fa-print me-1"></i>Print</button>
        <a href="<?php echo isStudent() ? 'my.php' : 'index.php'; ?>" class="btn btn-outline-primary btn-sm"><i class="fas fa-arrow-left me-1"></i>Back</a>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm"><div class="card-body">
            <div class="text-muted small">Overall Average</div>
            <div class="fs-3 fw-bold text-primary"><?php echo (float)$summary['average']; ?>%</div>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm"><div class="card-body">
            <div class="text-muted small">Overall Grade</div>
            <div class="fs-3 fw-bold"><?php echo e($overall['letter_grade'] ?? 'N/A'); ?></div>
            <div class="small text-muted"><?php echo e($overall['remark'] ?? ''); ?></div>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm"><div class="card-body">
            <div class="text-muted small">Courses</div>
            <div class="fs-3 fw-bold"><?php echo count($byCourse); ?></div>
        </div></div>
    </div>
</div>

<?php if (empty($byCourse)): ?>
<div class="alert alert-info">No <?php echo $publishedOnly ? 'published ' : ''; ?>results available yet.</div>
<?php else: ?>
<?php foreach ($byCourse as $course): ?>
    <?php $courseAvg = $course['weight'] > 0 ? round($course['weighted'] / $course['weight'], 1) : 0; $courseGrade = calculateLetterGrade((float)$courseAvg, $scale); ?>
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="fw-bold"><?php echo e($course['course_code'] . ' — ' . $course['course_name']); ?></div>
            <div>
                <span class="badge bg-primary me-1"><?php echo $courseAvg; ?>%</span>
                <span class="badge bg-secondary"><?php echo e($courseGrade['letter_grade']); ?></span>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th>Assessment</th><th>Type</th><th class="text-center">Marks</th><th class="text-center">Max</th><th class="text-center">%</th><th class="text-center">Grade</th><th>Remarks</th></tr></thead>
                    <tbody>
                    <?php foreach ($course['rows'] as $r): ?>
                        <?php $pct = ((float)$r['max_marks'] > 0 && $r['marks_obtained'] !== null) ? round(((float)$r['marks_obtained'] / (float)$r['max_marks']) * 100, 1) : null; $g = $pct === null ? null : calculateLetterGrade((float)$pct, $scale); ?>
                        <tr>
                            <td><?php echo e($r['title']); ?></td>
                            <td><span class="badge bg-secondary bg-opacity-75"><?php echo e(getAssessmentTypes()[$r['assessment_type']] ?? $r['assessment_type']); ?></span></td>
                            <td class="text-center"><?php echo $r['marks_obtained'] === null ? '—' : (float)$r['marks_obtained']; ?></td>
                            <td class="text-center"><?php echo (float)$r['max_marks']; ?></td>
                            <td class="text-center"><?php echo $pct === null ? '—' : $pct . '%'; ?></td>
                            <td class="text-center"><?php echo $g ? e($g['letter_grade']) : '—'; ?></td>
                            <td class="text-muted small"><?php echo e($r['remarks'] ?? '—'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endforeach; ?>
<?php endif; ?>

<div class="card border-0 shadow-sm mt-3">
    <div class="card-header bg-white fw-bold">Grading Scale</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead class="table-light"><tr><th>Grade</th><th>Min %</th><th>Max %</th><th>Remark</th></tr></thead>
                <tbody>
                    <?php foreach ($scale as $s): ?>
                    <tr><td class="fw-semibold"><?php echo e($s['letter_grade']); ?></td><td><?php echo (float)$s['min_percent']; ?></td><td><?php echo (float)$s['max_percent']; ?></td><td><?php echo e($s['remark'] ?? ''); ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
