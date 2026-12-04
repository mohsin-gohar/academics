<?php
$page_title = 'Academic Promotions';
require_once '../../includes/header.php';
require_once '../../includes/academic.php';
requireSchoolManagement();

$schoolId = currentSchoolId();
$years = academic_get_years($pdo, $schoolId);
$selectedFromYearId = isset($_GET['from_year_id']) ? (int)$_GET['from_year_id'] : (!empty($years[0]) ? (int)$years[0]['id'] : 0);
$selectedToYearId = isset($_GET['to_year_id']) ? (int)$_GET['to_year_id'] : (!empty($years[0]) ? (int)$years[0]['id'] : 0);
$fromClasses = [];
$toClasses = [];
$fromClassId = isset($_GET['from_class_id']) ? (int)$_GET['from_class_id'] : 0;
$toClassId = isset($_GET['to_class_id']) ? (int)$_GET['to_class_id'] : 0;
$students = [];

if ($selectedFromYearId > 0) {
    $fromClasses = academic_get_classes_by_year($pdo, $selectedFromYearId, $schoolId);
}
if ($selectedToYearId > 0) {
    $toClasses = academic_get_classes_by_year($pdo, $selectedToYearId, $schoolId);
}
if ($fromClassId > 0) {
    $stmt = $pdo->prepare("SELECT e.student_id, st.full_name, e.status FROM enrollments e JOIN students st ON st.id = e.student_id AND st.school_id = e.school_id WHERE e.school_id = ? AND e.class_id = ? ORDER BY e.student_id ASC");
    $stmt->execute([$schoolId, $fromClassId]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$flash = getFlashMessage();
$flashType = $flash['type'] ?? '';
$flashText = $flash['text'] ?? '';
?>

<?php if ($flash): ?>
<div class="alert alert-<?php echo $flashType === 'error' ? 'danger' : 'success'; ?> alert-dismissible fade show" role="alert">
    <?php echo e($flashText); ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>

<div class="card mb-4">
    <div class="card-header"><span><i class="fas fa-arrow-up-right-dots me-2 text-primary"></i>Student Promotion</span></div>
    <div class="card-body">
        <form method="post" action="save.php" class="row g-3">
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" value="promote">
            <div class="col-md-3">
                <label class="form-label">From academic year</label>
                <select name="from_year_id" class="form-select" id="promoteFromYear" required>
                    <option value="">Select</option>
                    <?php foreach ($years as $y): ?>
                    <option value="<?php echo (int)$y['id']; ?>" <?php echo $selectedFromYearId === (int)$y['id'] ? 'selected' : ''; ?>><?php echo e($y['year_label']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">From class</label>
                <select name="from_class_id" class="form-select" id="promoteFromClass" required>
                    <option value="">Select</option>
                    <?php foreach ($fromClasses as $c): ?>
                    <option value="<?php echo (int)$c['id']; ?>" <?php echo $fromClassId === (int)$c['id'] ? 'selected' : ''; ?>><?php echo (int)$c['grade_level']; ?> - <?php echo e($c['section']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">To academic year</label>
                <select name="to_year_id" class="form-select" id="promoteToYear" required>
                    <option value="">Select</option>
                    <?php foreach ($years as $y): ?>
                    <option value="<?php echo (int)$y['id']; ?>" <?php echo $selectedToYearId === (int)$y['id'] ? 'selected' : ''; ?>><?php echo e($y['year_label']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">To class</label>
                <select name="to_class_id" class="form-select" id="promoteToClass" required>
                    <option value="">Select</option>
                    <?php foreach ($toClasses as $c): ?>
                    <option value="<?php echo (int)$c['id']; ?>" <?php echo $toClassId === (int)$c['id'] ? 'selected' : ''; ?>><?php echo (int)$c['grade_level']; ?> - <?php echo e($c['section']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 d-flex align-items-end">
                <button type="submit" class="btn btn-primary" id="promoteSubmit"><i class="fas fa-arrow-up me-1"></i>Promote Selected</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><span><i class="fas fa-users me-2 text-primary"></i>Students in source class</span></div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th>ID</th><th>Student</th><th>Status</th><th class="text-end">Promote</th></tr></thead>
                <tbody>
                    <?php if (empty($students)): ?>
                    <tr><td colspan="4" class="text-center text-secondary py-4">Select a source class to list students.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($students as $s): ?>
                    <tr>
                        <td><?php echo (int)$s['student_id']; ?></td>
                        <td><?php echo e($s['full_name']); ?></td>
                        <td><span class="badge bg-secondary"><?php echo e($s['status']); ?></span></td>
                        <td class="text-end">
                            <?php if (isStaff()): ?>
                            <form method="post" action="save.php" class="d-inline" onsubmit="return confirm('Promote this student?');">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="action" value="promote_one">
                                <input type="hidden" name="from_year_id" value="<?php echo $selectedFromYearId; ?>">
                                <input type="hidden" name="from_class_id" value="<?php echo $fromClassId; ?>">
                                <input type="hidden" name="to_year_id" value="<?php echo $selectedToYearId; ?>">
                                <input type="hidden" name="to_class_id" value="<?php echo $toClassId; ?>">
                                <input type="hidden" name="student_ids[]" value="<?php echo (int)$s['student_id']; ?>">
                                <button type="submit" class="btn btn-sm btn-outline-primary" title="Promote"><i class="fas fa-arrow-up"></i></button>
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

<?php require_once '../../includes/footer.php'; ?>
