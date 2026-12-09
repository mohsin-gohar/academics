<?php
/**
 * Principal Dashboard — academic oversight, approvals and school performance.
 * Access: principal, school_admin, admin, super_admin (with school context).
 */
$page_title = 'Principal Dashboard';
require_once __DIR__ . '/../includes/header.php';
requireAuth();
requireAnyRole(['principal', 'school_admin', 'admin', 'super_admin']);

$schoolId = (int)(currentSchoolId() ?? 0);
if ($schoolId <= 0) {
    header('Location: ../dashboard.php');
    exit;
}

$stats = ['students' => 0, 'teachers' => 0, 'attendance_pct' => 0.0, 'pending_leave' => 0, 'pending_expenses' => 0, 'exams' => 0];

try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE school_id = ? AND (status IS NULL OR status = 'Active')");
    $stmt->execute([$schoolId]);
    $stats['students'] = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE school_id = ? AND role = 'teacher' AND is_active = 1");
    $stmt->execute([$schoolId]);
    $stats['teachers'] = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE school_id = ? AND attendance_date = CURDATE() AND status IN ('present','late','excused')");
    $stmt->execute([$schoolId]);
    $presentToday = (int)$stmt->fetchColumn();
    $stats['attendance_pct'] = $stats['students'] > 0 ? round(($presentToday / $stats['students']) * 100, 1) : 0.0;

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM leave_requests WHERE school_id = ? AND status = 'Pending'");
    $stmt->execute([$schoolId]);
    $stats['pending_leave'] = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM expenses WHERE school_id = ? AND status = 'pending'");
    $stmt->execute([$schoolId]);
    $stats['pending_expenses'] = (int)$stmt->fetchColumn();
} catch (Throwable $ex) {
    error_log('principal dashboard: ' . $ex->getMessage());
}

$recentLeave = [];
try {
    $stmt = $pdo->prepare("SELECT lr.*, u.full_name FROM leave_requests lr JOIN users u ON u.id = lr.user_id WHERE lr.school_id = ? AND lr.status = 'Pending' ORDER BY lr.created_at DESC LIMIT 6");
    $stmt->execute([$schoolId]);
    $recentLeave = $stmt->fetchAll();
} catch (Throwable $ex) {
    error_log('principal dashboard leave: ' . $ex->getMessage());
}

$cards = [
    ['Students', $stats['students'], 'fa-user-graduate', 'indigo'],
    ['Teachers', $stats['teachers'], 'fa-chalkboard-teacher', 'emerald'],
    ["Today's Attendance", $stats['attendance_pct'] . '%', 'fa-calendar-check', 'amber'],
    ['Pending Leave', $stats['pending_leave'], 'fa-calendar-xmark', 'rose'],
    ['Pending Expenses', $stats['pending_expenses'], 'fa-money-bill-wave', 'indigo'],
];
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h2 class="page-title mb-1">Principal Dashboard</h2>
        <p class="text-muted mb-0 small">Academic oversight, approvals and school performance.</p>
    </div>
    <a href="../principal/index.php" class="btn btn-primary btn-sm"><i class="fas fa-user-tie me-1"></i>Oversight &amp; Approvals</a>
</div>

<div class="row g-3 mb-4">
    <?php foreach ($cards as [$label, $value, $icon, $color]): ?>
    <div class="col-12 col-md-6 col-xl-3">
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

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0 fw-semibold"><i class="fas fa-hourglass-half me-2 text-warning"></i>Pending Leave Requests</h5>
        <a href="../principal/index.php" class="btn btn-sm btn-outline-primary">Review All</a>
    </div>
    <div class="card-body p-0">
        <?php if (empty($recentLeave)): ?>
        <div class="text-center text-muted py-5">
            <i class="fas fa-circle-check fa-2x mb-2 d-block opacity-50"></i>
            <h6 class="mb-0">No pending leave requests</h6>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Employee</th><th>Type</th><th>Dates</th><th>Reason</th></tr></thead>
                <tbody>
                    <?php foreach ($recentLeave as $lr): ?>
                    <tr>
                        <td class="fw-medium small"><?php echo e($lr['full_name']); ?></td>
                        <td class="small"><?php echo e($lr['leave_type']); ?></td>
                        <td class="small text-muted"><?php echo e(formatDate($lr['start_date']) . ' → ' . formatDate($lr['end_date'])); ?></td>
                        <td class="small text-muted"><?php echo e(mb_substr((string)$lr['reason'], 0, 60)); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
