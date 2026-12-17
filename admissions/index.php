<?php
$page_title = 'Admissions';
require_once '../includes/header.php';
require_once '../includes/admissions.php';
requireSchoolManagement();

$schoolId = (int)(currentSchoolId() ?? 0);
if ($schoolId <= 0) {
    setFlashMessage('error', 'A school context is required to manage admissions.');
    header('Location: ../dashboard.php');
    exit;
}

$filters = [
    'status' => trim((string)($_GET['status'] ?? '')),
    'year_id' => (int)($_GET['year_id'] ?? 0),
    'class_id' => (int)($_GET['class_id'] ?? 0),
    'search' => trim((string)($_GET['search'] ?? '')),
    'date_from' => trim((string)($_GET['date_from'] ?? '')),
    'date_to' => trim((string)($_GET['date_to'] ?? '')),
];
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;
$total = admission_count($pdo, $schoolId, $filters);
$pagination = getPagination($total, $perPage, $page);
$applications = admission_list($pdo, $schoolId, $filters, $perPage, $pagination['offset']);
$years = admission_years($pdo, $schoolId);
$classes = admission_classes($pdo, $schoolId);
$stats = admission_statistics($pdo, $schoolId, $filters['year_id'] ?: null);
$schoolStmt = $pdo->prepare("SELECT school_code FROM schools WHERE id = ? LIMIT 1");
$schoolStmt->execute([$schoolId]);
$schoolCode = (string)$schoolStmt->fetchColumn();

