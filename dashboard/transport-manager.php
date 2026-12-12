<?php
/**
 * Transport Manager Dashboard — fleet, routes and student allocations.
 * Access: transport_manager, school_admin, admin, super_admin (with school context).
 */
$page_title = 'Transport Dashboard';
require_once __DIR__ . '/../includes/header.php';
requireAuth();
requireAnyRole(['transport_manager', 'school_admin', 'admin', 'super_admin']);

$schoolId = (int)(currentSchoolId() ?? 0);
if ($schoolId <= 0) {
    header('Location: ../dashboard.php');
    exit;
}

$kpi = ['vehicles' => 0, 'drivers' => 0, 'routes' => 0, 'allocated' => 0, 'capacity' => 0, 'expiring' => 0];
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM transport_vehicles WHERE school_id = ?");
    $stmt->execute([$schoolId]);
    $kpi['vehicles'] = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM transport_drivers WHERE school_id = ? AND status = 'active'");
    $stmt->execute([$schoolId]);
    $kpi['drivers'] = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM transport_routes WHERE school_id = ?");
    $stmt->execute([$schoolId]);
    $kpi['routes'] = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM transport_allocations WHERE school_id = ? AND status = 'active'");
    $stmt->execute([$schoolId]);
    $kpi['allocated'] = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(capacity),0) FROM transport_vehicles WHERE school_id = ?");
    $stmt->execute([$schoolId]);
    $kpi['capacity'] = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM transport_vehicles WHERE school_id = ? AND insurance_expiry IS NOT NULL AND insurance_expiry <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)");
    $stmt->execute([$schoolId]);
    $kpi['expiring'] = (int)$stmt->fetchColumn();
} catch (Throwable $ex) {
    error_log('transport dashboard: ' . $ex->getMessage());
}

$seatUse = $kpi['capacity'] > 0 ? round(($kpi['allocated'] / $kpi['capacity']) * 100, 1) : 0.0;

$cards = [
    ['Vehicles', $kpi['vehicles'], 'fa-bus', 'indigo'],
    ['Drivers', $kpi['drivers'], 'fa-id-card', 'emerald'],
    ['Routes', $kpi['routes'], 'fa-route', 'amber'],
    ['Allocated Students', $kpi['allocated'], 'fa-user-graduate', 'indigo'],
    ['Seat Capacity Used', $seatUse . '%', 'fa-chair', 'emerald'],
    ['Insurance Expiring (30d)', $kpi['expiring'], 'fa-triangle-exclamation', 'rose'],
];
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h2 class="page-title mb-1">Transport Dashboard</h2>
        <p class="text-muted mb-0 small">Fleet, routes and student allocations.</p>
    </div>
    <a href="../transport/index.php" class="btn btn-primary btn-sm"><i class="fas fa-bus me-1"></i>Transport Workspace</a>
</div>

<div class="row g-3 mb-4">
    <?php foreach ($cards as [$label, $value, $icon, $color]): ?>
    <div class="col-12 col-md-6 col-xl-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="rounded-circle bg-<?php echo $color; ?> bg-opacity-10 text-<?php echo $color; ?> d-flex align-items-center justify-content-center" style="width:46px;height:46px;">
                    <i class="fas <?php echo $icon; ?>"></i>
                </div>
                <div>
                    <div class="text-muted small"><?php echo e($label); ?></div>
                    <div class="fw-bold fs-5"><?php echo e((string)$value); ?></div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="row g-3">
    <div class="col-md-3">
        <a href="../transport/index.php?section=vehicles" class="card border-0 shadow-sm text-decoration-none h-100">
            <div class="card-body text-center py-4"><i class="fas fa-bus fa-2x text-primary mb-2"></i><div class="fw-semibold">Vehicles</div></div>
        </a>
    </div>
    <div class="col-md-3">
        <a href="../transport/index.php?section=drivers" class="card border-0 shadow-sm text-decoration-none h-100">
            <div class="card-body text-center py-4"><i class="fas fa-id-card fa-2x text-success mb-2"></i><div class="fw-semibold">Drivers</div></div>
        </a>
    </div>
    <div class="col-md-3">
        <a href="../transport/index.php?section=routes" class="card border-0 shadow-sm text-decoration-none h-100">
            <div class="card-body text-center py-4"><i class="fas fa-route fa-2x text-warning mb-2"></i><div class="fw-semibold">Routes &amp; Stops</div></div>
        </a>
    </div>
    <div class="col-md-3">
        <a href="../transport/index.php?section=allocations" class="card border-0 shadow-sm text-decoration-none h-100">
            <div class="card-body text-center py-4"><i class="fas fa-user-graduate fa-2x text-info mb-2"></i><div class="fw-semibold">Allocations</div></div>
        </a>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
