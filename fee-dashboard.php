<?php
$page_title = 'Fee Dashboard';
require_once '../includes/header.php';
requireAuth();

// School context
$schoolId = currentSchoolId();
if (!$schoolId) {
    header('Location: ../dashboard.php');
    exit;
}

// Get summary statistics
$totalStudentsStmt = $pdo->prepare("SELECT COUNT(*) as count FROM students WHERE school_id = ?");
$totalStudentsStmt->execute([$schoolId]);
$totalStudents = (int)$totalStudentsStmt->fetch()['count'];

$totalFeesStmt = $pdo->prepare("SELECT SUM(amount_paid) as total_paid FROM fee_installments WHERE school_id = ?");
$totalFeesStmt->execute([$schoolId]);
$totalFeesRow = $totalFeesStmt->fetch();
$totalCollected = (float)$totalFeesRow['total_paid'] ?? 0;

$totalOutstandingStmt = $pdo->prepare("SELECT SUM(original_amount - amount_paid) as total_outstanding FROM fee_installments WHERE school_id = ?");
$totalOutstandingStmt->execute([$schoolId]);
$totalOutstandingRow = $totalOutstandingStmt->fetch();
$totalOutstanding = (float)$totalOutstandingRow['total_outstanding'] ?? 0;

$todayCollectionsStmt = $pdo->prepare("SELECT SUM(amount) as today_total FROM payments WHERE school_id = ? AND payment_date >= CURDATE()");
$todayCollectionsStmt->execute([$schoolId]);
$todayRow = $todayCollectionsStmt->fetch();
$todayCollections = (float)$todayRow['today_total'] ?? 0;

$monthlyCollectionsStmt = $pdo->prepare("SELECT SUM(amount) as monthly_total FROM payments WHERE school_id = AND payment_date >= DATE_SUB(CURDATE(), INTERVAL 1 MONTH) AND payment_date < CURDATE()");
$monthlyCollectionsStmt->execute([$schoolId]);
$monthlyRow = $monthlyCollectionsStmt->fetch();
$monthlyCollections = (float)$monthlyRow['monthly_total'] ?? 0;

$overdueStmt = $pdo->prepare("SELECT COUNT(*) as overdue_count FROM fee_installments WHERE school_id = ? AND status = 'Overdue'");
$overdueStmt->execute([$schoolId]);
$overdueCount = (int)$overdueStmt->fetch()['overdue_count'];

$concessionsStmt = $pdo->prepare("SELECT SUM(concession_amount) as total_concessions FROM fee_concessions WHERE school_id = AND is_active = 1");
$concessionsStmt->execute([$schoolId]);
$concessionsRow = $concessionsStmt->fetch();
$totalConcessions = (float)$concessionsRow['total_concessions'] ?? 0;
?>
<div class="d-flex gap-3 mb-3 flex-wrap">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a></li>
            <li class="breadcrumb-item active" aria-current="page">Fee Dashboard</li>
        </ol>
    </nav>
</div>

<!-- Key Statistics Cards -->
<div class="row g-4 mb-4">
    <div class="col-md-3 col-xl-2">
        <div class="card text-white bg-primary o-hidden h-100">
            <div class="card-body">
                <div class="card-icon">
                    <i class="fas fa-users fa-3x"></i>
                </div>
                <div class="mt-3">
                    <h4 class="card-title">Total Students</h4>
                    <h1 class="mb-0"><?php echo number_format($totalStudents); ?></h1>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-xl-2">
        <div class="card text-success bg-white o-hidden h-100">
            <div class="card-body">
                <div class="card-icon">
                    <i class="fas fa-receipt fa-3x text-success"></i>
                </div>
                <div class="mt-3">
                    <h4 class="card-title">Total Collected</h4>
                    <h1 class="mb-0">₹<?php echo number_format($totalCollected, 2); ?></h1>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-xl-2">
        <div class="card text-warning bg-white o-hidden h-100">
            <div class="card-body">
                <div class="card-icon">
                    <i class="fas fa-exclamation-triangle fa-3x text-warning"></i>
                </div>
                <div class="mt-3">
                    <h4 class="card-title">Outstanding</h4>
                    <h1 class="mb-0">₹<?php echo number_format($totalOutstanding, 2); ?></h1>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-xl-2">
        <div class="card text-info bg-white o-hidden h-100">
            <div class="card-body">
                <div class="card-icon">
                    <i class="fas fa-money-bill-wave fa-3x text-info"></i>
                </div>
                <div class="mt-3">
                    <h4 class="card-title">Today's Collection</h4>
                    <h1 class="mb-0">₹<?php echo number_format($todayCollections, 2); ?></h1>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-md-6 col-xl-4">
        <div class="card text-white bg-success o-hidden h-100">
            <div class="card-body">
                <div class="card-icon">
                    <i class="fas fa-percent fa-3x"></i>
                </div>
                <div class="mt-3">
                    <h4 class="card-title">Concessions Given</h4>
                    <h1 class="mb-0">₹<?php echo number_format($totalConcessions, 2); ?></h1>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-4">
        <div class="card bg-white o-hidden h-100">
            <div class="card-body">
                <div class="card-icon">
                    <i class="fas fa-clock fa-3x"></i>
                </div>
                <div class="mt-3">
                    <h4 class="card-title">Monthly Collection</h4>
                    <h1 class="mb-0">₹<?php echo number_format($monthlyCollections, 2); ?></h1>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl-4">
        <div class="card bg-white o-hidden h-100">
            <div class="card-body">
                <div class="card-icon">
                    <i class="fas fa-chart-bar fa-3x"></i>
                </div>
                <div class="mt-3">
                    <h4 class="card-title">Overdue Installments</h4>
                    <h1 class="mb-0"><?php echo $overdueCount; ?></h1>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Quick Links -->
<div class="card mt-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-folder me-2 text-primary"></i> Quick Links</h4>
    </div>
    <div class="card-body p-0">
        <div class="row g-2">
            <div class="col-6">
                <a href="student-fees.php" class="d-block py-2 px-3 text-decoration-none text-dark small">
                    <i class="fas fa-user me-1"></i> Student Fees
                </a>
            </div>
            <div class="col-6">
                <a href="fee-structures.php" class="d-block py-2 px-3 text-decoration-none text-dark small">
                    <i class="fas fa-table me-1"></i> Fee Structures
                </a>
            </div>
            <div class="col-6">
                <a href="fee-concessions.php" class="d-block py-2 px-3 text-decoration-none text-dark small">
                    <i class="fas fa-user-percentage me-1"></i> Concessions
                </a>
            </div>
            <div class="col-6">
                <a href="record-payment.php" class="d-block py-2 px-3 text-decoration-none text-dark small">
                    <i class="fas fa-plus me-1"></i> Record Payment
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>