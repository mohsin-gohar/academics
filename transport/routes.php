<?php
$page_title = 'Routes';
require_once '../includes/header.php';
requireAuth();

$schoolId = currentSchoolId();
if (!$schoolId) {
    header('Location: ../dashboard.php');
    exit;
}

$isAdmin = isAdmin();
$isSchoolAdmin = isSchoolAdmin();
$canManage = $isAdmin || $isSchoolAdmin;

$section = $_GET['section'] ?? 'list';

if ($section === 'list') {
    $routes = [];
    if ($canManage) {
        $stmt = $pdo->prepare("SELECT r.*, s.name as school_name FROM routes r LEFT JOIN schools s ON r.school_id = s.id ORDER BY r.route_name");
        $stmt->execute([$schoolId]);
        $routes = $stmt->fetchAll();
    }
?>
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-map me-2 text-primary"></i> Routes</h4>
        <?php if ($canManage): ?>
        <a href="?section=add" class="btn btn-sm btn-outline-primary"><i class="fas fa-plus me-1"></i> Add Route</a>
        <?php endif; ?>
    </div>
    <div class="card-body p-0">
        <?php if (empty($routes)): ?>
        <p class="text-muted">No routes found.</p>
        <?php else: ?>
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr><th>Route Name</th><th>Start/End</th><th>Distance (km)</th><th>Est. Time (min)</th><th>Status</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($routes as $r): ?>
                <tr>
                    <td><?php echo e($r['route_name']); ?></td>
                    <td><?php echo e($r['start_location'] ?: '-' . ' / ' . $r['end_location'] ?: '-'); ?></td>
                    <td><?php echo e(number_format($r['distance_km'] ?: 0, 2)); ?></td>
                    <td><?php echo e($r['estimated_time_minutes'] ?: '0'); ?></td>
                    <td><span class="badge bg-<?php echo $r['status'] === 'Active' ? 'success' : 'secondary'; ?>"><?php echo e($r['status']); ?></span></td>
                    <td class="text-end">
                        <?php if ($canManage): ?>
                        <a href="?section=edit&id=<?php echo $r['id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="fas fa-edit"></i></a>
                        <form method="post" action="../delete.php" class="d-inline" onsubmit="return confirm('Delete this route?');">
                            <?php echo csrfField(); ?><input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>"><button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>
<?php
}

if ($section === 'add') {
?>
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-map me-2 text-primary"></i> Add Route</h4>
    </div>
    <div class="card-body p-0">
        <form method="post" action="../create.php?section=route">
            <div class="mb-3">
                <label class="form-label small fw-medium">Route Name</label>
                <input type="text" name="route_name" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Start Location</label>
                <input type="text" name="start_location" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">End Location</label>
                <input type="text" name="end_location" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Distance (km)</label>
                <input type="number" name="distance_km" class="form-control" min="0" step="0.01" value="0">
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Est. Time (min)</label>
                <input type="number" name="estimated_time_minutes" class="form-control" min="0" value="0">
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-plus me-1"></i> Add Route</button>
            <a href="routes.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>
<?php
}

if ($section === 'edit') {
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) {
        header('Location: routes.php');
        exit;
    }

    $route = null;
    if ($canManage) {
        $stmt = $pdo->prepare("SELECT r.* FROM routes r WHERE r.id = ? AND r.school_id = ?");
        $stmt->execute([$id, $schoolId]);
        $route = $stmt->fetch();
    }

    if (!$route) {
        echo "Route not found.";
        exit;
    }
?>
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-map me-2 text-primary"></i> Edit Route</h4>
    </div>
    <div class="card-body p-0">
        <form method="post" action="../update.php">
            <input type="hidden" name="id" value="<?php echo (int)$route['id']; ?>">
            <input type="hidden" name="section" value="route">
            <div class="mb-3">
                <label class="form-label small fw-medium">Route Name</label>
                <input type="text" name="route_name" class="form-control" value="<?php echo e($route['route_name']); ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Start Location</label>
                <input type="text" name="start_location" class="form-control" value="<?php echo e($route['start_location']); ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">End Location</label>
                <input type="text" name="end_location" class="form-control" value="<?php echo e($route['end_location']); ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Distance (km)</label>
                <input type="number" name="distance_km" class="form-control" min="0" step="0.01" value="<?php echo e($route['distance_km'] ?: '0'); ?>">
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Est. Time (min)</label>
                <input type="number" name="estimated_time_minutes" class="form-control" min="0" value="<?php echo e($route['estimated_time_minutes'] ?: '0'); ?>">
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Update Route</button>
            <a href="routes.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>
<?php
}

require_once '../includes/footer.php';