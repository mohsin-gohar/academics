<?php
/**
 * Create a new assessment.
 */
$page_title = 'New Assessment';
require_once __DIR__ . '/../includes/header.php';
requireStaff();

$schoolId = (int)(currentSchoolId() ?? 0);
if ($schoolId <= 0) { header('Location: ../dashboard.php'); exit; }

$currentUserId = (int)($_SESSION['user_id'] ?? 0);
if (isTeacher()) {
    $stmt = $pdo->prepare(
        "SELECT DISTINCT c.id, c.course_code, c.course_name
         FROM courses c
         LEFT JOIN teacher_assignments ta
           ON ta.school_id = c.school_id AND ta.subject_id = c.id
          AND ta.teacher_user_id = ? AND ta.status = 'active'
          AND ta.valid_from <= CURDATE()
          AND (ta.valid_to IS NULL OR ta.valid_to >= CURDATE())
         WHERE c.school_id = ? AND (c.instructor_id = ? OR ta.id IS NOT NULL)
         ORDER BY c.course_name ASC"
    );
    $stmt->execute([$currentUserId, $schoolId, $currentUserId]);
} else {
    $stmt = $pdo->prepare("SELECT id, course_code, course_name FROM courses WHERE school_id = ? ORDER BY course_name ASC");
    $stmt->execute([$schoolId]);
}
$courses = $stmt->fetchAll();

$invigilators = [];
if (isSchoolManagement()) {
    $invigilatorStmt = $pdo->prepare(
        "SELECT id, full_name FROM users
         WHERE school_id = ? AND role = 'teacher' AND is_active = 1
         ORDER BY full_name ASC"
    );
    $invigilatorStmt->execute([$schoolId]);
    $invigilators = $invigilatorStmt->fetchAll(PDO::FETCH_ASSOC);
}

$errors = [];
$old = [
    'course_id' => (int)($_GET['course_id'] ?? 0),
    'title' => '',
    'assessment_type' => 'exam',
    'max_marks' => '100',
    'weight' => '1',
    'due_date' => '',
    'exam_date' => '',
    'exam_time' => '',
    'exam_end_time' => '',
    'room' => '',
    'invigilator_user_id' => '',
    'description' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid form token.';
    } else {
        foreach (array_keys($old) as $k) {
            if (isset($_POST[$k])) $old[$k] = trim((string)$_POST[$k]);
        }
        if ((int)$old['course_id'] <= 0) $errors[] = 'Course is required.';
        elseif (isTeacher() && !teacherCanAccessCourse($pdo, $schoolId, $currentUserId, (int)$old['course_id'])) $errors[] = 'You are not assigned to this course.';
        if ($old['title'] === '') $errors[] = 'Title is required.';
        if (!is_numeric($old['max_marks']) || (float)$old['max_marks'] <= 0) $errors[] = 'Max marks must be positive.';
        if (!is_numeric($old['weight']) || (float)$old['weight'] <= 0) $errors[] = 'Weight must be positive.';
        if (!array_key_exists($old['assessment_type'], getAssessmentTypes())) $errors[] = 'Invalid type.';

        if ($old['exam_date'] !== '') {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $old['exam_date'])
                || !checkdate((int)substr($old['exam_date'], 5, 2), (int)substr($old['exam_date'], 8, 2), (int)substr($old['exam_date'], 0, 4))) {
                $errors[] = 'Exam date must be a real calendar date in YYYY-MM-DD format.';
            }
        }
        foreach (['exam_time', 'exam_end_time'] as $timeField) {
            if ($old[$timeField] !== '' && !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/', $old[$timeField])) {
                $errors[] = ($timeField === 'exam_time' ? 'Start time' : 'End time') . ' must be a valid 24-hour time.';
            }
        }

        $hasScheduleDetails = $old['exam_date'] !== '' || $old['exam_time'] !== ''
            || $old['exam_end_time'] !== '' || $old['room'] !== '' || $old['invigilator_user_id'] !== '';
        if ($hasScheduleDetails) {
            if ($old['exam_date'] === '' || $old['exam_time'] === '' || $old['exam_end_time'] === '' || $old['room'] === '') {
                $errors[] = 'A scheduled exam requires date, start time, end time and room.';
            }
            if ($old['exam_time'] !== '' && $old['exam_end_time'] !== ''
                && preg_match('/^\d{2}:\d{2}/', $old['exam_time'])
                && preg_match('/^\d{2}:\d{2}/', $old['exam_end_time'])
                && substr($old['exam_end_time'], 0, 5) <= substr($old['exam_time'], 0, 5)) {
                $errors[] = 'Exam end time must be later than start time on the same day.';
            }
        }

        if (mb_strlen($old['room']) > 100) $errors[] = 'Room must not exceed 100 characters.';
        $invigilatorId = ctype_digit($old['invigilator_user_id']) ? (int)$old['invigilator_user_id'] : 0;
        if ($old['invigilator_user_id'] !== '' && $invigilatorId <= 0) {
            $errors[] = 'Invalid invigilator selection.';
        }
        if (isTeacher() && $invigilatorId > 0) {
            $errors[] = 'Only school management can assign exam invigilators.';
        }
        if ($invigilatorId > 0 && !isValidExamInvigilator($pdo, $schoolId, $invigilatorId)) {
            $errors[] = 'Selected invigilator must be an active teacher in this school.';
        }
        $examLocks = [];
        if (empty($errors) && $hasScheduleDetails) {
            $locks = acquireExamScheduleLocks(
                $pdo,
                $schoolId,
                $old['exam_date'],
                $old['room'],
                $invigilatorId > 0 ? $invigilatorId : null,
                5
            );
            if ($locks === false) {
                $errors[] = 'This exam slot is currently being booked. Please retry in a few seconds.';
            } else {
                $examLocks = $locks;
            }
        }

        // Advisory locks serialize simultaneous bookings for the same room or
        // invigilator. Recheck conflicts only after both locks are held.
        if (empty($errors) && $hasScheduleDetails
            && hasExamRoomConflict($pdo, $schoolId, $old['exam_date'], $old['exam_time'], $old['room'], $old['exam_end_time'])) {
            $errors[] = 'The selected room overlaps another scheduled exam.';
        }
        if (empty($errors) && $invigilatorId > 0
            && hasExamInvigilatorConflict($pdo, $schoolId, $invigilatorId, $old['exam_date'], $old['exam_time'], $old['exam_end_time'])) {
            $errors[] = 'The selected invigilator is already assigned to an overlapping exam.';
        }

        if (empty($errors)) {
            try {
                $pdo->beginTransaction();
                $id = createAssessment($pdo, $schoolId, (int)$old['course_id'], $old['title'], $old['assessment_type'], (float)$old['max_marks'], (float)$old['weight'], $old['due_date'] !== '' ? $old['due_date'] : null, $old['description'] !== '' ? $old['description'] : null, (int)($_SESSION['user_id'] ?? 0));
                if ($id <= 0) {
                    throw new RuntimeException('Selected course does not belong to this school.');
                }

                $up = $pdo->prepare(
                    "UPDATE assessments
                     SET exam_date = ?, exam_time = ?, exam_end_time = ?, room = ?, invigilator_user_id = ?
                     WHERE id = ? AND school_id = ?"
                );
                $up->execute([
                    $old['exam_date'] !== '' ? $old['exam_date'] : null,
                    $old['exam_time'] !== '' ? $old['exam_time'] : null,
                    $old['exam_end_time'] !== '' ? $old['exam_end_time'] : null,
                    $old['room'] !== '' ? mb_substr($old['room'], 0, 100) : null,
                    $invigilatorId > 0 ? $invigilatorId : null,
                    $id,
                    $schoolId,
                ]);
                $pdo->commit();

                releaseExamScheduleLocks($pdo, $examLocks);
                setFlashMessage('success', 'Assessment created.');
                header('Location: index.php?course_id=' . (int)$old['course_id']);
                exit;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log('Assessment creation failed: ' . $e->getMessage());
                $errors[] = $e instanceof RuntimeException
                    ? $e->getMessage()
                    : 'Assessment could not be saved. Please retry.';
            }
        }

        if ($examLocks) {
            releaseExamScheduleLocks($pdo, $examLocks);
        }
    }
}
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h2 class="page-title mb-1"><i class="fas fa-plus-circle me-2 text-primary"></i>New Assessment</h2>
        <p class="text-muted mb-0 small">Create an exam, quiz, assignment or project.</p>
    </div>
    <a href="index.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left me-1"></i>Back</a>
