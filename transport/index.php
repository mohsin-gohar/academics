<?php
$page_title = 'Transport Management';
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

$section = $_GET['section'] ?? 'drivers';

if ($section === 'drivers') {
    $drivers = [];
    if ($canManage) {
        $stmt = $pdo->prepare("SELECT d.*, u.full_name as user_full_name FROM drivers d JOIN users u ON d.user_id = u.id WHERE d.school_id = ? ORDER BY u.full_name");
        $stmt->execute([$schoolId]);
        $drivers = $stmt->fetchAll();
    }
?>
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-user-tie me-2 text-primary"></i> Drivers</h4>
        <?php if ($canManage): ?>
        <a href="?section=driver-add" class="btn btn-sm btn-outline-primary"><i class="fas fa-plus me-1"></i> Add Driver</a>
        <?php endif; ?>
    </div>
    <div class="card-body p-0">
        <?php if (empty($drivers)): ?>
        <p class="text-muted">No drivers found.</p>
        <?php else: ?>
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr><th>Name</th><th>Email</th><th>License #</th><th>Status</th><th>Phone</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($drivers as $d): ?>
                <tr>
                    <td><?php echo e($d['user_full_name']); ?></td>
                    <td><?php echo e($d['email']); ?></td>
                    <td><?php echo e($d['license_number'] ?: '-'); ?></td>
                    <td><span class="badge bg-<?php echo $d['status'] === 'Active' ? 'success' : ($d['status'] === 'Suspended' ? 'danger' : 'warning'); ?>"><?php echo e($d['status']); ?></span></td>
                    <td><?php echo e($d['phone'] ?: '-'); ?></td>
                    <td class="text-end">
                        <?php if ($canManage): ?>
                        <a href="?section=driver-edit&id=<?php echo $d['id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="fas fa-edit"></i></a>
                        <form method="post" action="../delete.php" class="d-inline" onsubmit="return confirm('Delete this driver?');">
                            <?php echo csrfField(); ?><input type="hidden" name="id" value="<?php echo (int)$d['id']; ?>"><button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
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

if ($section === 'vehicles') {
    $vehicles = [];
    if ($canManage) {
        $stmt = $pdo->prepare("SELECT v.*, d.full_name as driver_full_name FROM vehicles v LEFT JOIN drivers d ON v.driver_id = d.id WHERE v.school_id = ? ORDER BY v.vehicle_number");
        $stmt->execute([$schoolId]);
        $vehicles = $stmt->fetchAll();
    }
?>
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-car me-2 text-primary"></i> Vehicles</h4>
        <?php if ($canManage): ?>
        <a href="?section=vehicle-add" class="btn btn-sm btn-outline-primary"><i class="fas fa-plus me-1"></i> Add Vehicle</a>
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
                        <a href="?section=vehicle-edit&id=<?php echo $v['id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="fas fa-edit"></i></a>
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

if ($section === 'routes') {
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
        <a href="?section=route-add" class="btn btn-sm btn-outline-primary"><i class="fas fa-plus me-1"></i> Add Route</a>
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
                        <a href="?section=route-edit&id=<?php echo $r['id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="fas fa-edit"></i></a>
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

if ($section === 'assignments') {
    $assignments = [];
    if ($canManage) {
        $stmt = $pdo->prepare("SELECT st.*, s.full_name as student_full_name, r.route_name, v.vehicle_number, d.full_name as driver_full_name FROM student_transport st LEFT JOIN students s ON st.student_id = s.id LEFT JOIN routes r ON st.route_id = r.id LEFT JOIN vehicles v ON st.vehicle_id = v.id LEFT JOIN drivers d ON st.driver_id = d.id WHERE st.school_id = ORDER BY st.assigned_date DESC");
        $stmt->execute([$schoolId]);
        $assignments = $stmt->fetchAll();
    }
?>
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-user-friends me-2 text-primary"></i> Student Transport Assignments</h4>
        <?php if ($canManage): ?>
        <a href="?section=assignment-add" class="btn btn-sm btn-outline-primary"><i class="fas fa-plus me-1"></i> New Assignment</a>
        <?php endif; ?>
    </div>
    <div class="card-body p-0">
        <?php if (empty($assignments)): ?>
        <p class="text-muted">No transport assignments found.</p>
        <?php else: ?>
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr><th>Student</th><th>Route</th><th>Vehicle</th><th>Driver</th><th>Assigned Date</th><th>Status</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($assignments as $a): ?>
                <tr>
                    <td><?php echo e($a['student_full_name'] ?: 'Unknown'); ?></td>
                    <td><?php echo e($a['route_name'] ?: 'General'); ?></td>
                    <td><?php echo e($a['vehicle_number'] ?: 'Unassigned'); ?></td>
                    <td><?php echo e($a['driver_full_name'] ?: 'Unassigned'); ?></td>
                    <td><?php echo e($a['assigned_date'] ?: '-'); ?></td>
                    <td><span class="badge bg-<?php echo $a['status'] === 'Active' ? 'success' : ($a['status'] === 'Completed' ? 'info' : 'secondary'); ?>"><?php echo e($a['status']); ?></span></td>
                    <td class="text-end">
                        <?php if ($canManage): ?>
                        <a href="?section=assignment-edit&id=<?php echo $a['id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="fas fa-edit"></i></a>
                        <form method="post" action="../delete.php" class="d-inline" onsubmit="return confirm('Remove this assignment?');">
                            <?php echo csrfField(); ?><input type="hidden" name="id" value="<?php echo (int)$a['id']; ?>"><button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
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

if ($section === 'fees') {
    $fees = [];
    if ($canManage) {
        $stmt = $pdo->prepare("SELECT tf.*, s.full_name as student_full_name, r.route_name FROM transport_fees tf LEFT JOIN students s ON tf.student_id = s.id LEFT JOIN routes r ON tf.route_id = r.id WHERE tf.school_id = ORDER BY tf.due_date ASC");
        $stmt->execute([$schoolId]);
        $fees = $stmt->fetchAll();
    }
?>
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-receipt me-2 text-primary"></i> Transport Fees</h4>
        <?php if ($canManage): ?>
        <a href="?section=fee-add" class="btn btn-sm btn-outline-primary"><i class="fas fa-plus me-1"></i> Add Fee</a>
        <?php endif; ?>
    </div>
    <div class="card-body p-0">
        <?php if (empty($fees)): ?>
        <p class="text-muted">No transport fees found.</p>
        <?php else: ?>
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr><th>Student</th><th>Route</th><th>Amount</th><th>Frequency</th><th>Due Date</th><th>Status</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($fees as $f): ?>
                <tr>
                    <td><?php echo e($f['student_full_name'] ?: 'Unknown'); ?></td>
                    <td><?php echo e($f['route_name'] ?: 'General'); ?></td>
                    <td><?php echo e(number_format($f['amount'], 2)); ?></td>
                    <td><?php echo e($f['frequency']); ?></td>
                    <td><?php echo e($f['due_date'] ?: 'No due date'); ?></td>
                    <td><span class="badge bg-<?php echo $f['status'] === 'unpaid' ? 'warning' : ($f['status'] === 'paid' ? 'success' : 'danger'); ?>"><?php echo e($f['status']); ?></span></td>
                    <td class="text-end">
                        <?php if ($canManage): ?>
                        <form method="post" action="../delete.php" class="d-inline" onsubmit="return confirm('Mark fee as paid?');">
                            <?php echo csrfField(); ?><input type="hidden" name="id" value="<?php echo (int)$f['id']; ?><input type="hidden" name="action" value="mark_paid"><button type="submit" class="btn btn-sm btn-outline-success"><i class="fas fa-check"></i></button>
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

require_once '../includes/footer.php';