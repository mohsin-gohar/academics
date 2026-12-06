<?php
// Record payment - offline only, no online payment gateways
require_once '../includes/header.php';
requireAuth();

// School context
$schoolId = currentSchoolId();
if (!$schoolId) {
    header('Location: ../dashboard.php');
    exit;
}

// Verify this is authorized staff
if (!isAdmin() && !isSchoolAdmin()) {
    header('Location: ../errors/403.php');
    exit;
}

$studentId = (int)($_POST['student_id'] ?? 0);
$installmentId = (int)($_POST['installment_id'] ?? 0);
$amount = (float)($_POST['amount'] ?? 0);
$paymentMethod = trim($_POST['payment_method'] ?? 'cash');
$receiptNumber = trim($_POST['receipt_number'] ?? '');
$collectedBy = (int)($_POST['collected_by'] ?? $_SESSION['user_id']);
$remarks = trim($_POST['remarks'] ?? '');

// Validate
if (!$studentId || $amount <= 0 || empty($receiptNumber)) {
    echo "Invalid payment data.";
    exit;
}

// Check for duplicate receipt number
$checkStmt = $pdo->prepare("SELECT id FROM payments WHERE receipt_number = ? AND school_id = ?");
$checkStmt->execute([$receiptNumber, $schoolId]);
if ($checkStmt->fetch()) {
    echo "Error: Receipt number '$receiptNumber' already exists. Please use a unique receipt number.";
    exit;
}

// Begin transaction for consistent payment recording
$pdo->beginTransaction();

