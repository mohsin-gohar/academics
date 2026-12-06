<?php
$page_title = 'Fee Portal';
require_once '../includes/header.php';
requireAuth();

// School context
$schoolId = currentSchoolId();
if (!$schoolId) {
    header('Location: ../dashboard.php');
    exit;
}

// Get parent's linked children
$parentId = $_SESSION['user_id'];
$childrenStmt = $pdo->prepare("SELECT s.id, s.full_name, s.student_number, s.current_class FROM students s JOIN parent_student ps ON s.id = ps.student_id WHERE ps.parent_id = ? AND s.school_id = ?");
$childrenStmt->execute([$parentId, $schoolId]);
$children = $childrenStmt->fetchAll();

// Select current child
$childId = (int)($_GET['child'] ?? ($children[0]['id'] ?? 0));
$child = null;
foreach ($children as $c) {
    if ($c['id'] == $childId) {
        $child = $c;
        break;
    }
}

if (!$child) {
    echo "Child not found.";
    exit;
}
?>
<div class="d-flex gap-3 mb-3 flex-wrap">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard.php"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a></li>
            <li class="breadcrumb-item active" aria-current="page">Fees - <?php echo e($child['full_name']); ?></li>
        </ol>
    </nav>
</div>

<!-- Child Switcher -->
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-user-friends me-2 text-primary"></i> Linked Children</h4>
    </div>
    <div class="card-body p-0">
        <p>Switch between children:</p>
        <div class="row g-2">
            <?php foreach ($children as $c): ?>
            <div class="col-4">
                <a href="parent-fees.php?child=<?php echo (int)$c['id']; ?>" class="d-block py-2 px-2 text-decoration-none text-dark small <?php echo (int)$c['id'] === $childId ? 'fw-bold' : ''; ?>">
                    <?php echo e($c['student_number'] . ' - ' . $c['full_name']); ?>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Child Summary Card -->
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-user me-2 text-primary"></i> <?php echo e($child['full_name']); ?></h4>
    </div>
    <div class="card-body p-3">
        <p><strong>Student No:</strong> <?php echo e($child['student_number']); ?></p>
        <p><strong>Class:</strong> <?php echo e($child['current_class'] ?: 'Not assigned'); ?></p>
        <p><strong>Academic Year:</strong> <?php echo e($child['academic_year'] ?: 'Not assigned'); ?></p>
    </div>
</div>

<!-- Fee Summary -->
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-receipt me-2 text-primary"></i> Fee Summary</h4>
    </div>
    <div class="card-body p-3">
        <?php
        // Get installments for this child
        $installmentsStmt = $pdo->prepare("
            SELECT fi.*, fs.fee_head, fs.fee_type 
            FROM fee_installments fi 
            JOIN fee_structures fs ON fi.fee_structure_id = fs.id 
            WHERE fi.student_id = ? AND fi.school_id = ? 
            ORDER BY fi.installment_number
        ");
        $installmentsStmt->execute([$child['id'], $schoolId]);
        $installments = $installmentsStmt->fetchAll();
        
        $totalInstallments = count($installments);
        $totalPaid = 0;
        $totalOutstanding = 0;
        
        foreach ($installments as $i) {
            $totalPaid += (float)$i['amount_paid'];
            $totalOutstanding += (float)($i['original_amount'] - $i['amount_paid']);
        }
        ?>
        <div class="row">
            <div class="col-6">
                <p><strong>Total Installments:</strong> <?php echo $totalInstallments; ?></p>
                <p><strong>Total Paid:</strong> ₹<?php echo number_format($totalPaid, 2); ?></p>
            </div>
            <div class="col-6 text-end">
                <p><strong>Outstanding Balance:</strong> ₹<?php echo number_format($totalOutstanding, 2); ?></p>
            </div>
        </div>
        <?php if ($totalOutstanding > 0): ?>
        <p class="text-danger"><small><em>There are overdue/installment balances outstanding.</small></p>
        <?php endif; ?>
        </div>
    </div>
</div>

<!-- Installments Table -->
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-list me-2 text-primary"></i> Installments</h4>
    </div>
    <div class="card-body p-0">
        <?php if (empty($installments)): ?>
        <p class="text-muted">No installments found.</p>
        <?php else: ?>
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Installment #</th><th>Due Date</th><th>Fee Head</th><th>Amount</th><th>Paid</th><th>Balance</th><th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($installments as $i): ?>
                <tr>
                    <td><?php echo (int)$i['installment_number']; ?></td>
                    <td><?php echo e($i['due_date']); ?></td>
                    <td><?php echo e($i['fee_head'] ?: '-'); ?></td>
                    <td><?php echo number_format($i['original_amount'], 2); ?></td>
                    <td><?php echo number_format($i['amount_paid'], 2); ?></td>
                    <td><?php echo number_format($i['original_amount'] - $i['amount_paid'], 2); ?></td>
                    <td>
                        <span class="badge bg-<?php 
                            $s = $i['status'];
                            echo $s === 'Paid' ? 'success' : ($s === 'Overdue' ? 'danger' : ($s === 'Partially Paid' ? 'warning' : 'secondary'));
                        ?>"><?php echo e($i['status']); ?></span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<!-- Payment History -->
<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-history me-2 text-primary"></i> Payment History</h4>
    </div>
    <div class="card-body p-0">
        <?php
        // Get payments for this student
        $paymentsStmt = $pdo->prepare("
            SELECT p.*, u.full_name as collected_by_name 
            FROM payments p 
            LEFT JOIN users u ON p.collected_by = u.id 
            WHERE p.student_id = ? AND p.school_id = ?
            ORDER BY p.payment_date DESC
        ");
        $paymentsStmt->execute([$child['id'], $schoolId]);
        $payments = $paymentsStmt->fetchAll();
        ?>
        <?php if (empty($payments)): ?>
        <p class="text-muted">No payments recorded.</p>
        <?php else: ?>
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Date</th><th>Receipt</th><th>Amount</th><th>Method</th><th>Description</th><th>Collected By</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($payments as $p): ?>
                <tr>
                    <td><?php echo e($p['payment_date']); ?></td>
                    <td><?php echo e($p['receipt_number']); ?></td>
                    <td><?php echo number_format($p['amount'], 2); ?></td>
                    <td><?php echo ucfirst($p['payment_method']); ?></td>
                    <td><?php echo e($p['fee_head'] ?: '-'); ?></td>
                    <td><?php echo $p['collected_by_name'] ?: 'Staff'; ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<!-- Printable Fee Voucher Link -->
<div class="card mt-4">
    <div class="card-header bg-white py-3">
        <h4 class="fw-semibold text-dark"><i class="fas fa-file-download me-2 text-primary"></i> Printable Documents</h4>
    </div>
    <div class="card-body p-0">
        <p>Fee-related documents can be generated for authorized staff:</p>
        <ul class="list-unstyled mb-0">
            <li class="mb-1"><a href="#" class="text-decoration-none text-dark small"><i class="fas fa-receipt me-1"></i> Fee Voucher</a></li>
            <li class="mb-1"><a href="#" class="text-decoration-none text-dark small"><i class="fas fa-file-alt me-1"></i> Payment Receipt</a></li>
            <li><a href="#" class="text-decoration-none text-dark small"><i class="fas fa-file-excel me-1"></i> Fee Summary (Excel)</a></li>
        </ul>
        <p class="text-muted small mt-3">These are for offline record-keeping. Contact the institution accountant for official documents.</p>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>