<?php
/**
 * Single-use auto-login endpoint.
 * URL: /auth/auto_login.php?token=<64 hex chars>
 *
 * The token is validated against a SHA-256 hash stored in user_redis_cache,
 * expires after 7 days and is invalidated on first use. Token consumption and
 * session establishment live in includes/tenant.php so the flow is testable
 * and always pins the authoritative users.session_version into the session.
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/tenant.php';
require_once __DIR__ . '/../includes/saas.php';
startSecureSession();
require_once __DIR__ . '/../config/db.php';

$token = $_GET['token'] ?? '';

// Rate limiting for auto-login attempts (per session).
if (!isset($_SESSION['auto_login_attempts'])) {
    $_SESSION['auto_login_attempts'] = 0;
}
$_SESSION['auto_login_attempts']++;
if ($_SESSION['auto_login_attempts'] > 5) {
    header('Location: login.php?error=' . urlencode('Too many auto-login attempts. Please sign in.'));
    exit;
}

// --- Validate token format (must be 64 hex chars = 256-bit token) ---
if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
    header('Location: login.php?error=' . urlencode('Invalid auto-login token format.'));
    exit;
}

// --- Consume atomically (row lock, expiry, account/school status, single use) ---
$row = consume_auto_login_token($pdo, $token);
if (!$row) {
    header('Location: login.php?error=' . urlencode('This auto-login link is invalid or has expired. Please sign in.'));
    exit;
}

// --- Establish the authenticated session from the authoritative row ---
establish_auto_login_session($row);

$pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([(int)$row['user_id']]);
tenant_log($pdo, 'auto_login', 'user', (int)$row['user_id'], 'Signed in with a single-use auto-login token');

header('Location: ' . getBasePath() . tenant_home_for_role($row['role']) . '?success=' . urlencode('Welcome back, ' . $row['full_name'] . '!'));
exit;