$queryBase = $filters;
$queryBase['page'] = null;
$queryBase = array_filter($queryBase, static fn($value) => $value !== '' && $value !== 0 && $value !== null);
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="mb-0"><i class="fas fa-user-plus me-2 text-primary"></i>Admissions</h4>
        <p class="text-muted mb-0">Applications, review workflow and student conversion.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="export.php?<?php echo e(http_build_query($queryBase)); ?>" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-file-csv me-1"></i> Export CSV
        </a>
        <a href="apply_public.php?school=<?php echo e((string)($schoolCode ?? '')); ?>" class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener">
            <i class="fas fa-globe me-1"></i> Public application form
        </a>
        <a href="create.php" class="btn btn-primary btn-sm"><i class="fas fa-plus me-1"></i> New Application</a>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        <div class="card h-100"><div class="card-body">
            <div class="text-muted small text-uppercase">Total applications</div>
            <div class="fs-3 fw-bold"><?php echo (int)$stats['total']; ?></div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card h-100"><div class="card-body">
            <div class="text-muted small text-uppercase">Awaiting review</div>
            <div class="fs-3 fw-bold text-warning"><?php echo (int)$stats['pending']; ?></div>
            <div class="small text-muted">Submitted, under review, waitlisted</div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card h-100"><div class="card-body">
            <div class="text-muted small text-uppercase">Accepted this month</div>
            <div class="fs-3 fw-bold text-success"><?php echo (int)$stats['accepted_this_month']; ?></div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card h-100"><div class="card-body">
            <div class="text-muted small text-uppercase">Placement capacity</div>
            <?php if ($filters['year_id']): ?>
                <div class="fs-3 fw-bold"><?php echo (int)$stats['capacity']['available']; ?> <span class="fs-6 fw-normal text-muted">available</span></div>
                <div class="small text-muted"><?php echo (int)$stats['capacity']['enrolled']; ?> / <?php echo (int)$stats['capacity']['capacity']; ?> seats used</div>
            <?php else: ?>
                <div class="fs-6 text-muted mt-2">Select an academic year to view class capacity.</div>
            <?php endif; ?>
        </div></div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="get" class="row g-3 align-items-end">
            <div class="col-lg-3">
                <label class="form-label">Search</label>
                <input type="search" name="search" class="form-control" placeholder="Reference, name, email, guardian" value="<?php echo e($filters['search']); ?>">
            </div>
            <div class="col-lg-2 col-md-4">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">All statuses</option>
                    <?php foreach (admission_statuses() as $status): ?>
                    <option value="<?php echo e($status); ?>" <?php echo $filters['status'] === $status ? 'selected' : ''; ?>><?php echo e(admission_status_label($status)); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-2 col-md-4">
                <label class="form-label">Academic year</label>
                <select name="year_id" class="form-select">
                    <option value="">All years</option>
                    <?php foreach ($years as $year): ?>
                    <option value="<?php echo (int)$year['id']; ?>" <?php echo $filters['year_id'] === (int)$year['id'] ? 'selected' : ''; ?>><?php echo e($year['year_label']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-2 col-md-4">
                <label class="form-label">Class</label>
                <select name="class_id" class="form-select">
                    <option value="">All classes</option>
                    <?php foreach ($classes as $class): ?>
                    <option value="<?php echo (int)$class['id']; ?>" <?php echo $filters['class_id'] === (int)$class['id'] ? 'selected' : ''; ?>>
                        Grade <?php echo (int)$class['grade_level']; ?>-<?php echo e($class['section']); ?> (<?php echo (int)$class['enrolled']; ?><?php echo (int)$class['capacity'] > 0 ? '/' . (int)$class['capacity'] : ''; ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-1 col-md-6">
                <label class="form-label">From</label>
                <input type="date" name="date_from" class="form-control" value="<?php echo e($filters['date_from']); ?>">
            </div>
            <div class="col-lg-1 col-md-6">
                <label class="form-label">To</label>
                <input type="date" name="date_to" class="form-control" value="<?php echo e($filters['date_to']); ?>">
            </div>
            <div class="col-lg-1 d-flex gap-2">
                <button class="btn btn-primary flex-fill" type="submit" title="Apply filters"><i class="fas fa-filter"></i></button>
                <a class="btn btn-outline-secondary" href="index.php" title="Reset"><i class="fas fa-times"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="fas fa-list me-2 text-primary"></i>Applications (<?php echo (int)$total; ?>)</span>
    </div>
    <div class="card-body p-0">
        <?php if (!$applications): ?>
            <div class="empty-state py-5 text-center">
                <i class="fas fa-inbox fs-1 text-muted"></i>
                <h5 class="mt-2">No applications found</h5>
                <p class="text-muted">Adjust the filters or create the first application.</p>
                <a href="create.php" class="btn btn-primary btn-sm">New Application</a>
            </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                <tr>
                    <th>Reference</th>
                    <th>Applicant</th>
                    <th>Guardian</th>
                    <th>Year / Class</th>
                    <th>Status</th>
                    <th>Docs</th>
                    <th>Created</th>
                    <th class="text-end">Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($applications as $application): ?>
                    <tr>
                        <td><code><?php echo e($application['reference_number']); ?></code><br><small class="text-muted"><?php echo e($application['admission_number']); ?></small></td>
                        <td>
                            <a class="fw-medium text-decoration-none" href="review.php?id=<?php echo (int)$application['id']; ?>"><?php echo e($application['applicant_name']); ?></a><br>
                            <small class="text-muted"><?php echo e($application['applicant_email']); ?></small>
                        </td>
                        <td><?php echo e($application['guardian_name']); ?><br><small class="text-muted"><?php echo e($application['guardian_phone'] ?: $application['guardian_email']); ?></small></td>
                        <td>
                            <?php echo e($application['year_label'] ?: '—'); ?><br>
                            <small class="text-muted"><?php echo $application['grade_level'] !== null ? 'Grade ' . (int)$application['grade_level'] . '-' . e($application['class_section']) : '—'; ?></small>
                        </td>
                        <td><span class="badge bg-<?php echo e(admission_status_badge($application['status'])); ?>"><?php echo e(admission_status_label($application['status'])); ?></span></td>
                        <td><span class="badge bg-light text-dark border"><?php echo (int)$application['document_count']; ?></span></td>
                        <td><small><?php echo e(formatDate($application['created_at'])); ?></small></td>
                        <td class="text-end text-nowrap">
                            <a href="review.php?id=<?php echo (int)$application['id']; ?>" class="btn btn-sm btn-outline-primary" title="Review"><i class="fas fa-eye"></i></a>
                            <?php if (admission_is_editable((string)$application['status'])): ?>
                            <a href="create.php?id=<?php echo (int)$application['id']; ?>" class="btn btn-sm btn-outline-secondary" title="Edit draft"><i class="fas fa-edit"></i></a>
                            <?php endif; ?>
                            <?php if ($application['student_id']): ?>
                            <a href="../students/show.php?id=<?php echo (int)$application['student_id']; ?>" class="btn btn-sm btn-outline-success" title="Open student"><i class="fas fa-user-graduate"></i></a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
    <?php if ($pagination['total_pages'] > 1): ?>
    <div class="card-footer">
        <nav aria-label="Admissions pagination">
            <ul class="pagination pagination-sm mb-0 justify-content-center">
                <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                    <?php $pageQuery = $queryBase; $pageQuery['page'] = $i; ?>
                    <li class="page-item <?php echo $i === $pagination['current_page'] ? 'active' : ''; ?>">
                        <a class="page-link" href="?<?php echo e(http_build_query($pageQuery)); ?>"><?php echo $i; ?></a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
    </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