</div>

<?php if ($errors): ?>
    <div class="alert alert-danger"><?php foreach ($errors as $e): ?><div><?php echo e($e); ?></div><?php endforeach; ?></div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Course <span class="text-danger">*</span></label>
                    <select name="course_id" class="form-select" required>
                        <option value="">Select course</option>
                        <?php foreach ($courses as $c): ?>
                            <option value="<?php echo (int)$c['id']; ?>" <?php echo (int)$old['course_id'] === (int)$c['id'] ? 'selected' : ''; ?>><?php echo e($c['course_code'] . ' — ' . $c['course_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Title <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control" value="<?php echo e($old['title']); ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Type</label>
                    <select name="assessment_type" class="form-select">
                        <?php foreach (getAssessmentTypes() as $k => $v): ?>
                            <option value="<?php echo e($k); ?>" <?php echo $old['assessment_type'] === $k ? 'selected' : ''; ?>><?php echo e($v); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Max Marks</label>
                    <input type="number" step="0.01" min="1" name="max_marks" class="form-control" value="<?php echo e($old['max_marks']); ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Weight</label>
                    <input type="number" step="0.01" min="0.01" name="weight" class="form-control" value="<?php echo e($old['weight']); ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Due Date</label>
                    <input type="date" name="due_date" class="form-control" value="<?php echo e($old['due_date']); ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Exam Date</label>
                    <input type="date" name="exam_date" class="form-control" value="<?php echo e($old['exam_date']); ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Start Time</label>
                    <input type="time" name="exam_time" class="form-control" value="<?php echo e($old['exam_time']); ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">End Time</label>
                    <input type="time" name="exam_end_time" class="form-control" value="<?php echo e($old['exam_end_time']); ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Room / Hall</label>
                    <input type="text" name="room" class="form-control" maxlength="100" value="<?php echo e($old['room']); ?>" placeholder="Room / Hall">
                </div>
                <?php if (isSchoolManagement()): ?>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Invigilator</label>
                    <select name="invigilator_user_id" class="form-select">
                        <option value="">Not assigned</option>
                        <?php foreach ($invigilators as $teacher): ?>
                            <option value="<?php echo (int)$teacher['id']; ?>" <?php echo (int)$old['invigilator_user_id'] === (int)$teacher['id'] ? 'selected' : ''; ?>><?php echo e($teacher['full_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <div class="col-12">
                    <label class="form-label fw-semibold">Description</label>
                    <textarea name="description" class="form-control" rows="3"><?php echo e($old['description']); ?></textarea>
                </div>
            </div>
            <div class="d-grid mt-4">
                <button type="submit" class="btn btn-primary btn-lg"><i class="fas fa-save me-2"></i> Create Assessment</button>
            </div>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>