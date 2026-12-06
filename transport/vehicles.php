<?php
$page_title = 'Vehicles';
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
    $vehicles = [];
    if ($canManage) {
        $stmt = $pdo->prepare("SELECT v.*, d.full_name as driver_full_name FROM vehicles v LEFT JOIN drivers d ON v.driver_id = d.id WHERE v.school_id = ORDER BY v.vehicle_number");
        $stmt->execute([$schoolId]);
        $vehicles = $stmt->fetchAll();
    }
?>
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-car me-2 text-primary"></i> Vehicles</h4>
        <?php if ($canManage): ?>
        <a href="?section=add" class="btn btn-sm btn-outline-primary"><i class="fas fa-plus me-1"></i> Add Vehicle</a>
        <?php endif; ?>
    </div>
    <div class="card-body p-0">
        <?php if (empty($vehicles)): ?>
        <p class="text-muted">No vehicles found.</p>
        <?php else: ?>
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr><th>Vehicle #</th><th>Model</th><th>Capacity</th><th>Driver</th><th>Status</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($vehicles as $v): ?>
                <tr>
                    <td><?php echo e($v['vehicle_number']); ?></td>
                    <td><?php echo e($v['model'] ?: '-'); ?></td>
                    <td><?php echo e($v['capacity'] ?: '0'); ?></td>
                    <td><?php echo e($v['driver_full_name'] ?: 'Unassigned'); ?></td>
                    <td><span class="badge bg-<?php echo $v['status'] === 'Active' ? 'success' : ($v['status'] === 'Maintenance' ? 'warning' : 'danger'); ?>"><?php echo e($v['status']); ?></span></td>
                    <td class="text-end">
                        <?php if ($canManage): ?>
                        <a href="?section=edit&id=<?php echo $v['id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="fas fa-edit"></i></a>
                        <form method="post" action="../delete.php" class="d-inline" onsubmit="return confirm('Delete this vehicle?');">
                            <?php echo csrfField(); ?><input type="hidden" name="id" value="<?php echo (int)$v['id']; ?>"><button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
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
        <h4 class="fw-semibold text-dark"><i class="fas fa-car me-2 text-primary"></i> Add Vehicle</h4>
    </div>
    <div class="card-body p-0">
        <form method="post" action="../create.php?section=vehicle">
            <div class="mb-3">
                <label class="form-label small fw-medium">Vehicle Number</label>
                <input type="text" name="vehicle_number" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Model</label>
                <input type="text" name="model" class="form-control">
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Capacity</label>
                <input type="number" name="capacity" class="form-control" min="1" value="30">
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Color</label>
                <input type="text" name="color" class="form-control">
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Driver</label>
                <select name="driver_id" class="form-select">
                    <option value="">Unassigned</option>
                    <?php
                    if ($canManage) {
                        $driversStmt = $pdo->prepare("SELECT d.*, u.full_name FROM drivers d JOIN users u ON d.user_id = u.id WHERE d.school_id = ORDER BY u.full_name");
                        $driversStmt->execute([$schoolId]);
                        foreach ($driversStmt->fetchAll() as $dr) {
                            echo '<option value="' . $dr['id'] . '">' . e($dr['full_name']) . '</option>';
                        }
                    }
                    ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Insurance Expiry</label>
                <input type="date" name="insurance_expiry" class="form-control">
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Registration Expiry</label>
                <input type="date" name="registration_expiry" class="form-control">
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-plus me-1"></i> Add Vehicle</button>
            <a href="?" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>
<?php
}

if ($section === 'edit') {
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) {
        header('Location: vehicles.php');
        exit;
    }

    $vehicle = null;
    if ($canManage) {
        $stmt = $pdo->prepare("SELECT v.*, d.full_name as driver_full_name FROM vehicles v LEFT JOIN drivers d ON v.driver_id = d.id WHERE v.id = ? AND v.school_id = ?");
        $stmt->execute([$id, $schoolId]);
        $vehicle = $stmt->fetch();
    }

    if (!$vehicle) {
        echo "Vehicle not found.";
        exit;
    }
?>
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-car me-2 text-primary"></i> Edit Vehicle</h4>
    </div>
    <div class="card-body p-0">
        <form method="post" action="../update.php">
            <input type="hidden" name="id" value="<?php echo (int)$vehicle['id']; ?>">
            <input type="hidden" name="section" value="vehicle">
            <div class="mb-3">
                <label class="form-label small fw-medium">Vehicle Number</label>
                <input type="text" name="vehicle_number" class="form-control" value="<?php echo e($vehicle['vehicle_number']); ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Model</label>
                <input type="text" name="model" class="form-control" value="<?php echo e($vehicle['model'] ?: ''); ?>">
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Capacity</label>
                <input type="number" name="capacity" class="form-control" min="1" value="<?php echo e($vehicle['capacity'] ?: '30'); ?>">
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Color</label>
                <input type="text" name="color" class="form-control" value="<?php echo e($vehicle['color'] ?: ''); ?>">
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Driver</label>
                <select name="driver_id" class="form-select">
                    <option value="">Unassigned</option>
                    <?php
                    if ($canManage) {
                        $driversStmt = $pdo->prepare("SELECT d.*, u.full_name FROM drivers d JOIN users u ON d.user_id = u.id WHERE d.school_id = ORDER BY u.full_name");
                        $driversStmt->execute([$schoolId]);
                        foreach ($driversStmt->fetchAll() as $dr) {
                            $selected = ($dr['id'] == $vehicle['driver_id']) ? 'selected' : '';
                            echo '<option value="' . $dr['id'] . '" ' . $selected . '>' . e($dr['full_name']) . '</option>';
                        }
                    }
                    ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Insurance Expiry</label>
                <input type="date" name="insurance_expiry" class="form-control" value="<?php echo e($vehicle['insurance_expiry'] ?: ''); ?>">
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Registration Expiry</label>
                <input type="date" name="registration_expiry" class="form-control" value="<?php echo e($vehicle['registration_expiry'] ?: ''); ?>">
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Update Vehicle</button>
            <a href="vehicles.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>
<?php
}

require_once '../includes/footer.php';