<?php
$page_title = 'Fee Structures';
require_once '../includes/header.php';
requireAuth();

// School context
$schoolId = currentSchoolId();
if (!$schoolId) {
    header('Location: ../dashboard.php');
    exit;
}

$isAdmin = isAdmin();
$isSchoolAdmin = isSchoolAdmin();
$canManage = $isAdmin || $isSchoolAdmin;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $feeHead = trim($_POST['fee_head'] ?? '');
    $feeType = trim($_POST['fee_type'] ?? 'monthly');
    $totalFee = (float)($_POST['total_fee'] ?? 0);
    $monthlyFee = (float)($_POST['monthly_fee'] ?? 0);
    $installmentAmount = (float)($_POST['installment_amount'] ?? 0);
    $numInstallments = (int)($_POST['num_installments'] ?? 0);
    $dueDay = (int)($_POST['due_day'] ?? 1);
    $dueMonth = (int)($_POST['due_month'] ?? 0);
    $lateFeeType = trim($_POST['late_fee_type'] ?? 'none');
    $lateFeeAmount = (float)($_POST['late_fee_amount'] ?? 0);
    $lateGraceDays = (int)($_POST['late_grace_days'] ?? 0);
    
    if (empty($feeHead)) {
        $error = 'Fee head is required.';
    } else {
        // Check for existing structure
        $stmt = $pdo->prepare("SELECT id FROM fee_structures WHERE school_id = ? AND fee_head = ? AND academic_year = ?");
        // For now, use current academic year - in production would come from settings
        $stmt->execute([$schoolId, $feeHead, '2024-25']);
        if ($stmt->fetch()) {
            $error = 'A fee structure with this head already exists for the current academic year.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO fee_structures (school_id, fee_head, fee_type, total_fee, monthly_fee, installment_amount, number_of_installments, due_date_day, due_date_month, late_fee_type, late_fee_amount, late_fee_grace_days, is_active, academic_year, session) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, '2024-25', '2024')");
            $stmt->execute([$schoolId, $feeHead, $feeType, $totalFee, $monthlyFee, $installmentAmount, $numInstallments, $dueDay, $dueMonth, $lateFeeType, $lateFeeAmount, $lateGraceDays]);
            $success = 'Fee structure created successfully.';
        }
    }
}
?>
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-receipt me-2 text-primary"></i> Fee Structures</h4>
        <?php if ($canManage): ?>
        <a href="?section=add" class="btn btn-sm btn-outline-primary float-end"><i class="fas fa-plus me-1"></i> Add Structure</a>
        <?php endif; ?>
    </div>
    <div class="card-body p-0">
        <h5 class="fw-medium mb-3">Add New Fee Structure</h5>
        <form method="post">
            <div class="mb-3">
                <label class="form-label small fw-medium">Fee Head</label>
                <input type="text" name="fee_head" class="form-control" required>
                <small class="text-muted">e.g., Tuition, Admission, Examination, Laboratory</small>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Fee Type</label>
                <select name="fee_type" class="form-select">
                    <option value="monthly">Monthly</option>
                    <option value="one_time">One-time</option>
                    <option value="annual">Annual</option>
                    <option value="per_installment">Per Installment</option>
                </select>
            </div>
            <div class="row mb-3">
                <div class="col-md-6 mb-2">
                    <label class="form-label small fw-medium">Total Fee</label>
                    <input type="number" name="total_fee" class="form-control" step="0.01" min="0">
                </div>
                <div class="col-md-6 mb-2">
                    <label class="form-label small fw-medium">Monthly Fee</label>
                    <input type="number" name="monthly_fee" class="form-control" step="0.01" min="0">
                </div>
            </div>
            <div class="row mb-3">
                <div class="col-md-6 mb-2">
                    <label class="form-label small fw-medium">Installment Amount</label>
                    <input type="number" name="installment_amount" class="form-control" step="0.01" min="0">
                </div>
                <div class="col-md-6 mb-2">
                    <label class="form-label small fw-medium">Number of Installments</label>
                    <input type="number" name="num_installments" class="form-control" min="1" value="12">
                </div>
            </div>
            <div class="row mb-3">
                <div class="col-md-6 mb-2">
                    <label class="form-label small fw-medium">Due Date Day</label>
                    <input type="number" name="due_day" class="form-control" min="1" max="31" value="1">
                </div>
                <div class="col-md-6 mb-2">
                    <label class="form-label small fw-medium">Due Date Month</label>
                    <input type="number" name="due_month" class="form-control" min="0" max="12" value="0">
                    <small class="text-muted">0 = All months</small>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Late Fee Type</label>
                <select name="late_fee_type" class="form-select">
                    <option value="none">None</option>
                    <option value="fixed">Fixed Amount</option>
                    <option value="per_day">Per Day</option>
                </select>
            </div>
            <div class="row mb-3" style="display: none;" id="lateFeeRow">
                <div class="col-md-6 mb-2">
                    <label class="form-label small fw-medium">Late Fee Amount</label>
                    <input type="number" name="late_fee_amount" class="form-control" step="0.01" min="0">
                </div>
                <div class="col-md-6 mb-2">
                    <label class="form-label small fw-medium">Grace Days</label>
                    <input type="number" name="late_grace_days" class="form-control" min="0" value="0">
                </div>
            </div>
            <script>
            $('#lateFeeType').on('change', function() {
                if ($(this).val() !== 'none') {
                    $('#lateFeeRow').show();
                } else {
                    $('#lateFeeRow').hide();
                }
            });
            </script>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Save Fee Structure</button>
            <?php if ($canManage): ?>
            <a href="fee-structures.php" class="btn btn-outline-secondary">Cancel</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Existing Fee Structures Table -->
<div class="card mt-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-table me-2 text-primary"></i> Existing Fee Structures</h4>
        <?php if ($canManage): ?>
        <a href="?section=add" class="btn btn-sm btn-outline-primary float-end"><i class="fas fa-plus me-1"></i> Add New</a>
        <?php endif; ?>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Fee Head</th><th>Type</th><th>Total Fee</th><th>Monthly</th><th>Installments</th><th>Due Day</th><th>Late Fee</th><th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // For now, show sample structures - in production would query from DB
                    // This is a placeholder until we have data
                    ?>
                    <tr><td colspan="8" class="text-center py-4 text-muted">No fee structures found. Add a new structure above.</td></tr>
                    <?php
                    // Placeholder query - in production would be:
                    // $stmt = $pdo->prepare("SELECT * FROM fee_structures WHERE school_id = ? ORDER BY fee_head");
                    // $stmt->execute([$schoolId]);
                    // $structures = $stmt->fetchAll();
                    // foreach ($structures as $s) { ... }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>