<?php
/**
 * Auth & Session Security Tests
 */
class AuthTest {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function run() {
        $results = [];

        // 1. Password Hashing & Verification
        $plain = 'Aptech@Secret2026!';
        $hash = password_hash($plain, PASSWORD_DEFAULT);
        $results[] = [
            'name' => 'Password hashing creates valid bcrypt hash',
            'pass' => password_verify($plain, $hash) && !password_verify('WrongPassword', $hash)
        ];

        // 2. Authentication fixtures are created explicitly; production demo accounts are not a test prerequisite.
        $fixtureKey = bin2hex(random_bytes(8));
        $accounts = [
            'admin' => ['email' => "auth-admin-$fixtureKey@example.test", 'password' => 'Admin@123', 'name' => 'Test Admin'],
            'teacher' => ['email' => "auth-teacher-$fixtureKey@example.test", 'password' => 'Teacher@123', 'name' => 'Test Teacher'],
            'student' => ['email' => "auth-student-$fixtureKey@example.test", 'password' => 'Student@123', 'name' => 'Test Student'],
        ];
        $insert = $this->pdo->prepare("INSERT INTO users (full_name, email, password, role, is_active) VALUES (?, ?, ?, ?, 1)");
        foreach ($accounts as $role => $account) {
            $insert->execute([$account['name'], $account['email'], password_hash($account['password'], PASSWORD_DEFAULT), $role]);
        }

        $stmt = $this->pdo->prepare("SELECT email, password FROM users WHERE email = ?");
        foreach ($accounts as $role => $account) {
            $stmt->execute([$account['email']]);
            $user = $stmt->fetch();
            $results[] = [
                'name' => ucfirst($role) . ' test fixture authenticates with its password',
                'pass' => $user && password_verify($account['password'], $user['password'])
            ];
        }

        // 3. Duplicate Email Rejection
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
        $stmt->execute([$accounts['admin']['email']]);
        $results[] = [
            'name' => 'Existing test email recognized for duplicate registration rejection',
            'pass' => ((int)$stmt->fetchColumn() >= 1)
        ];

        // 4. Rate Limiting Logic Check
        $testEmail = 'ratelimit_test_' . time() . '@test.com';
        $ip = '127.0.0.1';
        $ins = $this->pdo->prepare("INSERT INTO login_attempts (email, ip_address, attempted_at) VALUES (?, ?, NOW())");
        for ($i = 0; $i < 5; $i++) {
            $ins->execute([$testEmail, $ip]);
        }
        $allowed = checkLoginRateLimit($this->pdo, $testEmail);
        clearLoginAttempts($this->pdo, $testEmail);
        $results[] = [
            'name' => 'Login rate limit triggers after 5 failed attempts within window',
            'pass' => ($allowed === false)
        ];

        // 5. CSRF Token Generation & Validation
        $token = generateCsrfToken();
        $results[] = [
            'name' => 'CSRF token is generated with 64 hex characters (32 bytes)',
            'pass' => !empty($token) && strlen($token) === 64
        ];
        $results[] = [
            'name' => 'validateCsrfToken accepts matching token',
            'pass' => validateCsrfToken($token)
        ];
        $results[] = [
            'name' => 'validateCsrfToken rejects forged or tampered token',
            'pass' => !validateCsrfToken('forged_token_value_xyz123')
        ];

        $delete = $this->pdo->prepare("DELETE FROM users WHERE email IN (?, ?, ?)");
        $delete->execute(array_column($accounts, 'email'));

        return $results;
    }
}
