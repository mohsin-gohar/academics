<?php
$page_title = 'Payroll Processing';
require_once '../includes/header.php';
requireAuth();

$schoolId = currentSchoolId();
if (!$schoolId) {
    header('Location: ../dashboard.php');
    exit;
}

// Handle form submission for payroll period
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = trim($_POST['action']);
    
    if ($action === 'generate_period') {
        // Generate a new payroll period
        $periodName = trim($_POST['period_name'] ?? '');
        $periodStart = trim($_POST['period_start'] ?? '');
        $periodEnd = trim($_POST['period_end'] ?? '');
        $status = trim($_POST['status'] ?? 'pending');
        
        if (empty($periodName) || empty($periodStart) || empty($periodEnd)) {
            $error = 'All period fields are required.';
        } else {
            // Check for existing period in this range
            $checkStmt = $pdo->prepare("SELECT id FROM payroll_periods WHERE school_id = ? AND period_start = ? AND period_end = ?");
            $checkStmt->execute([$schoolId, $periodStart, $periodEnd]);
            if ($checkStmt->fetch()) {
                $error = 'A payroll period already exists for this date range.';
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO payroll_periods (school_id, period_name, period_start, period_end, status, created_by)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$schoolId, $periodName, $periodStart, $periodEnd, $status, $_SESSION['user_id']]);
                $success = 'Payroll period generated successfully.';
            }
        }
    }
    
    if ($action === 'process_salary') {
        // Process salary for selected employees
        $employeeIds = $_POST['employee_ids'] ?? [];
        $periodId = (int)($_POST['period_id'] ?? 0);
        
        if (empty($employeeIds) || !$periodId) {
            $error = 'Select employees and a payroll period.';
        } else {
            // Process each employee's salary
            $processed = 0;
            $errors = [];
            
            foreach ($employeeIds as $empId) {
                // Get employee salary structure
                $structStmt = $pdo->prepare("SELECT * FROM salary_structures WHERE id = ? AND school_id = ? AND is_active = 1");
                $structStmt->execute([$empId, $schoolId]);
                $struct = $structStmt->fetch();
                
                if ($struct) {
                    // Calculate gross salary
                    $grossSalary = $struct['basic_salary'] 
                        + $struct['housing_allowance'] 
                        + $struct['transport_allowance'] 
                        + $struct['other_allowances'];
                    
                    // Calculate deductions
                    $taxAmount = ($grossSalary * $struct['tax_rate']) / 100;
                    $totalDeductions = $struct['deductions'] + $taxAmount;
                    $netSalary = $grossSalary - $totalDeductions;
                    
                    // Check if payroll already processed for this employee in this period
                    $checkStmt = $pdo->prepare("SELECT id FROM payroll_records WHERE employee_id = ? AND period_id = ?");
                    $checkStmt->execute([$empId, $periodId]);
                    if ($checkStmt->fetch()) {
                        $errors[] = 'Payroll already processed for employee ID ' . $empId . ' in this period.';
                    } else {
                        // Insert payroll record
                        $recordStmt = $pdo->prepare("
                            INSERT INTO payroll_records (period_id, employee_id, school_id, basic_salary, housing_allowance, transport_allowance, other_allowances, deductions, tax_amount, gross_salary, net_salary, status, payment_status, created_by)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'processed', 'pending', ?)
                        ");
                        $recordStmt->execute([$periodId, $empId, $schoolId, $struct['basic_salary'], $struct['housing_allowance'], $struct['transport_allowance'], $struct['other_allowances'], $struct['deductions'], $taxAmount, $grossSalary, $netSalary, $_SESSION['user_id']]);
                        $processed++;
                    }
                } else {
                    $errors[] = 'No salary structure found for employee ID ' . $empId;
                }
            }
            
            if (empty($errors)) {
                $success = 'Payroll processed for ' . $processed . ' employee(s).';
            } else {
                $error = 'Processed ' . $processed . ' employee(s). ' . implode(' ', $errors);
            }
        }
    }
    
    if ($action === 'approve_payroll') {
        $recordIds = $_POST['record_ids'] ?? [];
        if (empty($recordIds)) {
            $error = 'Select records to approve.';
        } else {
            foreach ($recordIds as $recId) {
                $stmt = $pdo->prepare("UPDATE payroll_records SET status = 'finalized', approved_by = ?, approved_at = NOW() WHERE id = ? AND school_id = ?");
                $stmt->execute([$_SESSION['user_id'], $recId, $schoolId]);
            }
            $success = 'Payroll records approved successfully.';
        }
    }
    
    if ($action === 'export_csv') {
        // This would trigger a CSV download - just report
        $success = 'Payroll data prepared for export.';
    }
}

