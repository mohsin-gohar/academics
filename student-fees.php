<?php
$page_title = 'Student Fees';
require_once '../includes/header.php';
requireAuth();

// School context
$schoolId = currentSchoolId();
if (!$schoolId) {
    header('Location: ../dashboard.php');
    exit;
}

// Get student ID from query string
$studentId = (int)($_GET['student'] ?? 0);
if (!$studentId) {
    echo "Student not specified.";
    exit;
}

// Get student details
$studentStmt = $pdo->prepare("SELECT s.*, u.full_name as parent_full_name, u.email as parent_email FROM students s JOIN users u ON s.user_id = u.id LEFT JOIN parent_student ps ON s.id = ps.student_id WHERE s.id = ? AND s.school_id = ?");
$studentStmt->execute([$studentId, $schoolId]);
$student = $studentStmt->fetch();

// Get student's fee structures and installments
$installments = [];
$feeStructures = [];

if (isAdmin() || isSchoolAdmin()) {
    // Get fee structures for this school
    $stmt = $pdo->prepare("SELECT * FROM fee_structures WHERE school_id = ORDER BY fee_head");
    $stmt->execute([$schoolId]);
    $feeStructures = $stmt->fetchAll();
    
    // Get installments for this student
    $stmt = $pdo->prepare("SELECT fi.*, fs.fee_head, fs.fee_type FROM fee_installments fi JOIN fee_structures fs ON fi.fee_structure_id = fs.id WHERE fi.student_id = ? AND fi.school_id = ORDER BY fi.installment_number");
    $stmt->execute([$studentId, $schoolId]);
    $installments = $stmt->fetchAll();
}
?>
<div class="d-flex gap-3 mb-3 flex-wrap">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a></li>
            <li class="breadcrumb-item active" aria-current="page">Fees - <?php echo e($student['full_name'] ?: 'Student'); ?></li>
        </ol>
    </nav>
</div>

<?php if (!$student): ?>
<div class="alert alert-danger">Student not found.</div>
<?php else: ?>
<!-- Student Summary Card -->
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-user me-2 text-primary"></i> Student Information</h4>
    </div>
    <div class="card-body p-3">
        <div class="row">
            <div class="col-md-6">
                <p><strong>Student:</strong> <?php echo e($student['full_name']); ?></p>
                <p><strong>Student No:</strong> <?php echo e($student['student_number'] ?: '-'); ?></p>
                <p><strong>Class:</strong> <?php echo e($student['current_class'] ?: 'Not assigned'); ?></p>
            </div>
            <div class="col-md-6">
                <p><strong>Academic Year:</strong> <?php echo e($student['academic_year'] ?: 'Not assigned'); ?></p>
                <p><strong>Session:</strong> <?php echo e($student['session'] ?: 'Not assigned'); ?></p>
                <p><strong>Contact:</strong> <?php echo e($student['email'] ?: '-'); ?></p>
            </div>
        </div>
    </div>
</div>

<!-- Fee Summary Card -->
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-receipt me-2 text-primary"></i> Fee Summary</h4>
    </div>
    <div class="card-body p-3">
        <div class="row">
            <div class="col-6">
                <p><strong>Total Installments:</strong> <?php echo count($installments); ?></p>
            </div>
            <div class="col-6 text-end">
                <p><strong>Total Paid:</strong> <?php
                $totalPaid = 0;
                foreach ($installments as $i) {
                    $totalPaid += (float)$i['amount_paid'];
                }
                echo number_format($totalPaid, 2);
                ?></p>
            </div>
        </div>
        <hr>
        <div class="row">
            <div class="col-6">
                <p><strong>Total Due:</strong> <?php
                $totalDue = 0;
                foreach ($installments as $i) {
                    $totalDue += (float)($i['adjusted_amount'] ?? $i['original_amount'] - $i['amount_paid']);
                }
                echo number_format($totalDue, 2);
                ?></p>
            </div>
            <div class="col-6 text-end">
                <p><strong>Outstanding Balance:</strong> <?php
                // Calculate from ledger or installments
                $outstanding = 0;
                foreach ($installments as $i) {
                    $outstanding += (float)($i['original_amount'] - $i['amount_paid'] + $i['concession_amount'] ?? 0);
                }
                echo number_format($outstanding, 2);
                ?></p>
            </div>
        </div>
    </div>
</div>

