<?php
/**
 * Transport Workspace — vehicles, drivers, routes, stops and student allocations.
 * Rules enforced:
 *  - A route allocation may never exceed the vehicle seat capacity (locked check).
 *  - A vehicle/driver pair cannot serve two routes at once.
 *  - Student transport data stays tenant-scoped.
 */
$page_title = 'Transport';
require_once __DIR__ . '/../includes/header.php';
requireAuth();
requireAnyRole(['transport_manager', 'school_admin', 'admin', 'super_admin']);

$schoolId = (int)(currentSchoolId() ?? 0);
if ($schoolId <= 0) { header('Location: ../dashboard.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('danger', 'Invalid security token.');
    } elseif (!can('transport.manage')) {
        setFlashMessage('danger', 'You are not allowed to manage transport.');
    } else {
        $action = trim((string)$_POST['action']);
        try {
            if ($action === 'add_driver') {
                $name = trim((string)($_POST['full_name'] ?? ''));
                $phone = trim((string)($_POST['phone'] ?? ''));
                $license = trim((string)($_POST['license_no'] ?? ''));
                $expiry = trim((string)($_POST['license_expiry'] ?? ''));
                if ($name === '') throw new RuntimeException('Driver name is required.');
                $stmt = $pdo->prepare("INSERT INTO transport_drivers (school_id, full_name, phone, license_no, license_expiry) VALUES (?,?,?,?,?)");
                $stmt->execute([$schoolId, $name, $phone ?: null, $license ?: null, $expiry ?: null]);
                setFlashMessage('success', 'Driver added.');

            } elseif ($action === 'add_vehicle') {
                $reg = trim((string)($_POST['registration_no'] ?? ''));
                $model = trim((string)($_POST['model'] ?? ''));
                $capacity = max(0, (int)($_POST['capacity'] ?? 0));
                $driverId = (int)($_POST['driver_id'] ?? 0);
                $insurance = trim((string)($_POST['insurance_expiry'] ?? ''));
                if ($reg === '' || $capacity <= 0) throw new RuntimeException('Registration number and a positive capacity are required.');
                if ($driverId > 0) {
                    $d = $pdo->prepare("SELECT id FROM transport_drivers WHERE id = ? AND school_id = ?");
                    $d->execute([$driverId, $schoolId]);
                    if (!$d->fetchColumn()) $driverId = 0;
                }
                $stmt = $pdo->prepare("INSERT INTO transport_vehicles (school_id, registration_no, model, capacity, driver_id, insurance_expiry) VALUES (?,?,?,?,?,?)");
                $stmt->execute([$schoolId, $reg, $model ?: null, $capacity, $driverId ?: null, $insurance ?: null]);
                setFlashMessage('success', 'Vehicle added.');

            } elseif ($action === 'add_route') {
                $name = trim((string)($_POST['route_name'] ?? ''));
                $start = trim((string)($_POST['start_point'] ?? ''));
                $end = trim((string)($_POST['end_point'] ?? ''));
                $vehicleId = (int)($_POST['vehicle_id'] ?? 0);
                $driverId = (int)($_POST['route_driver_id'] ?? 0);
                $fee = max(0, (float)($_POST['fee_amount'] ?? 0));
                if ($name === '') throw new RuntimeException('Route name is required.');
                if ($vehicleId > 0) {
                    $v = $pdo->prepare("SELECT id FROM transport_vehicles WHERE id = ? AND school_id = ?");
                    $v->execute([$vehicleId, $schoolId]);
                    if (!$v->fetchColumn()) $vehicleId = 0;
                }
                if ($driverId > 0) {
                    $d = $pdo->prepare("SELECT id FROM transport_drivers WHERE id = ? AND school_id = ?");
                    $d->execute([$driverId, $schoolId]);
                    if (!$d->fetchColumn()) $driverId = 0;
                }
                // Conflict rule: a vehicle or driver can only serve one route.
                if ($vehicleId > 0) {
                    $chk = $pdo->prepare("SELECT id FROM transport_routes WHERE school_id = ? AND vehicle_id = ?");
                    $chk->execute([$schoolId, $vehicleId]);
                    if ($chk->fetchColumn()) throw new RuntimeException('That vehicle is already assigned to another route.');
                }
                if ($driverId > 0) {
                    $chk = $pdo->prepare("SELECT id FROM transport_routes WHERE school_id = ? AND driver_id = ?");
                    $chk->execute([$schoolId, $driverId]);
                    if ($chk->fetchColumn()) throw new RuntimeException('That driver is already assigned to another route.');
                }
                $stmt = $pdo->prepare("INSERT INTO transport_routes (school_id, route_name, start_point, end_point, vehicle_id, driver_id, fee_amount) VALUES (?,?,?,?,?,?,?)");
                $stmt->execute([$schoolId, $name, $start ?: null, $end ?: null, $vehicleId ?: null, $driverId ?: null, $fee]);
                setFlashMessage('success', 'Route added.');

            } elseif ($action === 'add_stop') {
                $routeId = (int)($_POST['route_id'] ?? 0);
                $stopName = trim((string)($_POST['stop_name'] ?? ''));
                $pickup = trim((string)($_POST['pickup_time'] ?? ''));
                $seq = max(1, (int)($_POST['sequence_no'] ?? 1));
                if ($stopName === '') throw new RuntimeException('Stop name is required.');
                $r = $pdo->prepare("SELECT id FROM transport_routes WHERE id = ? AND school_id = ?");
                $r->execute([$routeId, $schoolId]);
                if (!$r->fetchColumn()) throw new RuntimeException('Route not found in this school.');
                $stmt = $pdo->prepare("INSERT INTO transport_stops (school_id, route_id, stop_name, pickup_time, sequence_no) VALUES (?,?,?,?,?)");
                $stmt->execute([$schoolId, $routeId, $stopName, $pickup !== '' ? $pickup : null, $seq]);
                setFlashMessage('success', 'Stop added to route.');

            } elseif ($action === 'allocate') {
                $studentId = (int)($_POST['student_id'] ?? 0);
                $routeId = (int)($_POST['route_id'] ?? 0);
                $stopId = (int)($_POST['stop_id'] ?? 0);
                $session = trim((string)($_POST['academic_session'] ?? date('Y')));

                $pdo->beginTransaction();
                // Lock the route row so two concurrent allocations cannot oversubscribe.
                $r = $pdo->prepare("SELECT r.id, v.capacity FROM transport_routes r LEFT JOIN transport_vehicles v ON v.id = r.vehicle_id WHERE r.id = ? AND r.school_id = ? FOR UPDATE");
                $r->execute([$routeId, $schoolId]);
                $route = $r->fetch();
                if (!$route) throw new RuntimeException('Route not found in this school.');

                $s = $pdo->prepare("SELECT id FROM students WHERE id = ? AND school_id = ?");
                $s->execute([$studentId, $schoolId]);
                if (!$s->fetchColumn()) throw new RuntimeException('Student not found in this school.');

                if ($stopId > 0) {
                    $st = $pdo->prepare("SELECT id FROM transport_stops WHERE id = ? AND route_id = ? AND school_id = ?");
                    $st->execute([$stopId, $routeId, $schoolId]);
                    if (!$st->fetchColumn()) $stopId = 0;
                }

                $capacity = $route['capacity'] !== null ? (int)$route['capacity'] : null;
                if ($capacity !== null) {
                    $cnt = $pdo->prepare("SELECT COUNT(*) FROM transport_allocations WHERE route_id = ? AND status = 'active'");
                    $cnt->execute([$routeId]);
                    if ((int)$cnt->fetchColumn() >= $capacity) {
                        throw new RuntimeException('Vehicle seat capacity reached for this route.');
                    }
                }

                $stmt = $pdo->prepare("INSERT INTO transport_allocations (school_id, student_id, route_id, stop_id, academic_session)
                    VALUES (?,?,?,?,?)
                    ON DUPLICATE KEY UPDATE route_id = VALUES(route_id), stop_id = VALUES(stop_id), status = 'active'");
                $stmt->execute([$schoolId, $studentId, $routeId, $stopId ?: null, $session]);
                $pdo->commit();
                setFlashMessage('success', 'Student allocated to route.');

            } elseif ($action === 'deallocate') {
                $id = (int)($_POST['allocation_id'] ?? 0);
                $stmt = $pdo->prepare("UPDATE transport_allocations SET status = 'inactive' WHERE id = ? AND school_id = ?");
                $stmt->execute([$id, $schoolId]);
                setFlashMessage('success', 'Allocation removed.');
            }
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            setFlashMessage('danger', $ex->errorInfo[1] === 1062 ? 'That record already exists (duplicate registration or license).' : 'Database error while saving.');
            error_log('transport: ' . $ex->getMessage());
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            setFlashMessage('danger', $ex->getMessage());
        }
    }
    header('Location: index.php');
    exit;
}

$vehicles = $drivers = $routes = $stops = $allocations = $students = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM transport_vehicles WHERE school_id = ? ORDER BY registration_no");
    $stmt->execute([$schoolId]); $vehicles = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT * FROM transport_drivers WHERE school_id = ? ORDER BY full_name");
    $stmt->execute([$schoolId]); $drivers = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT r.*, v.registration_no, v.capacity, d.full_name AS driver_name,
        (SELECT COUNT(*) FROM transport_allocations a WHERE a.route_id = r.id AND a.status = 'active') AS allocated
        FROM transport_routes r
        LEFT JOIN transport_vehicles v ON v.id = r.vehicle_id
        LEFT JOIN transport_drivers d ON d.id = r.driver_id
        WHERE r.school_id = ? ORDER BY r.route_name");
    $stmt->execute([$schoolId]); $routes = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT s.*, r.route_name FROM transport_stops s JOIN transport_routes r ON r.id = s.route_id WHERE s.school_id = ? ORDER BY r.route_name, s.sequence_no");
    $stmt->execute([$schoolId]); $stops = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT a.*, st.full_name, st.student_number, r.route_name, sp.stop_name
        FROM transport_allocations a
        JOIN students st ON st.id = a.student_id
        JOIN transport_routes r ON r.id = a.route_id
        LEFT JOIN transport_stops sp ON sp.id = a.stop_id
        WHERE a.school_id = ? AND a.status = 'active' ORDER BY r.route_name, st.full_name");
    $stmt->execute([$schoolId]); $allocations = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT id, full_name, student_number FROM students WHERE school_id = ? AND (status IS NULL OR status = 'Active') ORDER BY full_name");
    $stmt->execute([$schoolId]); $students = $stmt->fetchAll();
} catch (Throwable $ex) {
    error_log('transport load: ' . $ex->getMessage());
}

