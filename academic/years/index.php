<?php
$page_title = 'Academic Years';
require_once '../../includes/header.php';
require_once '../../includes/academic.php';
requireAuth();

$schoolId = currentSchoolId();
$years = academic_get_years($pdo, $schoolId);
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editing = null;
if ($editId > 0) {
    $editing = academic_get_year($pdo, $editId, $schoolId);
}

function academic_year_form(array $y = null): string {
    $label = $y['year_label'] ?? '';
    $start = $y['start_date'] ?? '';
    $end = $y['end_date'] ?? '';
    return '<form method="post" action="save.php" class="row g-3">
        ' . csrfField() . '
        <input type="hidden" name="action" value="' . ($y ? 'edit' : 'create') . '">
        <input type="hidden" name="id" value="' . (int)($y['id'] ?? 0) . '">
        <div class="col-md-3"><label class="form-label">Year label</label>
            <input type="text" name="year_label" class="form-control" value="' . e($label) . '" placeholder="2025-2026" required></div>
        <div class="col-md-3"><label class="form-label">Start date</label>
            <input type="date" name="start_date" class="form-control" value="' . e($start) . '" required></div>
        <div class="col-md-3"><label class="form-label">End date</label>
            <input type="date" name="end_date" class="form-control" value="' . e($end) . '" required></div>
        <div class="col-md-3 d-flex align-items-end gap-2">
            <button type="submit" class="btn btn-primary flex-fill">Save</button>
            <a href="index.php" class="btn btn-outline-secondary">Cancel</a>
        </div>
    </form>';
}

$flash = getFlashMessage();
$flashType = $flash['type'] ?? '';
$flashText = $flash['text'] ?? '';
?>

<?php if ($flash): ?>
<div class="alert alert-<?php echo $flashType === 'error' ? 'danger' : 'success'; ?> alert-dismissible fade show" role="alert">
    <?php echo e($flashText); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>

<?php if ($editing): ?>
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="fas fa-edit me-2 text-primary"></i>Edit Academic Year</span>
        <a href="index.php" class="btn btn-outline-secondary btn-sm">Cancel</a>
    </div>
    <div class="card-body"><?php echo academic_year_form($editing); ?></div>
</div>
<?php endif; ?>

<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="fas fa-calendar me-2 text-primary"></i>Academic Years</span>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#yearModal" <?php if (!isStaff()): ?>disabled<?php endif; ?>>
            <i class="fas fa-plus me-1"></i> Add Year
        </button>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr>
                    <th>ID</th><th>Year</th><th>Start</th><th>End</th><th>Status</th><th>Active</th><th class="text-end">Actions</th>
                </tr></thead>
                <tbody>
                    <?php if (empty($years)): ?>
                    <tr><td colspan="7" class="text-center text-secondary py-4">No academic years yet.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($years as $y): ?>
                    <tr>
                        <td><?php echo (int)$y['id']; ?></td>
                        <td><strong><?php echo e($y['year_label']); ?></strong></td>
                        <td><?php echo e($y['start_date']); ?></td>
                        <td><?php echo e($y['end_date']); ?></td>
                        <td><span class="badge bg-secondary"><?php echo e($y['status']); ?></span></td>
                        <td><?php echo (int)$y['is_active'] === 1 ? '<span class="badge bg-success">Yes</span>' : '<span class="badge bg-secondary">No</span>'; ?></td>
                        <td class="text-end">
                            <a href="index.php?edit=<?php echo (int)$y['id']; ?>" class="btn btn-sm btn-outline-info" title="Edit"><i class="fas fa-edit"></i></a>
                            <?php if ((int)$y['is_active'] !== 1): ?>
                            <form method="post" action="save.php" class="d-inline" onsubmit="return confirm('Activate this academic year?');">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="action" value="activate">
                                <input type="hidden" name="id" value="<?php echo (int)$y['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-outline-success" title="Activate"><i class="fas fa-check"></i></button>
                            </form>
                            <?php endif; ?>
                            <?php if ((int)$y['is_active'] === 1): ?>
                            <form method="post" action="save.php" class="d-inline" onsubmit="return confirm('Archive this academic year?');">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="action" value="archive">
                                <input type="hidden" name="id" value="<?php echo (int)$y['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-outline-warning" title="Archive"><i class="fas fa-archive"></i></button>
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

<div class="modal fade" id="yearModal" tabindex="-1" aria-labelledby="yearModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title" id="yearModalLabel">Academic Year</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body"><?php echo academic_year_form(null); ?></div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button></div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
