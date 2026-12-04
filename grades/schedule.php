<?php
/**
 * School-scoped exam schedule. Teachers see only exams for courses they teach.
 */
$page_title = 'Exam Schedule';
require_once __DIR__ . '/../includes/header.php';
requireStaff();

$schoolId = (int)(currentSchoolId() ?? 0);
if ($schoolId <= 0) {
    header('Location: ../dashboard.php');
    exit;
}

$from = trim((string)($_GET['from'] ?? date('Y-m-d')));
$to = trim((string)($_GET['to'] ?? date('Y-m-d', strtotime('+90 days'))));
foreach (['from' => &$from, 'to' => &$to] as $key => &$value) {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)
        || !checkdate((int)substr($value, 5, 2), (int)substr($value, 8, 2), (int)substr($value, 0, 4))) {
        $value = $key === 'from' ? date('Y-m-d') : date('Y-m-d', strtotime('+90 days'));
    }
}
unset($value);

$sql = "SELECT a.id, a.title, a.assessment_type, a.exam_date, a.exam_time,
               a.exam_end_time, a.room, a.invigilator_user_id,
               inv.full_name AS invigilator_name,
               c.id AS course_id, c.course_code, c.course_name
        FROM assessments a
        JOIN courses c ON c.id = a.course_id AND c.school_id = a.school_id
        LEFT JOIN users inv ON inv.id = a.invigilator_user_id AND inv.school_id = a.school_id
        WHERE a.school_id = ? AND a.exam_date IS NOT NULL
          AND a.exam_date BETWEEN ? AND ?";
$params = [$schoolId, $from, $to];

if (isTeacher()) {
    $sql .= " AND (
        c.instructor_id = ?
        OR EXISTS (
            SELECT 1 FROM teacher_assignments ta
            WHERE ta.school_id = a.school_id
              AND ta.teacher_user_id = ?
              AND ta.subject_id = c.id
              AND ta.status = 'active'
              AND ta.valid_from <= a.exam_date
              AND (ta.valid_to IS NULL OR ta.valid_to >= a.exam_date)
        )
        OR a.invigilator_user_id = ?
    )";
    $userId = (int)($_SESSION['user_id'] ?? 0);
    $params[] = $userId;
    $params[] = $userId;
    $params[] = $userId;
}
$sql .= " ORDER BY a.exam_date ASC, a.exam_time ASC, a.room ASC, c.course_name ASC, a.id ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$exams = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h2 class="page-title mb-1"><i class="fas fa-calendar-alt me-2 text-primary"></i>Exam Schedule</h2>
        <p class="text-muted mb-0 small">Scheduled assessments by date, time and room.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="index.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left me-1"></i>Gradebook</a>
        <a href="create.php" class="btn btn-primary btn-sm"><i class="fas fa-plus me-1"></i>New Assessment</a>
    </div>
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="get" class="row g-2 align-items-end">
            <div class="col-auto">
                <label class="form-label small fw-semibold mb-1">From</label>
                <input type="date" name="from" class="form-control form-control-sm" value="<?php echo e($from); ?>">
            </div>
            <div class="col-auto">
                <label class="form-label small fw-semibold mb-1">To</label>
                <input type="date" name="to" class="form-control form-control-sm" value="<?php echo e($to); ?>">
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-filter me-1"></i>Apply</button>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date</th><th>Time</th><th>Course</th><th>Assessment</th><th>Type</th><th>Room</th><th>Invigilator</th><th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$exams): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">No scheduled exams in this date range.</td></tr>
                    <?php else: ?>
                        <?php foreach ($exams as $exam): ?>
                            <tr>
                                <td class="fw-semibold"><?php echo e($exam['exam_date']); ?></td>
                                <td><?php
                                    $startTime = $exam['exam_time'] ? substr((string)$exam['exam_time'], 0, 5) : '';
                                    $endTime = $exam['exam_end_time'] ? substr((string)$exam['exam_end_time'], 0, 5) : '';
                                    echo $startTime !== '' ? e($startTime . ($endTime !== '' ? ' – ' . $endTime : '')) : '—';
                                ?></td>
                                <td><span class="fw-semibold"><?php echo e($exam['course_code']); ?></span><div class="small text-muted"><?php echo e($exam['course_name']); ?></div></td>
                                <td><?php echo e($exam['title']); ?></td>
                                <td><span class="badge bg-secondary"><?php echo e(getAssessmentTypes()[$exam['assessment_type']] ?? $exam['assessment_type']); ?></span></td>
                                <td><?php echo e($exam['room'] ?: '—'); ?></td>
                                <td><?php echo e($exam['invigilator_name'] ?: '—'); ?></td>
                                <td>
                                    <?php if (isSchoolManagement() || teacherCanAccessCourse($pdo, $schoolId, (int)($_SESSION['user_id'] ?? 0), (int)$exam['course_id'])): ?>
                                        <a class="btn btn-sm btn-outline-primary" href="enter.php?assessment_id=<?php echo (int)$exam['id']; ?>">Marks</a>
                                    <?php else: ?>
                                        <span class="text-muted small">Invigilator duty</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
