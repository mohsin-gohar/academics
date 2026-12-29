<?php
/**
 * Comprehensive Automated Page Execution & QA Suite
 * Tests rendering of EVERY single page with simulated Admin, Teacher, and Student sessions.
 */
if (PHP_SAPI !== 'cli' || !in_array(strtolower((string)getenv('APP_ENV')), ['test', 'testing'], true)) {
    fwrite(STDERR, "Refusing to run page QA outside an isolated test environment.\n");
    exit(1);
}
require_once __DIR__ . '/qa_runtime_credentials.php';
try { requireIsolatedQaFixture(); } catch (RuntimeException $e) { fwrite(STDERR, $e->getMessage().PHP_EOL); exit(1); }
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$pages = [
    'index.php',
    'public_events.php',
    'contact.php',
    'dashboard.php',
    'students/index.php',
    'students/create.php',
    'students/show.php?id=1',
    'students/edit.php?id=1',
    'courses/index.php',
    'courses/create.php',
    'courses/show.php?id=1',
    'courses/edit.php?id=1',
    'tasks/index.php',
    'tasks/create.php',
    'tasks/edit.php?id=1',
    'events/index.php',
    'events/create.php',
    'reports/index.php',
    'admin/emergency_alert.php',
    'admin/users.php',
    'admin/activity_log.php',
    'admin/settings.php',
    'errors/403.php',
    'errors/404.php',
    'errors/500.php',
    'dashboard/principal.php',
    'dashboard/accountant.php',
    'dashboard/hr-manager.php',
    'dashboard/librarian.php',
    'dashboard/transport-manager.php',
    'principal/index.php',
    'accountant/index.php',
    'hr/index.php',
    'hr/leave.php',
    'hr/payroll.php',
    'library/index.php',
    'transport/index.php',
];

$roles = [
    'admin' => array_combine(['email','password'], qaFixtureCredentials('ADMIN')),
    'teacher' => array_combine(['email','password'], qaFixtureCredentials('TEACHER')),
    'student' => array_combine(['email','password'], qaFixtureCredentials('STUDENT')),
    'principal' => array_combine(['email','password'], qaFixtureCredentials('PRINCIPAL')),
    'accountant' => array_combine(['email','password'], qaFixtureCredentials('ACCOUNTANT')),
    'hr_manager' => array_combine(['email','password'], qaFixtureCredentials('HR_MANAGER')),
    'librarian' => array_combine(['email','password'], qaFixtureCredentials('LIBRARIAN')),
    'transport_manager' => array_combine(['email','password'], qaFixtureCredentials('TRANSPORT_MANAGER')),
];

echo "====================================================================\n";
echo "      COMPREHENSIVE PAGE EXECUTION TEST SUITE\n";
echo "====================================================================\n";

$failures = [];
$totalTested = 0;
$baseUrl = rtrim(getenv('APP_BASE_URL') ?: 'http://localhost/student-task-manager/', '/') . '/';
requireLoopbackQaUrl($baseUrl);
if (!in_array(parse_url($baseUrl, PHP_URL_HOST), ['localhost', '127.0.0.1', '::1'], true)) {
    fwrite(STDERR, "Page QA may only run against a loopback fixture server.\n");
    exit(1);
}

foreach ($roles as $roleKey => $creds) {
    echo "\nTesting as Role: [{$roleKey}]\n";
    
    $cookieFile = tempnam(sys_get_temp_dir(), 'academics_qa_');
    register_shutdown_function(static function () use ($cookieFile) { @unlink($cookieFile); });

    // 1. Get CSRF Token
    $ch = curl_init($baseUrl . 'auth/login.php');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);
    $html = curl_exec($ch);
    curl_close($ch);
    
    preg_match('/name="csrf_token"\s+value="([a-f0-9]+)"/i', $html, $matches);
    $csrfToken = $matches[1] ?? '';

    // 2. Perform Login
    $ch = curl_init($baseUrl . 'auth/login_process.php');
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        'csrf_token' => $csrfToken,
        'email' => $creds['email'],
        'password' => $creds['password'],
    ]));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    $loginResult = curl_exec($ch);
    $loginCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $location = (string) curl_getinfo($ch, CURLINFO_REDIRECT_URL);
    curl_close($ch);
    if (!$csrfToken || $loginResult === false || $loginCode !== 302
        || $location === '' || strpos($location, 'login.php') !== false) {
        $failures[] = "[{$roleKey}] Authentication failed (HTTP {$loginCode})";
        echo "  [FAIL] Authentication failed; skipping pages for this role\n";
        continue;
    }

    // 3. Test Each Page
    foreach ($pages as $page) {
        $totalTested++;
        $url = $baseUrl . $page;
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 20);
        $content = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $effectiveUrl = (string)curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
        curl_close($ch);

        $hasError = false;
        $errorMsg = '';

        if ($content === false || $httpCode === 0) {
            $hasError = true;
            $errorMsg = "HTTP transport failed";
        } elseif (str_contains($effectiveUrl, '/auth/login.php')) {
            $hasError = true;
            $errorMsg = "Session redirected to sign-in";
        } elseif (strpos($page, 'errors/500.php') !== false) {
            if ($httpCode !== 500) {
                $hasError = true;
                $errorMsg = "Expected HTTP 500, got {$httpCode}";
            }
        } elseif (strpos($page, 'errors/403.php') !== false) {
            if ($httpCode !== 403) {
                $hasError = true;
                $errorMsg = "Expected HTTP 403, got {$httpCode}";
            }
        } elseif (strpos($page, 'errors/404.php') !== false) {
            if ($httpCode !== 404) {
                $hasError = true;
                $errorMsg = "Expected HTTP 404, got {$httpCode}";
            }
        } else {
            // Should be 200 (or 403 if role unauthorized for admin tools)
            if ($httpCode >= 500) {
                $hasError = true;
                $errorMsg = "HTTP {$httpCode} Server Error";
            } elseif (preg_match('/Fatal error|Parse error|Uncaught Exception|SQLSTATE|Warning:|Notice:|Deprecated:/i', $content, $m)) {
                $hasError = true;
                $errorMsg = "PHP Error: " . $m[0];
            }
        }

        if ($hasError) {
            echo "  [FAIL] {$page} -> {$errorMsg}\n";
            $failures[] = "[{$roleKey}] {$page}: {$errorMsg}";
        } else {
            echo "  [PASS] {$page} (HTTP {$httpCode})\n";
        }
    }
}

echo "\n--------------------------------------------------------------------\n";
echo "Total Page Executions Tested: {$totalTested}\n";
if (empty($failures)) {
    echo "RESULT: ALL PAGES PASSED WITH 0 ERRORS!\n";
    echo "====================================================================\n";
    exit(0);
} else {
    echo "RESULT: " . count($failures) . " FAILURE(S) DETECTED:\n";
    foreach ($failures as $f) {
        echo " - " . $f . "\n";
    }
    echo "====================================================================\n";
    exit(1);
}
