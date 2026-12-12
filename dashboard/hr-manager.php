<?php
/**
 * HR Manager Dashboard — employees, leave and payroll overview.
 * Access: hr_manager, school_admin, admin, super_admin (with school context).
 */
$page_title = 'HR Dashboard';
require_once __DIR__ . '/../includes/header.php';
requireAuth();
requireAnyRole(['hr_manager', 'school_admin', 'admin', 'super_admin']);

$schoolId = (int)(currentSchoolId() ?? 0);
if ($schoolId <= 0) {
    header('Location: ../dashboard.php');
    exit;
}

$kpi = ['employees' => 0, 'departments' => 0, 'pending_leave' => 0, 'on_leave' => 0, 'payroll_open' => 0, 'salary_users' => 0];
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM employee_profiles WHERE school_id = ? AND status IN ('active','on_leave')");
    $stmt->execute([$schoolId]);
    $kpi['employees'] = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM departments WHERE school_id = ?");
    $stmt->execute([$schoolId]);
    $kpi['departments'] = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM leave_requests WHERE school_id = ? AND status = 'Pending'");
    $stmt->execute([$schoolId]);
    $kpi['pending_leave'] = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM leave_requests WHERE school_id = ? AND status = 'Approved' AND CURDATE() BETWEEN start_date AND end_date");
    $stmt->execute([$schoolId]);
    $kpi['on_leave'] = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM payroll_periods WHERE school_id = ? AND status = 'open'");
    $stmt->execute([$schoolId]);
    $kpi['payroll_open'] = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM salary_structures WHERE school_id = ? AND is_active = 1");
    $stmt->execute([$schoolId]);
    $kpi['salary_users'] = (int)$stmt->fetchColumn();
} catch (Throwable $ex) {
    error_log('hr dashboard: ' . $ex->getMessage());
}

$cards = [
    ['Employees', $kpi['employees'], 'fa-users', 'indigo'],
    ['Departments', $kpi['departments'], 'fa-sitemap', 'emerald'],
    ['Pending Leave', $kpi['pending_leave'], 'fa-calendar-xmark', 'amber'],
    ['Currently on Leave', $kpi['on_leave'], 'fa-umbrella-beach', 'rose'],
    ['Open Payroll Periods', $kpi['payroll_open'], 'fa-money-check-dollar', 'indigo'],
    ['Salary Structures', $kpi['salary_users'], 'fa-file-invoice-dollar', 'emerald'],
];
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h2 class="page-title mb-1">HR Dashboard</h2>
        <p class="text-muted mb-0 small">Employees, leave and payroll at a glance.</p>
    </div>
    <a href="../hr/index.php" class="btn btn-primary btn-sm"><i class="fas fa-users-gear me-1"></i>HR Workspace</a>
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
                    <div class="fw-bold fs-5"><?php echo (int)$value; ?></div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="row g-3">
    <div class="col-md-4">
        <a href="../hr/index.php" class="card border-0 shadow-sm text-decoration-none h-100">
            <div class="card-body text-center py-4">
                <i class="fas fa-users fa-2x text-primary mb-2"></i>
                <div class="fw-semibold">Employee Directory</div>
                <div class="text-muted small">Onboard, edit and manage employees</div>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <a href="../hr/leave.php" class="card border-0 shadow-sm text-decoration-none h-100">
            <div class="card-body text-center py-4">
                <i class="fas fa-calendar-check fa-2x text-success mb-2"></i>
                <div class="fw-semibold">Leave Approvals</div>
                <div class="text-muted small">Review and decide leave requests</div>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <a href="../hr/payroll.php" class="card border-0 shadow-sm text-decoration-none h-100">
            <div class="card-body text-center py-4">
                <i class="fas fa-money-check-dollar fa-2x text-warning mb-2"></i>
                <div class="fw-semibold">Payroll</div>
                <div class="text-muted small">Salary structures, periods and payslips</div>
            </div>
        </a>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