$flash = consumeFlashMessage();
$manage = can('transport.manage');
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h2 class="page-title mb-1"><i class="fas fa-bus me-2 text-primary"></i>Transport</h2>
        <p class="text-muted mb-0 small">Fleet, drivers, routes, stops and student allocations.</p>
    </div>
    <a href="../dashboard/transport-manager.php" class="btn btn-outline-primary btn-sm"><i class="fas fa-chart-pie me-1"></i>Transport Dashboard</a>
</div>

<?php if ($flash): ?>
<div class="alert alert-<?php echo e($flash['type']); ?> alert-dismissible fade show"><?php echo e($flash['text']); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Vehicles</div><div class="fw-bold fs-4"><?php echo count($vehicles); ?></div></div></div></div>
    <div class="col-6 col-md-3"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Drivers</div><div class="fw-bold fs-4"><?php echo count($drivers); ?></div></div></div></div>
    <div class="col-6 col-md-3"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Routes</div><div class="fw-bold fs-4"><?php echo count($routes); ?></div></div></div></div>
    <div class="col-6 col-md-3"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Allocated Students</div><div class="fw-bold fs-4 text-success"><?php echo count($allocations); ?></div></div></div></div>
</div>

<?php if ($manage): ?>
<div class="row g-3 mb-4">
    <div class="col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white"><h6 class="mb-0 fw-semibold"><i class="fas fa-id-card me-2 text-primary"></i>Add Driver</h6></div>
            <div class="card-body">
                <form method="post" class="row g-2">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="action" value="add_driver">
                    <div class="col-12"><input type="text" name="full_name" class="form-control form-control-sm" placeholder="Full name" required maxlength="120"></div>
                    <div class="col-12"><input type="text" name="phone" class="form-control form-control-sm" placeholder="Phone" maxlength="30"></div>
                    <div class="col-12"><input type="text" name="license_no" class="form-control form-control-sm" placeholder="License no" maxlength="50"></div>
                    <div class="col-12"><input type="date" name="license_expiry" class="form-control form-control-sm" title="License expiry"></div>
                    <div class="col-12"><button class="btn btn-sm btn-primary w-100"><i class="fas fa-plus me-1"></i>Add Driver</button></div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white"><h6 class="mb-0 fw-semibold"><i class="fas fa-bus me-2 text-success"></i>Add Vehicle</h6></div>
            <div class="card-body">
                <form method="post" class="row g-2">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="action" value="add_vehicle">
                    <div class="col-12"><input type="text" name="registration_no" class="form-control form-control-sm" placeholder="Registration no" required maxlength="30"></div>
                    <div class="col-12"><input type="text" name="model" class="form-control form-control-sm" placeholder="Model" maxlength="100"></div>
                    <div class="col-6"><input type="number" name="capacity" class="form-control form-control-sm" placeholder="Seats" min="1" required></div>
                    <div class="col-6">
                        <select name="driver_id" class="form-select form-select-sm"><option value="">Driver</option>
                            <?php foreach ($drivers as $d): ?><option value="<?php echo (int)$d['id']; ?>"><?php echo e($d['full_name']); ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12"><input type="date" name="insurance_expiry" class="form-control form-control-sm" title="Insurance expiry"></div>
                    <div class="col-12"><button class="btn btn-sm btn-success w-100"><i class="fas fa-plus me-1"></i>Add Vehicle</button></div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white"><h6 class="mb-0 fw-semibold"><i class="fas fa-route me-2 text-warning"></i>Add Route</h6></div>
            <div class="card-body">
                <form method="post" class="row g-2">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="action" value="add_route">
                    <div class="col-12"><input type="text" name="route_name" class="form-control form-control-sm" placeholder="Route name" required maxlength="100"></div>
                    <div class="col-6"><input type="text" name="start_point" class="form-control form-control-sm" placeholder="Start"></div>
                    <div class="col-6"><input type="text" name="end_point" class="form-control form-control-sm" placeholder="End"></div>
                    <div class="col-12">
                        <select name="vehicle_id" class="form-select form-select-sm"><option value="">Vehicle</option>
                            <?php foreach ($vehicles as $v): ?><option value="<?php echo (int)$v['id']; ?>"><?php echo e($v['registration_no'] . ' (' . (int)$v['capacity'] . ' seats)'); ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <select name="route_driver_id" class="form-select form-select-sm"><option value="">Driver</option>
                            <?php foreach ($drivers as $d): ?><option value="<?php echo (int)$d['id']; ?>"><?php echo e($d['full_name']); ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12"><input type="number" step="0.01" min="0" name="fee_amount" class="form-control form-control-sm" placeholder="Monthly fee"></div>
                    <div class="col-12"><button class="btn btn-sm btn-warning w-100"><i class="fas fa-plus me-1"></i>Add Route</button></div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white"><h6 class="mb-0 fw-semibold"><i class="fas fa-user-graduate me-2 text-info"></i>Allocate Student</h6></div>
            <div class="card-body">
                <?php if (empty($routes) || empty($students)): ?>
                <p class="text-muted small mb-0">Add a route and students first.</p>
                <?php else: ?>
                <form method="post" class="row g-2">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="action" value="allocate">
                    <div class="col-12">
                        <select name="student_id" class="form-select form-select-sm" required>
                            <option value="">Student…</option>
                            <?php foreach ($students as $s): ?><option value="<?php echo (int)$s['id']; ?>"><?php echo e($s['full_name'] . ' (' . $s['student_number'] . ')'); ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <select name="route_id" class="form-select form-select-sm" required>
                            <option value="">Route…</option>
                            <?php foreach ($routes as $r): ?><option value="<?php echo (int)$r['id']; ?>"><?php echo e($r['route_name'] . ($r['capacity'] !== null ? ' [' . (int)$r['allocated'] . '/' . (int)$r['capacity'] . ']' : '')); ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <select name="stop_id" class="form-select form-select-sm"><option value="">Stop (optional)</option>
                            <?php foreach ($stops as $sp): ?><option value="<?php echo (int)$sp['id']; ?>"><?php echo e($sp['route_name'] . ' — ' . $sp['stop_name']); ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12"><input type="text" name="academic_session" class="form-control form-control-sm" value="<?php echo date('Y'); ?>" placeholder="Session" maxlength="20"></div>
                    <div class="col-12"><button class="btn btn-sm btn-info w-100 text-white"><i class="fas fa-user-plus me-1"></i>Allocate</button></div>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white"><h5 class="mb-0 fw-semibold"><i class="fas fa-route me-2 text-warning"></i>Routes &amp; Capacity</h5></div>
    <div class="card-body p-0">
        <?php if (empty($routes)): ?>
        <p class="text-muted text-center py-4 mb-0">No routes defined.</p>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Route</th><th>Start → End</th><th>Vehicle</th><th>Driver</th><th class="text-end">Fee</th><th class="text-end">Seats Used</th></tr></thead>
                <tbody>
                    <?php foreach ($routes as $r):
                        $cap = $r['capacity'] !== null ? (int)$r['capacity'] : null;
                        $used = (int)$r['allocated'];
                        $pct = $cap && $cap > 0 ? min(100, round($used / $cap * 100)) : 0;
                    ?>
                    <tr>
                        <td class="small fw-medium"><?php echo e($r['route_name']); ?></td>
                        <td class="small text-muted"><?php echo e(($r['start_point'] ?: '—') . ' → ' . ($r['end_point'] ?: '—')); ?></td>
                        <td class="small"><?php echo e($r['registration_no'] ?: 'Unassigned'); ?></td>
                        <td class="small"><?php echo e($r['driver_name'] ?: 'Unassigned'); ?></td>
                        <td class="text-end small"><?php echo number_format((float)$r['fee_amount'], 2); ?></td>
                        <td class="text-end" style="min-width:140px;">
                            <div class="progress" style="height:8px;"><div class="progress-bar bg-<?php echo $pct >= 100 ? 'danger' : ($pct >= 80 ? 'warning' : 'success'); ?>" style="width:<?php echo $pct; ?>%"></div></div>
                            <span class="small text-muted"><?php echo $used; ?><?php echo $cap !== null ? ' / ' . $cap : ''; ?></span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white"><h5 class="mb-0 fw-semibold"><i class="fas fa-user-graduate me-2 text-info"></i>Active Student Allocations (<?php echo count($allocations); ?>)</h5></div>
    <div class="card-body p-0">
        <?php if (empty($allocations)): ?>
        <p class="text-muted text-center py-4 mb-0">No students allocated to transport.</p>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Student</th><th>Route</th><th>Stop</th><th>Session</th><?php if ($manage): ?><th class="text-end">Action</th><?php endif; ?></tr></thead>
                <tbody>
                    <?php foreach ($allocations as $a): ?>
                    <tr>
                        <td class="small"><span class="fw-medium"><?php echo e($a['full_name']); ?></span> <span class="text-muted">(<?php echo e($a['student_number']); ?>)</span></td>
                        <td class="small"><?php echo e($a['route_name']); ?></td>
                        <td class="small text-muted"><?php echo e($a['stop_name'] ?: '—'); ?></td>
                        <td class="small text-muted"><?php echo e($a['academic_session']); ?></td>
                        <?php if ($manage): ?>
                        <td class="text-end">
                            <form method="post" class="d-inline" onsubmit="return confirm('Remove this allocation?');">
                                <?php echo csrfField(); ?>
                                <input type="hidden" name="action" value="deallocate">
                                <input type="hidden" name="allocation_id" value="<?php echo (int)$a['id']; ?>">
                                <button class="btn btn-sm btn-outline-danger" title="Remove"><i class="fas fa-user-minus"></i></button>
                            </form>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
