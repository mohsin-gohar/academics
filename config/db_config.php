<?php
/**
 * Academics Database & Hosting Configuration
 *
 * Credentials must come from the runtime environment. No database secrets
 * belong in version control, and production must never fall back to local defaults.
 */

$appEnv = strtolower(trim((string)(getenv('APP_ENV') ?: '')));
$isVercelRuntime = getenv('VERCEL') === '1';

if (!defined('IS_PRODUCTION')) {
    define('IS_PRODUCTION', $isVercelRuntime || in_array($appEnv, ['production', 'prod', 'live'], true));
}

if (IS_PRODUCTION) {
    $deploymentEnvironment = strtolower(trim((string)(getenv('VERCEL_ENV') ?: '')));
    $isPreviewDeployment = $deploymentEnvironment !== 'production'
        && ($isVercelRuntime || $deploymentEnvironment !== '');
    $databasePrefix = $isPreviewDeployment ? 'PREVIEW_DB_' : 'DB_';
    $required = [
        $databasePrefix . 'HOST',
        $databasePrefix . 'NAME',
        $databasePrefix . 'USER',
        $databasePrefix . 'PASS',
    ];
    $missing = [];
    foreach ($required as $name) {
        $value = getenv($name);
        if ($value === false || trim((string)$value) === '') {
            $missing[] = $name;
        }
    }

    $host = trim((string)(getenv($databasePrefix . 'HOST') ?: ''));
    $database = trim((string)(getenv($databasePrefix . 'NAME') ?: ''));
    $portName = $databasePrefix . 'PORT';
    $portValue = trim((string)(getenv($portName) ?: '3306'));
    if ($host !== '' && !preg_match('/^[A-Za-z0-9.-]+$/', $host)) {
        $missing[] = $databasePrefix . 'HOST';
    }
    if ($database !== '' && !preg_match('/^[A-Za-z0-9_]+$/', $database)) {
        $missing[] = $databasePrefix . 'NAME';
    }
    if (!ctype_digit($portValue) || (int)$portValue < 1 || (int)$portValue > 65535) {
        $missing[] = $portName;
    }

    if ($missing) {
        $missing = array_values(array_unique($missing));
        error_log('Database configuration is incomplete: ' . implode(', ', $missing));
        http_response_code(503);
        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, "Database configuration is incomplete. Required settings: " . implode(', ', $missing) . "\n");
        } else {
            header('Content-Type: text/plain; charset=UTF-8');
            echo 'Database service is not configured.';
        }
        exit(1);
    }

    if (!defined('DB_HOST')) define('DB_HOST', $host);
    if (!defined('DB_PORT')) define('DB_PORT', (int)$portValue);
    if (!defined('DB_NAME')) define('DB_NAME', $database);
    if (!defined('DB_USER')) define('DB_USER', trim((string)getenv($databasePrefix . 'USER')));
    if (!defined('DB_PASS')) define('DB_PASS', (string)getenv($databasePrefix . 'PASS'));
}
