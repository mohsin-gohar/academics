<?php
$page_title = 'Salary Structures';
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

// Handle form submission for adding salary structure
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_structure') {
    $title = trim($_POST['title'] ?? '');
    $basicSalary = (float)($_POST['basic_salary'] ?? 0);
    $housingAllowance = (float)($_POST['housing_allowance'] ?? 0);
    $transportAllowance = (float)($_POST['transport_allowance'] ?? 0);
    $otherAllowances = (float)($_POST['other_allowances'] ?? 0);
    $deductions = (float)($_POST['deductions'] ?? 0);
    $taxRate = (float)($_POST['tax_rate'] ?? 0);
    $effectiveFrom = $_POST['effective_from'] ?? date('Y-m-d');
    $effectiveTo = $_POST['effective_to'] ? $_POST['effective_to'] : NULL;
    $applicableTo = trim($_POST['applicable_to'] ?? ''); // class_grade, program, or 'all'
    $eligibilityCriteria = trim($_POST['eligibility_criteria'] ?? '');
    
    if (empty($title) || $basicSalary <= 0) {
        $error = 'Title and basic salary greater than zero are required.';
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO salary_structures (school_id, title, basic_salary, housing_allowance, transport_allowance, other_allowances, deductions, tax_rate, applicable_to, eligibility_criteria, effective_from, effective_to, is_active, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?)
        ");
        $stmt->execute([$schoolId, $title, $basicSalary, $housingAllowance, $transportAllowance, $otherAllowances, $deductions, $taxRate, $applicableTo, $eligibilityCriteria, $effectiveFrom, $effectiveTo, $_SESSION['user_id']]);
        $success = 'Salary structure created successfully.';
    }
}

// Get existing salary structures
$structures = [];
$stmt = $pdo->prepare("SELECT ss.*, u.full_name as created_by_name FROM salary_structures ss LEFT JOIN users u ON ss.created_by = u.id WHERE ss.school_id = ORDER BY ss.effective_from DESC");
$stmt->execute([$schoolId]);
$structures = $stmt->fetchAll();
?>
<div class="d-flex gap-3 mb-3 flex-wrap">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a></li>
            <li class="breadcrumb-item active" aria-current="page">Salary Structures</li>
        </ol>
    </nav>
</div>

<!-- Add Salary Structure Form -->
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-salary-megawatt me-2 text-primary"></i> Add Salary Structure</h4>
    </div>
    <div class="card-body p-0">
        <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        <?php if (isset($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        <form method="post">
            <input type="hidden" name="action" value="add_structure">
            <input type="hidden" name="school_id" value="<?php echo (int)$schoolId; ?>">
            <input type="hidden" name="created_by" value="<?php echo $_SESSION['user_id']; ?>">
            <div class="mb-3">
                <label class="form-label small fw-medium">Structure Title</label>
                <input type="text" name="title" class="form-control" required>
                <small class="text-muted">e.g., Pre-School Teachers, Grade 1 Teachers, Admin Staff</small>
            </div>
            <div class="row mb-3">
                <div class="col-md-6 mb-2">
                    <label class="form-label small fw-medium">Basic Salary</label>
                    <input type="number" name="basic_salary" class="form-control" step="0.01" min="0.01" required>
                </div>
                <div class="col-md-6 mb-2">
                    <label class="form-label small fw-medium">Housing Allowance</label>
                    <input type="number" name="housing_allowance" class="form-control" step="0.01" min="0">
                </div>
            </div>
            <div class="row mb-3">
                <div class="col-md-6 mb-2">
                    <label class="form-label small fw-medium">Transport Allowance</label>
                    <input type="number" name="transport_allowance" class="form-control" step="0.01" min="0">
                </div>
                <div class="col-md-6 mb-2">
                    <label class="form-label small fw-medium">Other Allowances</label>
                    <input type="number" name="other_allowances" class="form-control" step="0.01" min="0">
                </div>
            </div>
            <div class="row mb-3">
                <div class="col-md-6 mb-2">
                    <label class="form-label small fw-medium">Deductions</label>
                    <input type="number" name="deductions" class="form-control" step="0.01" min="0">
                </div>
                <div class="col-md-6 mb-2">
                    <label class="form-label small fw-medium">Tax Rate (%)</label>
                    <input type="number" name="tax_rate" class="form-control" step="0.01" min="0" max="100">
                </div>
            </div>
            <div class="row mb-3">
                <div class="col-md-6 mb-2">
                    <label class="form-label small fw-medium">Applicable To</label>
                    <select name="applicable_to" class="form-select">
                        <option value="all">All employees</option>
                        <option value="class">By class/grade</option>
                        <option value="program">By program</option>
                    </select>
                </select>
            </div>
            <div class="row mb-3">
                <div class="col-md-6 mb-2">
                    <label class="form-label small fw-medium">Eligibility Criteria</label>
                    <input type="text" name="eligibility_criteria" class="form-control">
                    <small class="text-muted">e.g., 'Minimum 2 years experience', 'Department: HR'</small>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Effective From</label>
                <input type="date" name="effective_from" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Effective To</label>
                <input type="date" name="effective_to" class="form-control">
                <small class="text-muted">Leave blank for indefinite</small>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Save Salary Structure</button>
            <a href="salary-structures.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>

<!-- Salary Structures Table -->
<div class="card mt-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-table me-2 text-primary"></i> Salary Structures (<span><?php echo count($structures); ?></span>)</h4>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Title</th><th>Basic Salary</th><th>Housing</th><th>Transport</th><th>Other Allow.</th><th>Deductions</th><th>Tax</th><th>Applicable To</th><th>Eligibility</th><th>Effective From</th><th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($structures as $s): ?>
                    <tr>
                        <td><?php echo e($s['title']); ?></td>
                        <td>₹<?php echo number_format($s['basic_salary'], 2); ?></td>
                        <td>₹<?php echo number_format($s['housing_allowance'], 2); ?></td>
                        <td>₹<?php echo number_format($s['transport_allowance'], 2); ?></td>
                        <td>₹<?php echo number_format($s['other_allowances'], 2); ?></td>
                        <td>₹<?php echo number_format($s['deductions'], 2); ?></td>
                        <td><?php echo number_format($s['tax_rate'], 2) . '%'; ?></td>
                        <td><?php echo $s['applicable_to'] ?: 'All'; ?></td>
                        <td><?php echo $s['eligibility_criteria'] ?: '—'; ?></td>
                        <td><?php echo e($s['effective_from']); ?><?php echo $s['effective_to'] ? ' - ' . $s['effective_to'] : ''; ?></td>
                        <td class="text-end">
                            <?php if ($canManage): ?>
                            <a href="?section=update&id=<?php echo (int)$s['id']; ?>" class="btn btn-sm btn-outline-primary" title="Update"><i class="fas fa-edit"></i></a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if (isset($success)): ?>
<div class="alert alert-success mt-3"><?php echo $success; ?></div>
<?php endif; ?>
<?php if (isset($error)): ?>
<div class="alert alert-danger mt-3"><?php echo $error; ?></div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>