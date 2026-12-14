<?php
/**
 * Email verification (S7) — activates self-registered school administrators.
 * GET  ?token=...  : consumes the single-use token and activates the account.
 * POST             : resends the verification link for an unverified account.
 * The raw token is never displayed, logged, or echoed back.
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/tenant.php';
require_once __DIR__ . '/../includes/saas.php';
startSecureSession();
require_once __DIR__ . '/../config/db.php';

if (isLoggedIn()) {
    header('Location: ../dashboard.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid or expired form token. Please try again.';
    } else {
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (rate_limit_exceeded($pdo, 'email_verify_resend', ($_SERVER['REMOTE_ADDR'] ?? 'unknown') . ':' . $email, 3, 3600)) {
            $error = 'Too many verification requests. Please try again later.';
        } else {
            // Generic response either way: no account enumeration.
            $token = createEmailVerificationToken($pdo, $email);
            if ($token !== null && sendEmailVerificationEmail($email, $token)) {
                $success = 'If that address belongs to an unverified account, a new verification link has been sent.';
            } else {
                $success = 'If that address belongs to an unverified account, a new verification link has been sent.';
            }
        }
    }
} else {
    $raw = (string)($_GET['token'] ?? '');
    if ($raw !== '') {
        if (consumeEmailVerificationToken($pdo, $raw)) {
            header('Location: login.php?success=' . urlencode('Email verified! Your account is active. Please sign in.'));
            exit;
        }
        $error = 'This verification link is invalid or has expired. You can request a new link below.';
    }
}

$page_title = 'Verify Your Email';
require_once __DIR__ . '/../includes/header.php';
?>
<section class="auth-section">
    <div class="container">
        <div class="auth-card" style="max-width: 520px; margin: 3rem auto;">
            <h1 class="auth-title">Verify Your Email</h1>
            <?php if ($error !== ''): ?>
                <div class="alert alert-danger"><?php echo e($error); ?></div>
            <?php endif; ?>
            <?php if ($success !== ''): ?>
                <div class="alert alert-success"><?php echo e($success); ?></div>
            <?php endif; ?>
            <p class="text-muted">Enter the administrator email you registered with and we will send a new verification link.</p>
            <form method="post" action="verify_email.php">
                <input type="hidden" name="csrf_token" value="<?php echo e(generateCsrfToken()); ?>">
                <div class="mb-3">
                    <label for="email" class="form-label">Administrator email</label>
                    <input type="email" class="form-control" id="email" name="email" required
                           maxlength="150" value="<?php echo e($_POST['email'] ?? ''); ?>">
                </div>
                <button type="submit" class="btn btn-primary w-100">Send verification link</button>
            </form>
            <p class="mt-3 mb-0 text-center">
                <a href="login.php">Back to sign in</a>
            </p>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
