<?php
/**
 * Librarian Dashboard — catalogue, issues, overdue and fines.
 * Access: librarian, school_admin, admin, super_admin (with school context).
 */
$page_title = 'Library Dashboard';
require_once __DIR__ . '/../includes/header.php';
requireAuth();
requireAnyRole(['librarian', 'school_admin', 'admin', 'super_admin']);

$schoolId = (int)(currentSchoolId() ?? 0);
if ($schoolId <= 0) {
    header('Location: ../dashboard.php');
    exit;
}

$kpi = ['books' => 0, 'copies' => 0, 'available' => 0, 'issued' => 0, 'overdue' => 0, 'fines' => 0.0];
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM library_books WHERE school_id = ?");
    $stmt->execute([$schoolId]);
    $kpi['books'] = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM library_copies WHERE school_id = ?");
    $stmt->execute([$schoolId]);
    $kpi['copies'] = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM library_copies WHERE school_id = ? AND status = 'available'");
    $stmt->execute([$schoolId]);
    $kpi['available'] = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM library_issues WHERE school_id = ? AND status = 'active'");
    $stmt->execute([$schoolId]);
    $kpi['issued'] = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM library_issues WHERE school_id = ? AND status = 'active' AND due_date < CURDATE()");
    $stmt->execute([$schoolId]);
    $kpi['overdue'] = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(fine_amount),0) FROM library_issues WHERE school_id = ? AND fine_paid = 0");
    $stmt->execute([$schoolId]);
    $kpi['fines'] = (float)$stmt->fetchColumn();
} catch (Throwable $ex) {
    error_log('librarian dashboard: ' . $ex->getMessage());
}

$cards = [
    ['Book Titles', $kpi['books'], 'fa-book', 'indigo'],
    ['Total Copies', $kpi['copies'], 'fa-layer-group', 'emerald'],
    ['Available', $kpi['available'], 'fa-circle-check', 'emerald'],
    ['Issued', $kpi['issued'], 'fa-book-open-reader', 'amber'],
    ['Overdue', $kpi['overdue'], 'fa-triangle-exclamation', 'rose'],
    ['Outstanding Fines', number_format($kpi['fines'], 2), 'fa-coins', 'rose'],
];
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h2 class="page-title mb-1">Library Dashboard</h2>
        <p class="text-muted mb-0 small">Catalogue, circulation and fines.</p>
    </div>
    <a href="../library/index.php" class="btn btn-primary btn-sm"><i class="fas fa-book me-1"></i>Library Workspace</a>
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
    <div class="col-md-4">
        <a href="../library/index.php?section=books" class="card border-0 shadow-sm text-decoration-none h-100">
            <div class="card-body text-center py-4">
                <i class="fas fa-book fa-2x text-primary mb-2"></i>
                <div class="fw-semibold">Catalogue</div>
                <div class="text-muted small">Books, copies, categories and authors</div>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <a href="../library/index.php?section=issue" class="card border-0 shadow-sm text-decoration-none h-100">
            <div class="card-body text-center py-4">
                <i class="fas fa-book-open-reader fa-2x text-success mb-2"></i>
                <div class="fw-semibold">Issue / Return</div>
                <div class="text-muted small">Circulation desk and renewals</div>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <a href="../library/index.php?section=issues" class="card border-0 shadow-sm text-decoration-none h-100">
            <div class="card-body text-center py-4">
                <i class="fas fa-triangle-exclamation fa-2x text-warning mb-2"></i>
                <div class="fw-semibold">Overdue &amp; Fines</div>
                <div class="text-muted small">Track overdue books and collect fines</div>
            </div>
        </a>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
