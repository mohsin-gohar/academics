<?php
/**
 * Safe database backup / restore utility (CLI only).
 *
 *   php scripts/database_backup.php backup --app=root [--db=NAME] [--out=DIR]
 *   php scripts/database_backup.php backup --app=laravel [--db=NAME] [--out=DIR]
 *   php scripts/database_backup.php restore --file=PATH --target-db=NAME [--expect-tables=N]
 *
 * Safety rules:
 *  - credentials are read from the environment / .env and are never printed;
 *    the MySQL password is passed via MYSQL_PWD, not the command line;
 *  - backups are written OUTSIDE the project webroot;
 *  - a restore target must be an explicitly disposable database name
 *    (restore_* or *_restore_test) on a loopback host;
 *  - a dump is only reported as usable after integrity checks (and a restore
 *    test is the caller's proof).
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__);
$command = $argv[1] ?? '';

function db_tool_fail(string $message, int $code = 1): void
{
    fwrite(STDERR, "[FAIL] {$message}\n");
    exit($code);
}

function db_tool_parse_args(array $argv): array
{
    $out = [];
    foreach (array_slice($argv, 2) as $arg) {
        if (preg_match('/^--([a-z0-9-]+)=(.*)$/i', $arg, $m)) {
            $out[$m[1]] = $m[2];
        } elseif (preg_match('/^--([a-z0-9-]+)$/i', $arg, $m)) {
            $out[$m[1]] = true;
        } else {
            db_tool_fail("Unknown argument: {$arg}", 2);
        }
    }
    return $out;
}

/** Minimal .env reader: real environment variables always win. */
function db_tool_load_env(string $path): array
{
    $values = [];
    if (!is_file($path)) {
        return $values;
    }
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }
        [$key, $value] = array_map('trim', explode('=', $line, 2));
        $value = trim($value, "\"'");
        $values[$key] = $value;
    }
    return $values;
}

function db_tool_setting(array $env, string $key, ?string $default = null): ?string
{
    $value = getenv($key);
    if ($value !== false && $value !== '') {
        return (string)$value;
    }
    if (isset($env[$key]) && $env[$key] !== '') {
        return (string)$env[$key];
    }
    return $default;
}

function db_tool_binary(string $envKey, string $name): string
{
    $configured = getenv($envKey);
    if ($configured !== false && $configured !== '') {
        return (string)$configured;
    }
    if (PHP_OS_FAMILY === 'Windows') {
        $candidate = 'F:\\Xampp\\mysql\\bin\\' . $name . '.exe';
        if (is_file($candidate)) {
            return $candidate;
        }
    }
    return $name;
}

function db_tool_run(array $cmd, array $env, $stdoutHandle): array
{
    $descriptors = [1 => $stdoutHandle, 2 => ['pipe', 'w']];
    $process = proc_open($cmd, $descriptors, $pipes, null, $env);
    if (!is_resource($process)) {
        return [false, 'could not start ' . $cmd[0]];
    }
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[2]);
    $exit = proc_close($process);
    return [$exit === 0, trim((string)$stderr)];
}

$args = db_tool_parse_args($argv);
$app = (string)($args['app'] ?? 'root');
$envFile = $app === 'laravel' ? $root . '/laravel/.env' : $root . '/.env';
$env = db_tool_load_env($envFile);

$host = db_tool_setting($env, 'DB_HOST', '127.0.0.1');
$port = db_tool_setting($env, 'DB_PORT', '3306');
$user = db_tool_setting($env, 'DB_USER', db_tool_setting($env, 'DB_USERNAME', 'root'));
$pass = db_tool_setting($env, 'DB_PASS', db_tool_setting($env, 'DB_PASSWORD', ''));

