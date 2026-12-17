<?php
/**
 * Worker used by the two-process payment refund concurrency regression.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';

$schoolId = (int)($argv[1] ?? 0);
$paymentId = (int)($argv[2] ?? 0);
$amount = (float)($argv[3] ?? 0);
$actorId = (int)($argv[4] ?? 0);
$requestKey = (string)($argv[5] ?? '');
$delayMs = max(0, min(2000, (int)($argv[6] ?? 0)));
if ($delayMs > 0) {
    usleep($delayMs * 1000);
}

$ok = recordRefund(
    $pdo,
    $schoolId,
    $paymentId,
    $amount,
    date('Y-m-d'),
    'cash',
    'Concurrent refund regression',
    $actorId > 0 ? $actorId : null,
    $requestKey
);

echo $ok ? "REFUND_OK\n" : "REFUND_REJECTED\n";
exit($ok ? 0 : 1);
