<?php
/**
 * Single-use auto-login endpoint.
 * URL: /auth/auto_login.php?token=<64 hex chars>
 *
 * The token is validated against a SHA-256 hash stored in user_redis_cache,
 * expires after 7 days and is invalidated on first use.
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/tenant.php';
require_once __DIR__ . '/../includes/saas.php';
startSecureSession();
require_once __DIR__ . '/../config/db.php';

$token = $_GET['token'] ?? '';

// Rate limiting for auto-login attempts
if (!isset($_SESSION['auto_login_attempts'])) {
    $_SESSION['auto_login_attempts'] = 0;
}
$_SESSION['auto_login_attempts']++;
if ($_SESSION['auto_login_attempts'] > 5) {
    header('Location: login.php?error=' . urlencode('Too many auto-login attempts. Please sign in.'));
    exit;
}

// --- Validate token format (must be 64 hex chars = 256-bit hash) ---
if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
    header('Location: login.php?error=' . urlencode('Invalid auto-login token format.'));
    exit;
}

// --- Consume token with atomic race-safe operation ---
$hash = hash('sha256', $token);
$versionColumn = dbTableHasColumn($pdo, 'users', 'session_version') ? ', u.session_version' : '';
$schoolContext = saas_bootstrap_school_context($pdo);
$pdo->beginTransaction();
try {
    $st = $pdo->prepare("
        SELECT c.user_id, u.is_active, u.must_change_password, u.school_id, u.role, u.email, u.full_name{$versionColumn}
        FROM user_redis_cache c
        JOIN users u ON u.id = c.user_id
        WHERE c.token_hash = ?
        AND c.token_expires_at > NOW()
        FOR UPDATE
    ");
    $st->execute([$hash]);
    $row = $st->fetch();
    if (!$row) {
        $pdo->rollBack();
        header('Location: login.php?error=' . urlencode('This auto-login link is invalid or has expired. Please sign in.'));
        exit;
    }

    if (!($row['is_active'] ?? 1)) {
        $pdo->rollBack();
        header('Location: login.php?error=' . urlencode('This account has been deactivated. Please contact administrator.'));
        exit;
    }

    $schoolId = $row['school_id'] !== null ? (int)$row['school_id'] : null;
    if ($schoolContext && !isPlatformOperator((string)$row['role'], $schoolId)
        && $schoolId !== (int)$schoolContext['id']) {
        $pdo->rollBack();
        header('Location: login.php?error=' . urlencode('This account belongs to a different school portal.'));
        exit;
    }
    if (in_array((string)$row['role'], tenant_scoped_roles(), true) && $schoolId === null) {
        $pdo->rollBack();
        header('Location: login.php?error=' . urlencode('This school portal is not available right now.'));
        exit;
    }
    if ($schoolId !== null) {
        $school = school_by_id($pdo, $schoolId);
        if (!$school || !saas_school_is_accessible($school)) {
            $pdo->rollBack();
            header('Location: login.php?error=' . urlencode('This school portal is not available right now.'));
            exit;
        }
        if ($row['role'] === 'parent') {
            $setting = $pdo->prepare("SELECT allow_parent_auto_login FROM school_settings WHERE school_id = ?");
            $setting->execute([$schoolId]);
            if ((int)$setting->fetchColumn() !== 1) {
                $pdo->rollBack();
                header('Location: login.php?error=' . urlencode('Auto-login is disabled for this school. Please sign in.'));
                exit;
            }
        }
    }

    $pdo->prepare("UPDATE user_redis_cache SET token_hash = NULL, token_expires_at = NULL WHERE user_id = ?")
        ->execute([(int)$row['user_id']]);
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    header('Location: login.php?error=' . urlencode('Auto-login service temporarily unavailable.'));
    exit;
}

if (!session_regenerate_id(true)) {
    header('Location: login.php?error=' . urlencode('Unable to create a secure session. Please sign in.'));
    exit;
}
$_SESSION = auto_login_session_data($row);

$pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([(int)$row['user_id']]);
tenant_log($pdo, 'auto_login', 'user', (int)$row['user_id'], 'Signed in with a single-use auto-login token');

header('Location: ' . getBasePath() . tenant_home_for_role($row['role']) . '?success=' . urlencode('Welcome back, ' . $row['full_name'] . '!'));
exit;
