<?php
/**
 * Create / reset the five friend-demo accounts.
 *
 * CLI only. Refuses to run outside an isolated, allow-listed demo/test database.
 *
 * Usage (PowerShell example):
 *   $env:APP_ENV='demo'
 *   $env:DB_HOST='127.0.0.1'; $env:DB_USER='root'; $env:DB_PASS=''
 *   $env:DB_NAME='edusphere_demo'; $env:DB_NAME_TEST='edusphere_demo'
 *   $env:FIXTURE_DB_ALLOWLIST='edusphere_demo'
 *   php database/create_demo_accounts.php
 *   php database/create_demo_accounts.php --reset
 *
 * The script only ever touches records identified by the demo school code and
 * the demo e-mail domain below. It never deletes or modifies real data.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

define('DEMO_SCHOOL_CODE', 'FRIENDDMO');
define('DEMO_SCHOOL_SUBDOMAIN', 'friend-demo');
define('DEMO_EMAIL_DOMAIN', 'friend-demo.example');
define('DEMO_SCHOOL_NAME', 'Sunrise Demo Academy');

$reset = in_array('--reset', $argv ?? [], true);

require_once __DIR__ . '/../config/db.php';

function demo_fail(string $message): void
{
    fwrite(STDERR, "[REFUSED] {$message}\n");
    exit(1);
}

function demo_random_password(): string
{
    $upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
    $lower = 'abcdefghijkmnopqrstuvwxyz';
    $digits = '23456789';
    $symbols = '!@#$%&*?';
    $all = $upper . $lower . $digits . $symbols;
    $pick = static function (string $set): string {
        return $set[random_int(0, strlen($set) - 1)];
    };
    $chars = ['Demo', $pick($upper), $pick($lower), $pick($digits), $pick($symbols)];
    for ($i = 0; $i < 12; $i++) {
        $chars[] = $pick($all);
    }
    $password = implode('', $chars);
    // Shuffle everything after the readable prefix.
    $tail = str_split(substr($password, 4));
    for ($i = count($tail) - 1; $i > 0; $i--) {
        $j = random_int(0, $i);
        [$tail[$i], $tail[$j]] = [$tail[$j], $tail[$i]];
    }
    return 'Demo' . implode('', $tail);
}

// ---------------------------------------------------------------- Safety checks
if (!in_array(APP_ENV, ['demo', 'test'], true)) {
    demo_fail('APP_ENV must be "demo" (or "test" for local verification); current: ' . APP_ENV);
}
if (!in_array(strtolower((string)DB_HOST), ['127.0.0.1', 'localhost', '::1'], true)) {
    demo_fail('Refusing to run against a non-loopback database host: ' . DB_HOST);
}
if (preg_match('/prod|live|production/i', (string)DB_NAME)) {
    demo_fail('Refusing to run against a production-looking database: ' . DB_NAME);
}
$allowlist = array_filter(array_map('trim', explode(',', (string)(
    getenv('FIXTURE_DB_ALLOWLIST') ?: getenv('DB_NAME_TEST') ?: ''
))));
if ($allowlist && !in_array(DB_NAME, $allowlist, true)) {
    demo_fail('Database "' . DB_NAME . '" is not in the allowlist (' . implode(',', $allowlist) . ').');
}

// ---------------------------------------------------------------- Demo records
$demoSchool = $pdo->prepare("SELECT id FROM schools WHERE school_code = ? LIMIT 1");
$demoSchool->execute([DEMO_SCHOOL_CODE]);
$schoolId = $demoSchool->fetchColumn();

$demoEmails = [];
foreach (['superadmin', 'schooladmin', 'teacher', 'student', 'parent'] as $key) {
    $demoEmails[] = 'demo.' . $key . '@' . DEMO_EMAIL_DOMAIN;
}

if ($reset) {
    $pdo->beginTransaction();
    try {
        if ($schoolId) {
            // Only the demo school's own records are touched.
            $pdo->prepare("DELETE ps FROM parent_student ps JOIN students st ON st.id = ps.student_id WHERE st.school_id = ?")
                ->execute([$schoolId]);
            $pdo->prepare("DELETE FROM students WHERE school_id = ?")->execute([$schoolId]);
            $pdo->prepare("DELETE FROM school_settings WHERE school_id = ?")->execute([$schoolId]);
            $pdo->prepare("DELETE FROM school_subscriptions WHERE school_id = ?")->execute([$schoolId]);
        }
        $in = implode(',', array_fill(0, count($demoEmails), '?'));
        $pdo->prepare("DELETE FROM users WHERE email IN ($in)")->execute($demoEmails);
        if ($schoolId) {
            $pdo->prepare("DELETE FROM schools WHERE id = ? AND school_code = ?")->execute([$schoolId, DEMO_SCHOOL_CODE]);
        }
        $pdo->commit();
        echo "[RESET] Demo records for school " . DEMO_SCHOOL_CODE . " removed.\n";
    } catch (Throwable $e) {
        $pdo->rollBack();
        demo_fail('Reset failed: ' . $e->getMessage());
    }
    $schoolId = false;
}

$pdo->beginTransaction();
try {
    // School
    if (!$schoolId) {
        $ins = $pdo->prepare("INSERT INTO schools (school_name, school_code, subdomain, school_email, school_phone, school_address, owner_name, status, plan, subscription_plan, is_active)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'active', 'pro', 'premium', 1)");
        $ins->execute([
            DEMO_SCHOOL_NAME,
            DEMO_SCHOOL_CODE,
            DEMO_SCHOOL_SUBDOMAIN,
            'demo.school@' . DEMO_EMAIL_DOMAIN,
            '+00 000 0000000',
            '1 Demo Avenue, Fictional City',
            'Demo Owner',
        ]);
        $schoolId = (int)$pdo->lastInsertId();
    }

    $pdo->prepare("INSERT INTO school_settings (school_id, public_page_title, public_page_description, allow_parent_auto_login, session_timeout_minutes)
        VALUES (?, ?, ?, 0, 30)
        ON DUPLICATE KEY UPDATE public_page_title = VALUES(public_page_title), public_page_description = VALUES(public_page_description), allow_parent_auto_login = 0")
        ->execute([
            $schoolId,
            DEMO_SCHOOL_NAME . ' — Demo Portal',
            'Synthetic demo school. Every record is fictional.',
        ]);

    // Users
    $accounts = [
        'superadmin' => ['Demo Super Admin', 'super_admin', null],
        'schooladmin' => ['Demo School Admin', 'school_admin', $schoolId],
        'teacher' => ['Demo Teacher', 'teacher', $schoolId],
        'student' => ['Demo Student', 'student', $schoolId],
        'parent' => ['Demo Parent', 'parent', $schoolId],
    ];
    $credentials = [];
    foreach ($accounts as $key => [$name, $role, $sid]) {
        $email = 'demo.' . $key . '@' . DEMO_EMAIL_DOMAIN;
        $password = demo_random_password();
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $userId = $stmt->fetchColumn();
        if ($userId) {
            $pdo->prepare("UPDATE users SET full_name = ?, password = ?, role = ?, is_active = 1, must_change_password = 0, school_id = ? WHERE id = ?")
                ->execute([$name, $hash, $role, $sid, $userId]);
            $userId = (int)$userId;
        } else {
            $pdo->prepare("INSERT INTO users (full_name, email, password, role, is_active, must_change_password, school_id) VALUES (?, ?, ?, ?, 1, 0, ?)")
                ->execute([$name, $email, $hash, $role, $sid]);
            $userId = (int)$pdo->lastInsertId();
        }
        $credentials[$key] = ['email' => $email, 'password' => $password, 'role' => $role, 'user_id' => $userId];
    }

    // Student profile linked to the demo student user
    $studentUserId = $credentials['student']['user_id'];
    $stmt = $pdo->prepare("SELECT id FROM students WHERE user_id = ? LIMIT 1");
    $stmt->execute([$studentUserId]);
    $studentId = $stmt->fetchColumn();
    if ($studentId) {
        $pdo->prepare("UPDATE students SET school_id = ?, full_name = ?, email = ?, status = 'Active' WHERE id = ?")
            ->execute([$schoolId, 'Demo Student', $credentials['student']['email'], $studentId]);
        $studentId = (int)$studentId;
    } else {
        $pdo->prepare("INSERT INTO students (user_id, school_id, student_number, full_name, email, enrollment_date, status) VALUES (?, ?, ?, ?, ?, CURDATE(), 'Active')")
            ->execute([$studentUserId, $schoolId, 'DEMO-STU-001', 'Demo Student', $credentials['student']['email']]);
        $studentId = (int)$pdo->lastInsertId();
    }

    // Parent ↔ student link
    $parentUserId = $credentials['parent']['user_id'];
    $pdo->prepare("INSERT INTO parent_student (school_id, parent_id, student_id, relationship, is_primary) VALUES (?, ?, ?, 'Parent', 1)
        ON DUPLICATE KEY UPDATE relationship = 'Parent', is_primary = 1")
        ->execute([$schoolId, $parentUserId, $studentId]);

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    demo_fail('Provisioning failed: ' . $e->getMessage());
}

// ---------------------------------------------------------------- Credentials artifact
$dir = __DIR__ . '/../storage/demo';
if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
    demo_fail('Could not create ' . $dir);
}
$file = $dir . '/demo_credentials.txt';
$lines = [
    'FRIEND DEMO CREDENTIALS — ' . date('Y-m-d H:i:s'),
    'Database: ' . DB_NAME . ' @ ' . DB_HOST,
    'School: ' . DEMO_SCHOOL_NAME . ' (' . DEMO_SCHOOL_CODE . ')',
    'SECURITY: do not commit this file or share it publicly.',
    '',
];
foreach ($credentials as $key => $c) {
    $lines[] = sprintf("%-14s %-38s %s", $c['role'], $c['email'], $c['password']);
}
file_put_contents($file, implode(PHP_EOL, $lines) . PHP_EOL);
@chmod($file, 0600);

echo "Demo accounts provisioned for school " . DEMO_SCHOOL_CODE . " (id {$schoolId}).\n";
foreach ($credentials as $c) {
    echo sprintf("  %-14s %s\n", $c['role'], $c['email']);
}
echo "Passwords written to: storage/demo/demo_credentials.txt (gitignored).\n";
echo "Re-run with --reset to rotate passwords and reset the demo data.\n";
