<?php
$page_title = 'Grading Scales';
require_once __DIR__ . '/../includes/header.php';
requireSchoolManagement();

$schoolId = (int)(currentSchoolId() ?? 0);
if ($schoolId <= 0) { header('Location: ../dashboard.php'); exit; }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token.';
    } else {
        $action = (string)($_POST['action'] ?? '');
        try {
            if ($action === 'save') {
                $id = (int)($_POST['id'] ?? 0) ?: null;
                saveGradeScaleRow($pdo, $schoolId, $_POST, $id);
                setFlashMessage('success', $id ? 'Grade scale row updated.' : 'Grade scale row added.');
                header('Location: scales.php');
                exit;
            }
            if ($action === 'delete') {
                deleteGradeScaleRow($pdo, $schoolId, (int)($_POST['id'] ?? 0));
                setFlashMessage('success', 'Grade scale row deleted.');
                header('Location: scales.php');
                exit;
            }
        } catch (Throwable $e) {
            $errors[] = $e->getMessage();
        }
    }
}

$rows = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM grade_scales WHERE school_id = ? ORDER BY min_percent DESC, sort_order ASC, id ASC");
    $stmt->execute([$schoolId]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $errors[] = 'Grade scale table not available. Run migrations.';
}
$usingDefault = empty($rows);
$display = $usingDefault ? getDefaultGradeScale() : $rows;
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h2 class="page-title mb-1"><i class="fas fa-sliders me-2 text-primary"></i>Grading Scales</h2>
        <p class="text-muted mb-0 small">Configure grade boundaries used for report cards and results.</p>
    </div>
    <a href="index.php" class="btn btn-outline-secondary btn-sm">Back to Gradebook</a>
</div>
<?php if ($errors): ?><div class="alert alert-danger"><?php foreach ($errors as $e): ?><div><?php echo e($e); ?></div><?php endforeach; ?></div><?php endif; ?>
<?php if ($usingDefault): ?><div class="alert alert-info">No custom scale configured. The default scale below is currently used. Add rows to override it for this school.</div><?php endif; ?>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-header bg-white fw-bold">Current Scale</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light"><tr><th>Min %</th><th>Max %</th><th>Grade</th><th>Point</th><th>Remark</th><th>Sort</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($display as $r): ?>
                    <tr>
                        <td><?php echo (float)$r['min_percent']; ?></td>
                        <td><?php echo (float)$r['max_percent']; ?></td>
                        <td class="fw-semibold"><?php echo e($r['letter_grade']); ?></td>
                        <td><?php echo $r['grade_point'] !== null ? (float)$r['grade_point'] : '—'; ?></td>
                        <td><?php echo e($r['remark'] ?? ''); ?></td>
                        <td><?php echo (int)($r['sort_order'] ?? 0); ?></td>
                        <td class="text-end">
                            <?php if (!$usingDefault): ?>
                            <form method="post" class="d-inline" onsubmit="return confirm('Delete this grade row?');">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
                                <button class="btn btn-sm btn-outline-danger" type="submit"><i class="fas fa-trash"></i></button>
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

<div class="card border-0 shadow-sm" style="max-width:760px;">
    <div class="card-header bg-white fw-bold">Add Scale Row</div>
    <div class="card-body">
        <form method="post" class="row g-2">
            <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
            <input type="hidden" name="action" value="save">
            <div class="col-md-2"><label class="form-label small">Min %</label><input type="number" step="0.01" min="0" max="100" name="min_percent" class="form-control" required></div>
            <div class="col-md-2"><label class="form-label small">Max %</label><input type="number" step="0.01" min="0" max="100" name="max_percent" class="form-control" required></div>
            <div class="col-md-2"><label class="form-label small">Grade</label><input type="text" name="letter_grade" class="form-control" maxlength="10" required></div>
            <div class="col-md-2"><label class="form-label small">Point</label><input type="number" step="0.01" name="grade_point" class="form-control"></div>
            <div class="col-md-2"><label class="form-label small">Sort</label><input type="number" name="sort_order" class="form-control" value="0"></div>
            <div class="col-md-12"><label class="form-label small">Remark</label><input type="text" name="remark" class="form-control" maxlength="100"></div>
            <div class="col-12"><button class="btn btn-primary" type="submit"><i class="fas fa-save me-1"></i>Save Row</button></div>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