$periods = [];
$stmt = $pdo->prepare("SELECT * FROM payroll_periods WHERE school_id = ORDER BY period_start DESC");
$stmt->execute([$schoolId]);
$periods = $stmt->fetchAll();

$employees = [];
$empStmt = $pdo->prepare("SELECT id, full_name, email FROM users WHERE role = 'employee' AND is_active = 1 AND school_id = ORDER BY full_name");
$empStmt->execute([$schoolId]);
$employees = $empStmt->fetchAll();
?>
<div class="d-flex gap-3 mb-3 flex-wrap">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a></li>
            <li class="breadcrumb-item active" aria-current="page">Payroll Processing</li>
        </ol>
    </nav>
</div>

<!-- Generate Payroll Period -->
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-calendar-me-o me-2 text-primary"></i> Generate Payroll Period</h4>
    </div>
    <div class="card-body p-0">
        <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        <?php if (isset($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        <form method="post">
            <input type="hidden" name="action" value="generate_period">
            <div class="mb-3">
                <label class="form-label small fw-medium">Period Name</label>
                <input type="text" name="period_name" class="form-control" required>
                <small class="text-muted">e.g., November 2024</small>
            </div>
            <div class="row mb-3">
                <div class="col-md-6 mb-2">
                    <label class="form-label small fw-medium">Period Start</label>
                    <input type="date" name="period_start" class="form-control" required>
                </div>
                <div class="col-md-6 mb-2">
                    <label class="form-label small fw-medium">Period End</label>
                    <input type="date" name="period_end" class="form-control" required>
                </div>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-calendar-me-o me-1"></i> Generate Period</button>
            <a href="payroll.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>

<!-- Process Payroll -->
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-salary-megawatt me-2 text-primary"></i> Process Payroll</h4>
    </div>
    <div class="card-body p-0">
        <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        <?php if (isset($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <p>Select employees and a payroll period to process salaries.</p>
        
        <form method="post">
            <input type="hidden" name="action" value="process_salary">
            <input type="hidden" name="period_id" value="">
            
            <div class="mb-3">
                <label class="form-label small fw-medium">Select Payroll Period</label>
                <select name="period_id" class="form-select" onchange="document.querySelector('form').submit()">
                    <option value="">Select a period</option>
                    <?php foreach ($periods as $p): ?>
                    <option value="<?php echo (int)$p['id']; ?>"><?php echo e($p['period_name']) . ' - ' . $p['period_start'] . ' to ' . $p['period_end']; ?></option>
                    <?php endforeach; ?>
                    </select>
            </div>
            
            <div class="mb-3">
                <label class="form-label small fw-medium">Select Employees</label>
                <div class="checkbox-group">
                    <?php foreach ($employees as $e): ?>
                    <label class="checkbox-inline">
                        <input type="checkbox" name="employee_ids[]" value="<?php echo (int)$e['id']; ?>" class="form-check-input">
                        <?php echo e($e['full_name'] . ' (Emp. ' . $e['id'] . ')'); ?>
                    </label>
                    <?php endforeach; ?>
                </div>
                <small class="text-muted">Select all employees who have salary structures assigned.</small>
            </div>
            
            <button type="submit" class="btn btn-primary"><i class="fas fa-sync me-1"></i> Process Payroll</button>
            <a href="payroll.php" class="btn btn-outline-secondary">Cancel</a>
        </form>
        
        <script>
        // Auto-submit when period changes
        document.querySelector('select[name="period_id"]').addEventListener('change', function() {
            this.form.submit();
        });
        </script>
    </div>
</div>

<!-- Payroll Periods and Records -->
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-list me-2 text-primary"></i> Payroll Periods</h4>
    </div>
    <div class="card-body p-0">
        <?php if (empty($periods)): ?>
        <p class="text-muted">No payroll periods found. Generate a new period first.</p>
        <?php else: ?>
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Period</th><th>Start</th><th>End</th><th>Status</th><th>Employees</th><th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($periods as $p): ?>
                <tr>
                    <td><?php echo e($p['period_name']); ?></td>
                    <td><?php echo e($p['period_start']); ?></td>
                    <td><?php echo e($p['period_end']); ?></td>
                    <td><span class="badge bg-<?php echo $p['status'] === 'finalized' ? 'success' : 'info'; ?>"><?php echo e($p['status']); ?></span></td>
                    <td><?php echo '--'; ?></td> <!-- Would count processed employees -->
                    <td class="text-end">
                        <?php if ($canManage): ?>
                        <a href="?section=process&period=<?php echo (int)$p['id']; ?>" class="btn btn-sm btn-outline-primary" title="Process Payroll"><i class="fas fa-sync"></i></a>
                        <a href="?section=export&period=<?php echo (int)$p['id']; ?>" class="btn btn-sm btn-outline-secondary" title="Export CSV"><i class="fas fa-file-csv"></i></a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<!-- Payroll Records -->
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-receipt me-2 text-primary"></i> Payroll Records</h4>
    </div>
    <div class="card-body p-0">
        <?php if (empty($periods)): ?>
        <p class="text-muted">No payroll records. Generate a payroll period first.</p>
        <?php else: ?>
        <!-- Show records for the first period as example -->
        <?php $firstPeriod = $periods[0]; ?>
        <p>Showing records for <strong><?php echo e($firstPeriod['period_name']); ?></strong></p>
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Employee</th><th>Basic</th><th>Housing</th><th>Transport</th><th>Other</th><th>Deductions</th><th>Tax</th><th>Gross</th><th>Net</th><th>Status</th><th>Payment</th><th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // Get records for this period
                $recStmt = $pdo->prepare("SELECT * FROM payroll_records WHERE period_id = ? AND school_id = ?");
                $recStmt->execute([$firstPeriod['id'], $schoolId]);
                $records = $recStmt->fetchAll();
                foreach ($records as $r): ?>
                <tr>
                    <td><?php echo e($r['employee_id'] ?: '—'); ?></td>
                    <td>₹<?php echo number_format($r['basic_salary'], 2); ?></td>
                    <td>₹<?php echo number_format($r['housing_allowance'], 2); ?></td>
                    <td>₹<?php echo number_format($r['transport_allowance'], 2); ?></td>
                    <td>₹<?php echo number_format($r['other_allowances'], 2); ?></td>
                    <td>₹<?php echo number_format($r['deductions'], 2); ?></td>
                    <td>₹<?php echo number_format($r['tax_amount'], 2); ?></td>
                    <td>₹<?php echo number_format($r['gross_salary'], 2); ?></td>
                    <td>₹<?php echo number_format($r['net_salary'], 2); ?></td>
                    <td><span class="badge bg-<?php echo $r['status'] === 'finalized' ? 'success' : 'info'; ?>"><?php echo e($r['status']); ?></span></td>
                    <td><span class="badge bg-<?php echo $r['payment_status'] === 'paid' ? 'success' : 'info'; ?>"><?php echo e($r['payment_status']); ?></span></td>
                    <td class="text-end">
                        <?php if ($canManage): ?>
                        <a href="?section=details&record=<?php echo (int)$r['id']; ?>" class="btn btn-sm btn-outline-primary" title="Details"><i class="fas fa-eye"></i></a>
                        <?php endif; ?>
                        <?php endforeach; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>