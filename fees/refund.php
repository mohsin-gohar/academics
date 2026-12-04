<?php
/**
 * Process a partial or full refund against one recorded payment.
 */
$page_title = 'Refund Payment';
require_once __DIR__ . '/../includes/header.php';
requireSchoolManagement();

$schoolId = (int)(currentSchoolId() ?? 0);
$paymentId = (int)($_GET['payment_id'] ?? $_POST['payment_id'] ?? 0);
if ($schoolId <= 0 || $paymentId <= 0) {
    header('Location: invoices.php');
    exit;
}

$stmt = $pdo->prepare(
    "SELECT p.*, i.invoice_number, i.title AS invoice_title, i.amount AS invoice_amount,
            i.status AS invoice_status, i.due_date, i.id AS invoice_id,
            s.full_name AS student_name, s.student_number
     FROM payments p
     JOIN invoices i ON i.id = p.invoice_id AND i.school_id = p.school_id
     JOIN students s ON s.id = i.student_id AND s.school_id = i.school_id
     WHERE p.id = ? AND p.school_id = ? LIMIT 1"
);
$stmt->execute([$paymentId, $schoolId]);
$payment = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$payment || $payment['invoice_status'] === 'cancelled') {
    http_response_code(404);
    exit('Refundable payment not found.');
}

$alreadyRefunded = getPaymentRefundTotal($pdo, $schoolId, $paymentId);
$refundable = max(0, (float)$payment['amount'] - $alreadyRefunded);
if ($refundable <= 0.005) {
    setFlashMessage('error', 'This payment has already been fully refunded.');
    header('Location: invoice_view.php?id=' . (int)$payment['invoice_id']);
    exit;
}

$errors = [];
$old = [
    'amount' => number_format($refundable, 2, '.', ''),
    'refund_date' => date('Y-m-d'),
    'method' => (string)($payment['method'] ?? 'cash'),
    'reason' => '',
];
$requestKey = bin2hex(random_bytes(32));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $requestKey = trim((string)($_POST['request_key'] ?? ''));
    foreach (array_keys($old) as $key) {
        if (isset($_POST[$key])) $old[$key] = trim((string)$_POST[$key]);
    }
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid form token.';
    } elseif (!preg_match('/^[a-f0-9]{64}$/', $requestKey)) {
        $errors[] = 'Invalid refund request token. Reload the form and try again.';
    } elseif (!is_numeric($old['amount']) || (float)$old['amount'] <= 0) {
        $errors[] = 'Refund amount must be positive.';
    } elseif ($old['reason'] === '') {
        $errors[] = 'Refund reason is required.';
    } else {
        $ok = recordRefund(
            $pdo,
            $schoolId,
            $paymentId,
            (float)$old['amount'],
            $old['refund_date'],
            $old['method'] !== '' ? $old['method'] : null,
            $old['reason'],
            (int)($_SESSION['user_id'] ?? 0),
            $requestKey
        );
        if ($ok) {
            setFlashMessage('success', 'Refund recorded successfully.');
            header('Location: invoice_view.php?id=' . (int)$payment['invoice_id']);
            exit;
        }
        $errors[] = 'Refund could not be recorded. Check the date, amount, and remaining refundable balance.';
    }
}
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h2 class="page-title mb-1"><i class="fas fa-undo me-2 text-warning"></i>Refund Payment</h2>
        <p class="text-muted mb-0 small"><?php echo e($payment['invoice_number']); ?> · <?php echo e($payment['student_name']); ?> · Original payment <?php echo number_format((float)$payment['amount'], 2); ?></p>
    </div>
    <a href="invoice_view.php?id=<?php echo (int)$payment['invoice_id']; ?>" class="btn btn-outline-secondary btn-sm">Back to invoice</a>
</div>
<?php if ($errors): ?>
    <div class="alert alert-danger"><?php foreach ($errors as $error): ?><div><?php echo e($error); ?></div><?php endforeach; ?></div>
<?php endif; ?>
<div class="card border-0 shadow-sm" style="max-width:680px;">
    <div class="card-body">
        <div class="row g-3 mb-3">
            <div class="col-6"><div class="text-muted small">Already Refunded</div><div class="fw-semibold text-danger"><?php echo number_format($alreadyRefunded, 2); ?></div></div>
            <div class="col-6"><div class="text-muted small">Remaining Refundable</div><div class="fw-semibold"><?php echo number_format($refundable, 2); ?></div></div>
        </div>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
            <input type="hidden" name="payment_id" value="<?php echo $paymentId; ?>">
            <input type="hidden" name="request_key" value="<?php echo e($requestKey); ?>">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Refund Amount</label>
                    <input type="number" step="0.01" min="0.01" max="<?php echo number_format($refundable, 2, '.', ''); ?>" name="amount" class="form-control" value="<?php echo e($old['amount']); ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Refund Date</label>
                    <input type="date" name="refund_date" class="form-control" max="<?php echo e(date('Y-m-d')); ?>" value="<?php echo e($old['refund_date']); ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Refund Method</label>
                    <select name="method" class="form-select">
                        <?php foreach (['cash' => 'Cash', 'bank' => 'Bank Transfer', 'card' => 'Card', 'online' => 'Online', 'cheque' => 'Cheque'] as $key => $label): ?>
                            <option value="<?php echo e($key); ?>" <?php echo $old['method'] === $key ? 'selected' : ''; ?>><?php echo e($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Reason</label>
                    <textarea name="reason" class="form-control" maxlength="500" rows="3" required><?php echo e($old['reason']); ?></textarea>
                </div>
            </div>
            <div class="d-flex justify-content-end mt-4">
                <button type="submit" class="btn btn-warning"><i class="fas fa-undo me-2"></i>Confirm Refund</button>
            </div>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
