<?php
$page_title = 'Academic Terms';
require_once '../../includes/header.php';
require_once '../../includes/academic.php';
requireAuth();

$schoolId = currentSchoolId();
$years = academic_get_years($pdo, $schoolId);
$selectedYearId = isset($_GET['year_id']) ? (int)$_GET['year_id'] : (!empty($years[0]) ? (int)$years[0]['id'] : 0);
$terms = academic_get_terms($pdo, $selectedYearId, $schoolId);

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
                <button type="submit" class="btn btn-primary flex-fill">Load Terms</button>
                <a href="index.php" class="btn btn-outline-secondary"><i class="fas fa-sync-alt"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="fas fa-layer-branch me-2 text-primary"></i>Terms — <?php echo $selectedYearId ? e(academic_get_year($pdo, $selectedYearId, $schoolId)['year_label'] ?? '') : 'N/A'; ?> (<?php echo count($terms); ?>)</span>
        <?php if ($selectedYearId > 0 && isStaff()): ?>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#termModal"><i class="fas fa-plus me-1"></i> Add Term</button>
        <?php endif; ?>
    </div>
    <div class="card-body p-0">
        <?php if (empty($terms)): ?>
        <div class="empty-state"><i class="fas fa-layer-branch"></i><h5>No terms found</h5></div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th>ID</th><th>Term</th><th>Start</th><th>End</th><th>Active</th><th>Order</th></tr></thead>
                <tbody>
                    <?php foreach ($terms as $t): ?>
                    <tr>
                        <td><?php echo (int)$t['id']; ?></td>
                        <td><strong><?php echo e($t['name']); ?></strong></td>
                        <td><?php echo e($t['start_date']); ?></td>
                        <td><?php echo e($t['end_date']); ?></td>
                        <td><?php echo (int)$t['is_active'] === 1 ? '<span class="badge bg-success">Yes</span>' : '<span class="badge bg-secondary">No</span>'; ?></td>
                        <td><?php echo (int)$t['sort_order']; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="modal fade" id="termModal" tabindex="-1" aria-labelledby="termModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title" id="termModalLabel">Academic Term</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <?php if ($selectedYearId > 0): ?>
                <form method="post" action="save.php" class="row g-3">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="action" value="term">
                    <input type="hidden" name="year_id" value="<?php echo $selectedYearId; ?>">
                    <div class="col-md-4"><label class="form-label">Term name</label><input type="text" name="name" class="form-control" required></div>
                    <div class="col-md-3"><label class="form-label">Start</label><input type="date" name="start_date" class="form-control" required></div>
                    <div class="col-md-3"><label class="form-label">End</label><input type="date" name="end_date" class="form-control" required></div>
                    <div class="col-md-2"><label class="form-label">Order</label><input type="number" name="sort_order" class="form-control" value="0" min="0"></div>
                    <div class="col-12"><button type="submit" class="btn btn-primary w-100">Save Term</button></div>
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