try {
    // 1. Record the payment
    $stmt = $pdo->prepare("
        INSERT INTO payments (school_id, student_id, installment_id, fee_head, amount, payment_date, payment_method, receipt_number, collected_by, remarks)
        VALUES (?, ?, ?, ?, ?, NOW(), ?, ?, ?, ?)
    ");
    $feeHead = $installmentId > 0 ? 'Installment ' . ((int)($installmentId > 0 ? $installmentId : 0)) : 'Lump Sum';
    // Get fee head from installment if available
    if ($installmentId > 0) {
        $iStmt = $pdo->prepare("SELECT fee_head FROM fee_installments WHERE id = ? AND school_id = ?");
        $iStmt->execute([$installmentId, $schoolId]);
        $installment = $iStmt->fetch();
        $feeHead = $installment['fee_head'] ?? 'Installment';
    }
    $stmt->execute([$schoolId, $studentId, $installmentId > 0 ? $installmentId : NULL, $feeHead, $amount, $paymentMethod, $receiptNumber, $collectedBy, $remarks]);
    
    $paymentId = $pdo->lastInsertId();
    
    // 2. Update the installment's amount_paid
    if ($installmentId > 0) {
        $updateStmt = $pdo->prepare("
            UPDATE fee_installments 
            SET amount_paid = amount_paid + ?, updated_at = NOW()
            WHERE id = ? AND school_id = ?
        ");
        $updateStmt->execute([$amount, $installmentId, $schoolId]);
    }
    
    // 3. Create ledger entry
    // Get current balance before this payment
    $ledgerStmt = $pdo->prepare("
        SELECT balance_after FROM fee_ledger 
        WHERE student_id = ? AND school_id = ? 
        ORDER BY entry_date DESC LIMIT 1
    ");
    $ledStmt->execute([$studentId, $schoolId]);
    $lastLedger = $ledStmt->fetch();
    $balanceBefore = $lastLedger ? (float)$lastLedger['balance_after'] : 0;
    
    // Calculate balance after
    // We need to know the previous outstanding - let's calculate from installments
    $balStmt = $pdo->prepare("
        SELECT SUM(original_amount - amount_paid + IFNULL(concession_amount, 0)) as outstanding
        FROM fee_installments WHERE student_id = ? AND school_id = ?
    ");
    $balStmt->execute([$studentId, $schoolId]);
    $balRow = $balStmt->fetch();
    $balanceAfter = max(0, (float)($balRow['outstanding'] ?? 0) - $amount);
    
    // Actually, let's compute more carefully: get the current outstanding from ledger
    // and subtract the payment
    $newLedgerStmt = $pdo->prepare("
        INSERT INTO fee_ledger (school_id, student_id, entry_date, description, charge_amount, payment_amount, balance_before, balance_after, fee_head, installment_number, academic_year, session, payment_method, receipt_number, collected_by, is_reversal)
        VALUES (?, ?, CURDATE(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)
    ");
    $chargeAmount = 0;  // Payment is not a charge
    $paymentStmt->execute([$schoolId, $studentId, $remarks, $chargeAmount, $amount, $balanceBefore, $balanceAfter, $feeHead, $installmentId > 0 ? (int)$installmentId : NULL, '2024-25', '2024', $paymentMethod, $receiptNumber, $collectedBy]);
    $ledgerId = $pdo->lastInsertId();
    
    // 4. Check if installment is now paid
    if ($installmentId > 0) {
        $checkStmt = $pdo->prepare("SELECT amount_paid, original_amount, status FROM fee_installments WHERE id = ? AND school_id = ?");
        $checkStmt->execute([$installmentId, $schoolId]);
        $inst = $checkStmt->fetch();
        
        $newStatus = 'Unpaid';
        if ($inst['amount_paid'] >= $inst['original_amount']) {
            $newStatus = 'Paid';
        } elseif ($inst['amount_paid'] > 0) {
            $newStatus = 'Partially Paid';
        }
        
        $statusStmt = $pdo->prepare("UPDATE fee_installments SET status = ?, updated_at = NOW() WHERE id = ? AND school_id = ?");
        $statusStmt->execute([$newStatus, $installmentId, $schoolId]);
    }
    
    // 5. Check for overdue and apply late fees if needed
    // Due date check
    $dueCheckStmt = $pdo->prepare("SELECT due_date FROM fee_installments WHERE id = ? AND school_id = ?");
    $dueCheckStmt->execute([$installmentId, $schoolId]);
    $dueRow = $dueCheckStmt->fetch();
    
    if ($dueRow && $dueRow['due_date'] && strtotime($dueRow['due_date']) < time() && $inst['status'] !== 'Paid') {
        // Installment is overdue - check if late fee already applied
        $lateCheckStmt = $pdo->prepare("SELECT id FROM late_fee_applications WHERE installment_id = ? AND school_id = ? AND is_applied = 1");
        $lateCheckStmt->execute([$installmentId, $schoolId]);
        if (!$lateCheckStmt->fetch()) {
            // Apply late fee
            $lateFeeType = 'fixed'; // default
            $lateFeeAmount = 100.00; // default fixed amount - in production, would come from fee_structures
            $daysOverdue = floor((time() - strtotime($dueRow['due_date'])) / 86400);
            
            $lateStmt = $pdo->prepare("
                INSERT INTO late_fee_applications (school_id, student_id, installment_id, academic_year, late_fee_type, late_fee_amount, days_overdue, is_applied)
                VALUES (?, ?, ?, '2024-25', ?, ?, ?, 1)
            ");
            $lateStmt->execute([$schoolId, $studentId, $installmentId, $lateFeeType, $lateFeeAmount, $daysOverdue]);
            
            // Update installment to overdue status and add late fee to amount_paid
            $pdo->prepare("UPDATE fee_installments SET amount_paid = amount_paid + ?, status = 'Overdue', updated_at = NOW() WHERE id = ? AND school_id = ?")
                ->execute([$lateFeeAmount, $installmentId, $schoolId]);
            
            // Record late fee in ledger
            $pdo->prepare("
                INSERT INTO fee_ledger (school_id, student_id, entry_date, description, charge_amount, payment_amount, balance_before, balance_after, fee_head, installment_number, academic_year, session, payment_method, receipt_number, collected_by, is_reversal)
                VALUES (?, ?, CURDATE(), 'Late Fee Application', ?, ?, ?, ?, ?, ?, '2024-25', '2024', 'fixed', '', 0, 0)
            ")->execute([$schoolId, $studentId, $lateFeeAmount, $lateFeeAmount, $lateFeeAmount, (int)$installmentId]);
        }
    }
    
    $pdo->commit();
    echo "<div class='alert alert-success'>Payment recorded successfully!</div>";
    echo "<p><strong>Receipt:</strong> $receiptNumber</p>";
    echo "<p><strong>Amount:</strong> ₹" . number_format($amount, 2) . "</p>";
    echo "<p><strong>Method:</strong> " . ucfirst($paymentMethod) . "</p>";
    echo "<p><strong>Recorded By:</strong> " . ($_SESSION['full_name'] ?: 'Staff') . "</p>";
    echo "<hr>";
    echo "<a href='student-fees.php?student=$studentId' class='btn btn-primary'>View Student Fees</a>";
    
} catch (Exception $e) {
    $pdo->rollBack();
    echo "<div class='alert alert-danger'>Error recording payment: " . e($e->getMessage()) . "</div>";
}
?>