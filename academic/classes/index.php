<?php
$page_title = 'Academic Classes';
require_once '../../includes/header.php';
require_once '../../includes/academic.php';
requireAuth();

$schoolId = currentSchoolId();
$years = academic_get_years($pdo, $schoolId);
$selectedYearId = isset($_GET['year_id']) ? (int)$_GET['year_id'] : (!empty($years[0]) ? (int)$years[0]['id'] : 0);
$classes = [];
if ($selectedYearId > 0) {
    $classes = academic_get_classes_by_year($pdo, $selectedYearId, $schoolId);
}

$teachers = [];
if ($selectedYearId > 0) {
    $teachers = academic_get_teacher_candidates($pdo, $schoolId);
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
            <div class="col-md-8 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-fill">Load Classes</button>
                <a href="index.php" class="btn btn-outline-secondary"><i class="fas fa-sync-alt"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="fas fa-door-open me-2 text-primary"></i>Classes</span>
        <?php if ($selectedYearId > 0 && isStaff()): ?>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#classModal"><i class="fas fa-plus me-1"></i> Add Class</button>
        <?php endif; ?>
    </div>
    <div class="card-body p-0">
        <?php if (empty($classes)): ?>
        <div class="empty-state"><i class="fas fa-door-open"></i><h5>No classes found</h5></div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr>
                    <th>ID</th><th>Grade</th><th>Section</th><th>Capacity</th><th>Status</th><th class="text-end">Actions</th>
                </tr></thead>
                <tbody>
                    <?php foreach ($classes as $c): ?>
                    <tr>
                        <td><?php echo (int)$c['id']; ?></td>
                        <td><?php echo (int)$c['grade_level']; ?></td>
                        <td><strong><?php echo e($c['section']); ?></strong></td>
                        <td><?php echo $c['capacity'] !== null ? (int)$c['capacity'] : '∞'; ?></td>
                        <td><span class="badge bg-<?php echo (int)$c['is_active'] === 1 ? 'success' : 'secondary'; ?>"><?php echo (int)$c['is_active'] === 1 ? 'Active' : 'Inactive'; ?></span></td>
                        <td class="text-end">
                            <form method="post" action="save.php" class="d-inline" onsubmit="return confirm('Delete this class?');">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="action" value="delete_class">
                                <input type="hidden" name="id" value="<?php echo (int)$c['id']; ?>">
                                <?php if (isStaff()): ?>
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="fas fa-trash"></i></button>
                                <?php endif; ?>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="modal fade" id="classModal" tabindex="-1" aria-labelledby="classModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title" id="classModalLabel">Academic Class</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <?php if ($selectedYearId > 0): ?>
                <form method="post" action="save.php" class="row g-3">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="action" value="class">
                    <input type="hidden" name="year_id" value="<?php echo $selectedYearId; ?>">
                    <div class="col-md-3"><label class="form-label">Academic year</label><select name="academic_year_id" class="form-select" disabled><option value="<?php echo $selectedYearId; ?>"><?php echo e(academic_get_year($pdo, $selectedYearId, $schoolId)['year_label'] ?? ''); ?></option></select></div>
                    <div class="col-md-2"><label class="form-label">Grade level</label><input type="number" name="grade_level" class="form-control" min="1" max="12" required></div>
                    <div class="col-md-2"><label class="form-label">Section</label><input type="text" name="section" class="form-control" required placeholder="A"></div>
                    <div class="col-md-2"><label class="form-label">Capacity</label><input type="number" name="capacity" class="form-control" min="1" placeholder="optional"></div>
                    <div class="col-12"><button type="submit" class="btn btn-primary w-100">Create Class</button></div>
                </form>
                <?php else: ?>
                <div class="alert alert-warning">Select an academic year first.</div>
                <?php endif; ?>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button></div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