if ($command === 'backup') {
    $db = (string)($args['db'] ?? db_tool_setting($env, 'DB_NAME', db_tool_setting($env, 'DB_DATABASE', '')));
    if ($db === '') {
        db_tool_fail('No database selected: pass --db=NAME or set DB_NAME/DB_DATABASE.');
    }

    $outDir = (string)($args['out'] ?? getenv('BACKUP_DIR') ?: sys_get_temp_dir() . '/academics-backups');
    if (!is_dir($outDir) && !mkdir($outDir, 0770, true) && !is_dir($outDir)) {
        db_tool_fail("Cannot create backup directory: {$outDir}");
    }
    $outReal = realpath($outDir);
    $rootReal = realpath($root);
    if ($outReal === false || ($outReal !== false && strpos(str_replace('\\', '/', $outReal) . '/', str_replace('\\', '/', $rootReal) . '/') === 0)) {
        db_tool_fail('Backup directory must be outside the project webroot.');
    }

    $stamp = date('Ymd_His');
    $file = rtrim($outReal, '/\\') . DIRECTORY_SEPARATOR . $db . '_' . $stamp . '.sql';
    $dump = db_tool_binary('MYSQLDUMP_BIN', 'mysqldump');

    $cmd = [
        $dump,
        '--host=' . $host, '--port=' . $port, '--user=' . $user,
        '--single-transaction', '--routines', '--triggers',
        '--default-character-set=utf8mb4', '--skip-lock-tables', $db,
    ];
    $childEnv = $_ENV + $_SERVER;
    $childEnv = array_filter($childEnv, 'is_string');
    $childEnv['MYSQL_PWD'] = $pass;

    $handle = fopen($file, 'wb');
    if ($handle === false) {
        db_tool_fail("Cannot write backup file: {$file}");
    }
    [$ok, $stderr] = db_tool_run($cmd, $childEnv, $handle);
    fclose($handle);

    if (!$ok) {
        @unlink($file);
        db_tool_fail('mysqldump failed: ' . $stderr);
    }

    $size = filesize($file);
    $content = (string)file_get_contents($file);
    $integrityOk = $size > 0
        && strpos($content, 'CREATE TABLE') !== false
        && strpos($content, 'Dump completed') !== false;
    if (!$integrityOk) {
        @unlink($file);
        db_tool_fail('Dump failed integrity checks (empty, no tables or truncated).');
    }
    $hash = hash_file('sha256', $file);
    file_put_contents($file . '.sha256', $hash . '  ' . basename($file) . "\n", LOCK_EX);

    echo "Backup written: {$file}\n";
    echo "Database: {$db} | Size: {$size} bytes | SHA-256: {$hash}\n";
    echo "Restore test: php scripts/database_backup.php restore --file=" . escapeshellarg($file) . " --target-db={$db}_restore_test\n";
    exit(0);
}

if ($command === 'restore') {
    $file = (string)($args['file'] ?? '');
    $target = (string)($args['target-db'] ?? '');
    if ($file === '' || !is_file($file)) {
        db_tool_fail('Restore requires --file=PATH to an existing dump.');
    }
    if (!preg_match('/^(restore_[a-z0-9_]+|[a-z0-9_]+_restore_test)$/', $target)) {
        db_tool_fail('Refusing target "' . $target . '": disposable names must match restore_* or *_restore_test.');
    }
    if (!in_array($host, ['127.0.0.1', 'localhost', '::1'], true)) {
        db_tool_fail('Refusing to restore to a non-loopback host.');
    }

    $sidecar = $file . '.sha256';
    if (is_file($sidecar)) {
        $expected = trim((string)strtok((string)file_get_contents($sidecar), " \t"));
        $actual = hash_file('sha256', $file);
        if (!hash_equals($expected, $actual)) {
            db_tool_fail('Dump integrity check failed: SHA-256 mismatch.');
        }
        echo "[ok] Dump SHA-256 matches {$sidecar}\n";
    } else {
        echo "[warn] No .sha256 sidecar; skipping hash verification.\n";
    }

    $mysql = db_tool_binary('MYSQL_BIN', 'mysql');
    $childEnv = array_filter($_ENV + $_SERVER, 'is_string');
    $childEnv['MYSQL_PWD'] = $pass;

    $create = [$mysql, '--host=' . $host, '--port=' . $port, '--user=' . $user,
        '-e', 'CREATE DATABASE IF NOT EXISTS `' . $target . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;'];
    $null = fopen(PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'wb');
    [$ok, $stderr] = db_tool_run($create, $childEnv, $null);
    fclose($null);
    if (!$ok) {
        db_tool_fail('Could not create restore database: ' . $stderr);
    }

    $import = [$mysql, '--host=' . $host, '--port=' . $port, '--user=' . $user, $target];
    $in = fopen($file, 'rb');
    if ($in === false) {
        db_tool_fail('Cannot read dump file.');
    }
    // Feed the dump on stdin through the process descriptor.
    $process = proc_open($import, [0 => $in, 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($process)) {
        db_tool_fail('Could not start mysql client.');
    }
    stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[2]);
    fclose($in);
    $exit = proc_close($process);
    if ($exit !== 0) {
        db_tool_fail('Restore failed: ' . trim((string)$stderr));
    }

    $pdo = new PDO("mysql:host={$host};port={$port};dbname={$target};charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $tables = (int)$pdo->query(
        'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = "BASE TABLE"'
    )->fetchColumn();

    echo "Restore completed into disposable database '{$target}'.\n";
    echo "Restored base tables: {$tables}\n";
    if (isset($args['expect-tables']) && (int)$args['expect-tables'] !== $tables) {
        db_tool_fail("Expected {$args['expect-tables']} tables, restored {$tables}.", 3);
    }
    exit(0);
}

db_tool_fail('Usage: php scripts/database_backup.php [backup|restore] ...', 2);
