<?php
/**
 * Email verification & registration hardening regression tests (B14/S7).
 *
 * Covers: self-registered admin accounts start inactive, the single-use
 * verification token activates them, tokens cannot be reused, verified
 * accounts cannot receive new tokens, and the per-IP registration quota
 * is enforced by the shared rate limiter.
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/saas.php';

class EmailVerificationTest
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    private function check(string $name, bool $pass, string $detail = ''): array
    {
        return ['name' => $name . ($detail !== '' ? " [$detail]" : ''), 'pass' => $pass];
    }

    private function registerSchool(string $suffix): array
    {
        return saas_register_school($this->pdo, [
            'school_name' => 'Verify School ' . $suffix,
            'subdomain'   => 'verify-' . strtolower($suffix),
            'full_name'   => 'Admin ' . $suffix,
            'email'       => 'admin-' . strtolower($suffix) . '@example.com',
            'phone'       => '',
            'address'     => '',
            'password'    => 'Str0ngPass1',
            'plan'        => 'pro',
        ]);
    }

    private function userByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function run(): array
    {
        $results = [];

        // 1. Registered admin starts inactive.
        try {
            $result = $this->registerSchool('One');
            $admin = $this->userByEmail('admin-one@example.com');
            $results[] = $this->check(
                'Registered admin account starts inactive',
                isset($result['school_id']) && $admin !== null && (int)$admin['is_active'] === 0
            );
        } catch (Throwable $e) {
            $results[] = $this->check('Registered admin account starts inactive', false, $e->getMessage());
            return $results;
        }

        // 2. Token is created and single-use: consumption activates the account.
        $token = createEmailVerificationToken($this->pdo, 'admin-one@example.com');
        $results[] = $this->check('Verification token is issued for unverified account', is_string($token) && strlen($token) === 64);

        $results[] = $this->check('Token consumption activates the account', consumeEmailVerificationToken($this->pdo, (string)$token));
        $activated = $this->userByEmail('admin-one@example.com');
        $results[] = $this->check(
            'Activated account is active and marked verified',
            $activated !== null && (int)$activated['is_active'] === 1 && $activated['email_verified_at'] !== null
        );

        // 3. The same token cannot be used twice.
        $results[] = $this->check('Token reuse is rejected', consumeEmailVerificationToken($this->pdo, (string)$token) === false);

        // 4. Verified accounts cannot receive further verification tokens.
        $results[] = $this->check(
            'Verified account receives no new token',
            createEmailVerificationToken($this->pdo, 'admin-one@example.com') === null
        );

        // 5. Malformed tokens are rejected.
        $results[] = $this->check('Malformed token is rejected', consumeEmailVerificationToken($this->pdo, 'not-a-token') === false);

        // 6. Unknown accounts cannot receive tokens.
        $results[] = $this->check(
            'Unknown account receives no token',
            createEmailVerificationToken($this->pdo, 'ghost@example.com') === null
        );

        // 7. A second school's registration also starts inactive and can be
        //    verified with its own token.
        try {
            $this->registerSchool('Two');
            $token2 = createEmailVerificationToken($this->pdo, 'admin-two@example.com');
            $ok = is_string($token2) && consumeEmailVerificationToken($this->pdo, $token2);
            $two = $this->userByEmail('admin-two@example.com');
            $results[] = $this->check(
                'Independent registration verifies independently',
                $ok && $two !== null && (int)$two['is_active'] === 1
            );
        } catch (Throwable $e) {
            $results[] = $this->check('Independent registration verifies independently', false, $e->getMessage());
        }

        // 8. Per-IP registration quota: 6 allowed, 7th denied (rate limiter).
        try {
            $bucket = 'school_register_test_' . bin2hex(random_bytes(4));
            $ip = 'test-ip-' . bin2hex(random_bytes(4));
            $deniedAfter = null;
            for ($i = 1; $i <= 7; $i++) {
                if (rate_limit_exceeded($this->pdo, $bucket, $ip, 6, 3600)) {
                    $deniedAfter = $i;
                    break;
                }
            }
            $results[] = $this->check('Registration quota denies the 7th attempt per IP', $deniedAfter === 7);
        } catch (Throwable $e) {
            $results[] = $this->check('Registration quota denies the 7th attempt per IP', false, $e->getMessage());
        }

        // Cleanup rows created here so the suite is repeatable.
        try {
            $this->pdo->prepare("DELETE FROM users WHERE email LIKE 'admin-%@example.com'")->execute();
            $this->pdo->prepare("DELETE FROM schools WHERE subdomain LIKE 'verify-%'")->execute();
            $this->pdo->prepare("DELETE FROM email_verifications WHERE email LIKE 'admin-%@example.com'")->execute();
        } catch (Throwable $e) {
            // non-fatal
        }

        return $results;
    }
}
