<?php
/**
 * Gradebook: list assessments by course (staff) / own grades link.
 */
$page_title = 'Gradebook';
require_once __DIR__ . '/../includes/header.php';
requireStaff();

$schoolId = (int)(currentSchoolId() ?? 0);
if ($schoolId <= 0) { header('Location: ../dashboard.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_publish'])) {
    if (!isSchoolManagement()) {
        http_response_code(403);
        exit('Only school management can publish or unpublish assessment results.');
    }
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('error', 'Invalid request token.');
    } else {
        $aid = (int)($_POST['assessment_id'] ?? 0);
        $publish = (int)($_POST['publish'] ?? 0) === 1;
        $owns = $pdo->prepare("SELECT id FROM assessments WHERE id = ? AND school_id = ? LIMIT 1");
        $owns->execute([$aid, $schoolId]);
        if ($owns->fetchColumn()) {
            setAssessmentPublished($pdo, $schoolId, $aid, $publish, (int)($_SESSION['user_id'] ?? 0));
            setFlashMessage('success', $publish ? 'Assessment results published.' : 'Assessment results unpublished.');
        } else {
            setFlashMessage('error', 'Assessment not found.');
        }
    }
    $redirCourse = (int)($_POST['course_id'] ?? 0);
    header('Location: index.php' . ($redirCourse > 0 ? '?course_id=' . $redirCourse : ''));
    exit;
}

// School management can manage every course; teachers only see courses
// assigned directly or through an active class/subject assignment.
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
    $stmt->execute([(int)($_SESSION['user_id'] ?? 0), $schoolId, (int)($_SESSION['user_id'] ?? 0)]);
} else {
    $stmt = $pdo->prepare("SELECT id, course_code, course_name FROM courses WHERE school_id = ? ORDER BY course_name ASC");
    $stmt->execute([$schoolId]);
}
$courses = $stmt->fetchAll();

$selectedCourse = isset($_GET['course_id']) ? (int)$_GET['course_id'] : (count($courses) ? (int)$courses[0]['id'] : 0);
$assessments = $selectedCourse > 0 ? getAssessmentsByCourse($pdo, $schoolId, $selectedCourse) : [];
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h2 class="page-title mb-1"><i class="fas fa-clipboard-list me-2 text-primary"></i>Gradebook</h2>
        <p class="text-muted mb-0 small">Assessments and marks per course.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="create.php" class="btn btn-primary btn-sm"><i class="fas fa-plus me-1"></i>New Assessment</a>
        <a href="scales.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-sliders me-1"></i>Grading Scales</a>
        <a href="schedule.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-calendar-alt me-1"></i>Exam Schedule</a>
        <?php if ($selectedCourse > 0): ?>
            <a href="view.php?course_id=<?php echo $selectedCourse; ?>" class="btn btn-outline-primary btn-sm"><i class="fas fa-table me-1"></i>Gradebook View</a>
        <?php endif; ?>
    </div>
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="get" class="row g-2 align-items-end">
            <div class="col-auto">
                <label class="form-label small fw-semibold mb-1">Course</label>
                <select name="course_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <?php foreach ($courses as $c): ?>
                        <option value="<?php echo (int)$c['id']; ?>" <?php echo $selectedCourse === (int)$c['id'] ? 'selected' : ''; ?>>
                            <?php echo e($c['course_code'] . ' — ' . $c['course_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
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
                        <th>Title</th>
                        <th>Type</th>
                        <th class="text-center">Max Marks</th>
                        <th class="text-center">Weight</th>
                        <th>Due Date</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($assessments)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">No assessments for this course yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($assessments as $a): ?>
                            <tr>
                                <td class="fw-semibold"><?php echo e($a['title']); ?></td>
                                <td><span class="badge bg-secondary bg-opacity-75"><?php echo e(getAssessmentTypes()[$a['assessment_type']] ?? $a['assessment_type']); ?></span></td>
                                <td class="text-center"><?php echo (float)$a['max_marks']; ?></td>
                                <td class="text-center"><?php echo (float)$a['weight']; ?></td>
                                <td class="text-muted small"><?php echo $a['due_date'] ? e(formatDate($a['due_date'])) : '—'; ?></td>
                                <td class="text-center">
                                    <?php $published = (int)($a['is_published'] ?? 1) === 1; ?>
                                    <span class="badge bg-<?php echo $published ? 'success' : 'warning'; ?>"><?php echo $published ? 'Published' : 'Draft'; ?></span>
                                </td>
                                <td class="text-center">
                                    <div class="d-inline-flex gap-1">
                                        <a href="enter.php?assessment_id=<?php echo (int)$a['id']; ?>" class="btn btn-sm btn-outline-primary" title="Enter marks"><i class="fas fa-pen"></i></a>
                                        <?php if (isSchoolManagement()): ?>
                                        <form method="post" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                                            <input type="hidden" name="toggle_publish" value="1">
                                            <input type="hidden" name="assessment_id" value="<?php echo (int)$a['id']; ?>">
                                            <input type="hidden" name="course_id" value="<?php echo $selectedCourse; ?>">
                                            <input type="hidden" name="publish" value="<?php echo $published ? '0' : '1'; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-<?php echo $published ? 'warning' : 'success'; ?>" title="<?php echo $published ? 'Unpublish' : 'Publish'; ?>">
                                                <i class="fas fa-<?php echo $published ? 'eye-slash' : 'eye'; ?>"></i>
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                    </div>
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