<!-- Installments Table -->
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-list me-2 text-primary"></i> Installments (<span><?php echo count($installments); ?></span>)</h4>
    </div>
    <div class="card-body p-0">
        <?php if (empty($installments)): ?>
        <p class="text-muted">No installments found for this student.</p>
        <?php else: ?>
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Installment #</th><th>Due Date</th><th>Fee Head</th><th>Original</th><th>Concession</th><th>Adjusted</th><th>Paid</th><th>Balance</th><th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($installments as $i): ?>
                <tr>
                    <td><?php echo (int)$i['installment_number']; ?></td>
                    <td><?php echo e($i['due_date']); ?></td>
                    <td><?php echo e($i['fee_head'] ?: '-'); ?></td>
                    <td><?php echo number_format($i['original_amount'], 2); ?></td>
                    <td><?php echo number_format($i['concession_amount'] ?? 0, 2); ?></td>
                    <td><?php echo number_format($i['adjusted_amount'] ?? $i['original_amount'], 2); ?></td>
                    <td><?php echo number_format($i['amount_paid'], 2); ?></td>
                    <td><?php echo number_format(($i['original_amount'] - $i['amount_paid'] + ($i['concession_amount'] ?? 0)), 2); ?></td>
                    <td>
                        <span class="badge bg-<?php 
                            $status = $i['status'];
                            echo $status === 'Paid' ? 'success' : ($status === 'Overdue' ? 'danger' : ($status === 'Partially Paid' ? 'warning' : 'secondary'));
                        ?>"><?php echo e($i['status']); ?></span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<!-- Payment Recording Form -->
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-plus me-2 text-primary"></i> Record Payment</h4>
    </div>
    <div class="card-body p-0">
        <?php if (!isAdmin() && !isSchoolAdmin()): ?>
        <p class="text-muted">Only authorized staff can record payments.</p>
        <?php else: ?>
        <form method="post" action="record-payment.php">
            <input type="hidden" name="student_id" value="<?php echo (int)$student['id']; ?>">
            <input type="hidden" name="school_id" value="<?php echo (int)$schoolId; ?>">
            <div class="mb-3">
                <label class="form-label small fw-medium">Select Installment</label>
                <select name="installment_id" class="form-select" required>
                    <option value="">Select installment (or 'Lump Sum')</option>
                    <?php foreach ($installments as $i): ?>
                    <option value="<?php echo (int)$i['id']; ?>">
                        Inst. #<?php echo (int)$i['installment_number']; ?> - <?php echo e($i['due_date']); ?> - ₹<?php echo number_format($i['original_amount'], 2); ?>
                    </option>
                    <?php endforeach; ?>
                    <option value="0">Lump Sum (not tied to specific installment)</option>
                    <?php foreach ($feeStructures as $fs): ?>
                    <option value="-<?php echo (int)$fs['id']; ?>">
                        <?php echo $fs['fee_head'] ?> - ₹<?php echo number_format($fs['monthly_fee'] ?? $fs['total_fee'], 2); ?>
                    </option>
                    <?php endforeach; ?>
                    </select>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Amount Received</label>
                <input type="number" name="amount" class="form-control" step="0.01" min="0" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Payment Method</label>
                <select name="payment_method" class="form-select" required>
                    <option value="cash">Cash</option>
                    <option value="cheque">Cheque</option>
                    <option value="bank_transfer">Bank Transfer</option>
                    <option value="other">Other</option>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Receipt Number</label>
                <input type="text" name="receipt_number" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Collected By</label>
                <select name="collected_by" class="form-select" required>
                    <option value="<?php echo $_SESSION['user_id']; ?>"><?php echo $_SESSION['full_name'] ?: 'Current User'; ?></option>
                    <?php
                    // List other staff users
                    $usersStmt = $pdo->prepare("SELECT id, full_name FROM users WHERE role IN ('admin','school_admin') AND is_active = 1 AND school_id = ? ORDER BY full_name");
                    $usersStmt->execute([$schoolId]);
                    foreach ($usersStmt->fetchAll() as $u) {
                        echo '<option value="' . $u['id'] . '">' . e($u['full_name']) . '</option>';
                    }
                    ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-medium">Remarks</label>
                <textarea name="remarks" class="form-control" rows="3"></textarea>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Record Payment</button>
            <a href="student-fees.php?student=<?php echo (int)$student['id']; ?>" class="btn btn-outline-secondary">Cancel</a>
        </form>
        <?php endif; ?>
    </div>
</div>

<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>