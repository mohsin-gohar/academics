<?php
$page_title = 'Academic Enrollments';
require_once '../../includes/header.php';
require_once '../../includes/academic.php';
requireAuth();

$schoolId = (int)(currentSchoolId() ?? 0);
$userId = (int)($_SESSION['user_id'] ?? 0);
$isManagement = isSchoolManagement();
$isTeacherUser = isTeacher();
$isStudentUser = isStudent();
$isParentUser = function_exists('isParent') ? isParent() : hasRole('parent');
if (!$isManagement && !$isTeacherUser && !$isStudentUser && !$isParentUser) {
    http_response_code(403);
    exit('Forbidden');
}
$years = academic_get_years($pdo, $schoolId);
$selectedYearId = isset($_GET['year_id']) ? (int)$_GET['year_id'] : (!empty($years[0]) ? (int)$years[0]['id'] : 0);
$classes = ($isManagement || $isTeacherUser) && $selectedYearId > 0 ? academic_get_classes_by_year($pdo, $selectedYearId, $schoolId) : [];
$selectedClassId = isset($_GET['class_id']) ? (int)$_GET['class_id'] : 0;
$selectedClass = null;
foreach ($classes as $classOption) {
    if ((int)$classOption['id'] === $selectedClassId) {
        $selectedClass = $classOption;
        break;
    }
}
if ($selectedClass === null) {
    $selectedClassId = 0;
}

$students = [];
if ($isManagement) {
    $studentStmt = $pdo->prepare(
        "SELECT s.id, u.full_name, s.student_number
         FROM students s
         JOIN users u ON u.id = s.user_id AND u.school_id = s.school_id
         WHERE s.school_id = ? AND u.role = 'student' AND u.is_active = 1
         ORDER BY u.full_name ASC LIMIT 500"
    );
    $studentStmt->execute([$schoolId]);
    $students = $studentStmt->fetchAll(PDO::FETCH_ASSOC);
}

$flash = getFlashMessage();$flash = getFlashMessage();
$flashType = $flash['type'] ?? '';
$flashText = $flash['text'] ?? '';
?>

