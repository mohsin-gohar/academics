<?php
/**
 * Database Configuration - PDO Connection
 * Academics School Management Platform
 * MySQL connection and local database bootstrap
 */

// Minimal .env loader (no external dependency)
if (! function_exists('load_env')) {
    function load_env(?string $path = null): void
    {
        // __DIR__ is config/, so the project-root .env is one level up.
        $path = $path ?: __DIR__ . '/../.env';
        if (!is_file($path)) return;
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') continue;
            if (strpos($line, '=') === false) continue;
            [$key, $value] = array_map('trim', explode('=', $line, 2));
            $value = trim($value, "\"' ");
            if (getenv($key) === false && !array_key_exists($key, $_SERVER) && !array_key_exists($key, $_ENV)) {
                putenv("$key=$value");
                $_ENV[$key] = $value;
                $_SERVER[$key] = $value;
            }
        }
    }
}
load_env();

// App configuration
if (!defined('APP_NAME')) {
    define('APP_NAME', 'Academics');
}
if (!defined('APP_VERSION')) {
    define('APP_VERSION', '1.0.0');
}
if (!defined('APP_TIMEZONE')) {
    define('APP_TIMEZONE', 'Asia/Karachi');
}
if (!defined('APP_DOMAIN')) {
    $appDomainEnv = getenv('APP_DOMAIN');
    define('APP_DOMAIN', $appDomainEnv !== false ? trim((string)$appDomainEnv) : '');
}
if (!defined('APP_SUPPORT_EMAIL')) {
    $appSupportEnv = getenv('APP_SUPPORT_EMAIL');
    define('APP_SUPPORT_EMAIL', $appSupportEnv !== false && trim((string)$appSupportEnv) !== ''
        ? trim((string)$appSupportEnv)
        : 'support@academics.app');
}
date_default_timezone_set(APP_TIMEZONE);

// Environment detection
if (!defined('APP_ENV')) {
    $appEnv = getenv('APP_ENV');
    $defaultAppEnv = getenv('VERCEL') === '1' ? 'production' : 'local';
    define('APP_ENV', $appEnv !== false && trim((string)$appEnv) !== '' ? strtolower(trim((string)$appEnv)) : $defaultAppEnv);
}

if (!defined('APP_DEBUG')) {
    $debugEnv = getenv('APP_DEBUG');
    $debugDefault = in_array(APP_ENV, ['local', 'development'], true);
    define('APP_DEBUG', $debugEnv !== false
        ? filter_var($debugEnv, FILTER_VALIDATE_BOOLEAN)
        : $debugDefault);
}
error_reporting(E_ALL);
ini_set('log_errors', '1');
ini_set('display_errors', APP_DEBUG ? '1' : '0');
$requestHost = strtolower((string)parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost'), PHP_URL_HOST));
$isLocalDev = (APP_ENV === 'local' || APP_ENV === 'development')
    && (PHP_SAPI === 'cli' || in_array($requestHost, ['localhost', '127.0.0.1', '::1'], true));
$isTestEnv = (APP_ENV === 'test' || APP_ENV === 'testing');

// Load external hosting configuration if available
if (file_exists(__DIR__ . '/db_config.php')) {
    require_once __DIR__ . '/db_config.php';
}

if (!defined('DB_CHARSET')) define('DB_CHARSET', 'utf8mb4');

// Database name selection: test environment gets isolated database
if (!defined('DB_NAME')) {
    $dbNameEnv = getenv('DB_NAME');
    if ($isTestEnv && getenv('DB_NAME_TEST')) {
        define('DB_NAME', getenv('DB_NAME_TEST'));
    } elseif ($dbNameEnv !== false) {
        define('DB_NAME', $dbNameEnv);
    } else {
        define('DB_NAME', 'edusphere');
    }
}

if (!defined('DB_USER')) define('DB_USER', getenv('DB_USER') ?: 'root');

// Production / Remote MySQL Direct Connection
if (defined('IS_PRODUCTION') && IS_PRODUCTION) {
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_TIMEOUT            => 5,
    ];

    $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        error_log("Production MySQL connection error: " . $e->getMessage());
        http_response_code(503);
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <title>Service Unavailable — Academics</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
            <style>
                body { background: #0F172A; color: #F8FAFC; min-height: 100vh; display: flex; align-items: center; justify-content: center; font-family: sans-serif; }
                .card-box { background: #1E293B; border-radius: 16px; padding: 32px; max-width: 600px; border: 1px solid #334155; }
            </style>
        </head>
        <body>
            <div class="card-box text-center">
                <h3 class="fw-bold mb-3">Service Unavailable</h3>
                <p class="text-secondary small mb-3">Academics cannot connect to its database right now. Please try again in a moment.</p>
                <p class="text-muted small mb-0">If you are the site administrator, check the database credentials and confirm migrations have been applied.</p>
            </div>
        </body>
        </html>
        <?php
        exit;
    }
    return;
}

// Local and test processes connect only to their configured endpoint.
if (!defined('DB_HOST')) define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
if (!defined('DB_PORT')) define('DB_PORT', (int)(getenv('DB_PORT') ?: 3306));
if (!defined('DB_PASS')) define('DB_PASS', (string)getenv('DB_PASS'));

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::ATTR_TIMEOUT            => 2,
];

$serverDsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";charset=" . DB_CHARSET;
$databaseDsn = $serverDsn . ";dbname=" . DB_NAME;
try {
    try {
        $pdo = new PDO($databaseDsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        $canCreateDatabase = $isLocalDev || $isTestEnv || getenv('DB_ALLOW_CREATE') === '1';
        if ((int)($e->errorInfo[1] ?? 0) !== 1049 || !$canCreateDatabase
            || !preg_match('/^[A-Za-z0-9_-]{1,64}$/D', DB_NAME)) {
            throw $e;
        }

        $serverPdo = new PDO($serverDsn, DB_USER, DB_PASS, $options);
        $serverPdo->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $serverPdo = null;
        $pdo = new PDO($databaseDsn, DB_USER, DB_PASS, $options);
    }
} catch (PDOException $e) {
    error_log("MySQL connection failed (driver error " . (int)($e->errorInfo[1] ?? 0) . ").");
    $message = 'Database connection failed. Check your database configuration and start the configured MySQL service.';
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $message . PHP_EOL);
        exit(1);
    }
    http_response_code(503);
    exit($message);
}