<?php if ($flash): ?>
<div class="alert alert-<?php echo $flashType === 'error' ? 'danger' : 'success'; ?> alert-dismissible fade show" role="alert">
    <?php echo e($flashText); ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label">Academic Year</label>
                <select name="year_id" class="form-select">
                    <?php if (empty($years)): ?>
                    <option value="">No years</option>
                    <?php endif; ?>
                    <?php foreach ($years as $y): ?>
                    <option value="<?php echo (int)$y['id']; ?>" <?php echo $selectedYearId === (int)$y['id'] ? 'selected' : ''; ?>><?php echo e($y['year_label']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Class</label>
                <select name="class_id" class="form-select">
                    <option value="">All classes</option>
                    <?php foreach ($classes as $classOption): ?>
                    <option value="<?php echo (int)$classOption['id']; ?>" <?php echo $selectedClassId === (int)$classOption['id'] ? 'selected' : ''; ?>>
                        Grade <?php echo (int)$classOption['grade_level']; ?>-<?php echo e($classOption['section']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-fill">Load Enrollments</button>
                <a href="index.php" class="btn btn-outline-secondary"><i class="fas fa-sync-alt"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header"><span><i class="fas fa-user-graduate me-2 text-primary"></i>Enroll Student</span></div>
    <div class="card-body">
        <?php if (!$isManagement): ?>
        <div class="alert alert-info mb-0">Enrollment records are read-only for your account.</div>
        <?php elseif ($selectedClass !== null): ?>
        <form method="post" action="save.php" class="row g-3">
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" value="enroll">
            <input type="hidden" name="class_id" value="<?php echo (int)$selectedClass['id']; ?>">
            <input type="hidden" name="year_id" value="<?php echo (int)$selectedClass['academic_year_id']; ?>">
            <div class="col-md-8">
                <label class="form-label">Student</label>
                <select name="student_id" class="form-select" required>
                    <option value="">Select student...</option>
                    <?php foreach ($students as $student): ?>
                    <option value="<?php echo (int)$student['id']; ?>">
                        <?php echo e($student['full_name']); ?> (<?php echo e($student['student_number']); ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-user-plus me-1"></i> Enroll</button>
            </div>
        </form>
        <?php elseif ($selectedClassId > 0): ?>
        <div class="alert alert-warning mb-0">Select a class to enroll a student.</div>
        <?php else: ?>
        <div class="alert alert-warning mb-0">Select an academic year and class to enroll a student.</div>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-header"><span><i class="fas fa-exchange-alt me-2 text-primary"></i>Enrollment Records</span></div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr>
                    <th>ID</th><th>Student</th><th>Class</th><th>Year</th><th>Status</th><th class="text-end">Actions</th>
                </tr></thead>
                <tbody>
                    <?php
                    $where = ['e.school_id = ?'];
                    $params = [$schoolId];
                    if (($isManagement || $isTeacherUser) && $selectedYearId > 0) {
                        $where[] = 'e.academic_year_id = ?';
                        $params[] = $selectedYearId;
                    }
                    if (($isManagement || $isTeacherUser) && $selectedClassId > 0) {
                        $where[] = 'e.class_id = ?';
                        $params[] = $selectedClassId;
                    }
                    if ($isTeacherUser) {
                        $where[] = "EXISTS (
                            SELECT 1 FROM teacher_assignments ta
                            WHERE ta.school_id = e.school_id
                              AND ta.teacher_user_id = ?
                              AND ta.class_id = e.class_id
                              AND (ta.subject_id IS NULL OR e.course_id IS NULL OR ta.subject_id = e.course_id)
                              AND ta.status = 'active'
                              AND ta.valid_from <= CURDATE()
                              AND (ta.valid_to IS NULL OR ta.valid_to >= CURDATE())
                        )";
                        $params[] = $userId;
                    } elseif ($isStudentUser) {
                        $where[] = "EXISTS (
                            SELECT 1 FROM students own_student
                            WHERE own_student.id = e.student_id
                              AND own_student.school_id = e.school_id
                              AND own_student.user_id = ?
                        )";
                        $params[] = $userId;
                    } elseif ($isParentUser) {
                        $where[] = "EXISTS (
                            SELECT 1 FROM parent_student ps
                            JOIN students child ON child.id = ps.student_id AND child.school_id = ps.school_id
                            WHERE ps.parent_id = ? AND ps.school_id = e.school_id
                              AND child.id = e.student_id
                        )";
                        $params[] = $userId;
                    }
                    $stmt = $pdo->prepare(
                        "SELECT e.*, c.section AS class_section, c.grade_level AS class_grade,
                                y.year_label, s.full_name, s.student_number
                         FROM enrollments e
                         LEFT JOIN classes c ON c.id = e.class_id AND c.school_id = e.school_id
                         LEFT JOIN academic_years y ON y.id = e.academic_year_id AND y.school_id = e.school_id
                         LEFT JOIN students s ON s.id = e.student_id AND s.school_id = e.school_id
                         WHERE " . implode(' AND ', $where) . "
                         ORDER BY e.id DESC LIMIT 100"
                    );
                    $stmt->execute($params);
                    $enrollments = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($enrollments as $e): ?>                    foreach ($enrollments as $e): ?>
                    <tr>
                        <td><?php echo (int)$e['id']; ?></td>
                        <td>
                            <?php echo e($e['full_name'] ?: 'Student #' . (int)$e['student_id']); ?>
                            <?php if (!empty($e['student_number'])): ?><br><small class="text-muted"><?php echo e($e['student_number']); ?></small><?php endif; ?>
                        </td>
                        <td>
                            <?php if ($e['class_id']): ?>
                            Grade <?php echo (int)$e['class_grade']; ?>-<?php echo e($e['class_section']); ?>
                            <?php else: ?>
                            <span class="text-muted">Legacy / course-based</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo e($e['year_label'] ?: '—'); ?></td>
                        <td><span class="badge bg-<?php echo strcasecmp((string)$e['status'], 'Enrolled') === 0 ? 'success' : 'secondary'; ?>"><?php echo e($e['status']); ?></span></td>
                        <td class="text-end">
                            <?php if ($isManagement && $e['class_id'] && strcasecmp((string)$e['status'], 'Enrolled') === 0 && $selectedYearId > 0): ?>
                            <form method="post" action="save.php" class="d-inline-flex gap-1 align-items-center" onsubmit="return confirm('Transfer this student to the selected class?');">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="action" value="transfer">
                                <input type="hidden" name="enrollment_id" value="<?php echo (int)$e['id']; ?>">
                                <input type="hidden" name="new_year_id" value="<?php echo (int)$selectedYearId; ?>">
                                <select name="new_class_id" class="form-select form-select-sm" aria-label="Destination class" required style="max-width:150px;">
                                    <option value="">Destination...</option>
                                    <?php foreach ($classes as $classOption): ?>
                                        <option value="<?php echo (int)$classOption['id']; ?>">
                                            Grade <?php echo (int)$classOption['grade_level']; ?>-<?php echo e($classOption['section']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-sm btn-outline-warning" title="Transfer to selected class"><i class="fas fa-exchange-alt"></i></button>
                            </form>
                            <?php endif; ?>                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($enrollments)): ?>
                    <tr><td colspan="6" class="text-center text-secondary py-4">No enrollments yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
