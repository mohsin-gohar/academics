<?php
/**
 * Academics Production Deployment ZIP Builder (safe)
 * ---------------------------------------------------
 * Builds a clean production archive from the working tree:
 *   - excludes secrets (.env*), git/IDE metadata, tests, node_modules,
 *     scratch files, caches, logs, backups and QA artifacts
 *   - writes OUTSIDE the project directory, backing up any previous archive
 *   - verifies the archive afterwards: manifest, required files, secret scan
 *
 * CLI only. Does not deploy anything.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "CLI execution only.";
    exit;
}

$root = dirname(__DIR__);
$outDir = getenv('DEPLOY_ZIP_DIR') ?: 'F:/Academics-Release';
$zipFile = rtrim(str_replace('\\', '/', $outDir), '/') . '/academics-production.zip';

if (!is_dir($outDir) && !mkdir($outDir, 0775, true) && !is_dir($outDir)) {
    echo "Error: cannot create output directory $outDir\n";
    exit(1);
}

// Keep a recoverable backup instead of deleting a previous package.
if (is_file($zipFile)) {
    $backup = $zipFile . '.bak-' . date('Ymd-His');
    if (!@copy($zipFile, $backup)) {
        echo "Error: could not back up the existing archive to $backup\n";
        exit(1);
    }
    echo "Previous archive backed up to: $backup\n";
    @unlink($zipFile);
}

$excludeFolders = [
    '.git', '.idea', '.vscode', '.claude', '.github', '.artifacts',
    'tests', 'node_modules', 'scratch', 'test-results', 'vendor',
];
$excludePrefixes = [
    'storage/logs/', 'storage/cache/', 'database/backups/',
];
$excludeFiles = [
    '.env', '.env.local', '.rnd', 'academics_production_v1.zip',
    'storage/.cache_key',
    // QA / temporary artifacts committed or generated at the project root
    'full_test_output.txt', 'test_pages_output.txt', 'test_suite_output.txt',
    'IMPLEMENTATION_COMPLETE_MARKER',
];
$excludePatterns = ['/\.env(\..*)?$/', '/\.log$/', '/\.zip$/', '/\.sql\.gz$/', '/\.sql\.bak$/'];

$zip = new ZipArchive();
if ($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    echo "Error: Unable to create ZIP archive at $zipFile\n";
    exit(1);
}

$rootLen = strlen($root);
$iter = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS),
    RecursiveIteratorIterator::LEAVES_ONLY
);

$added = 0;
foreach ($iter as $file) {
    if (!$file->isFile()) continue;
    $filePath = $file->getPathname();
    $relativePath = ltrim(str_replace('\\', '/', substr($filePath, $rootLen)), '/');

    $skip = false;
    foreach (explode('/', $relativePath) as $part) {
        if (in_array($part, $excludeFolders, true)) { $skip = true; break; }
    }
    if (!$skip) {
        foreach ($excludePrefixes as $prefix) {
            if (strpos($relativePath, $prefix) === 0) { $skip = true; break; }
        }
    }
    if (!$skip) {
        $base = basename($relativePath);
        if (in_array($base, $excludeFiles, true) || in_array($relativePath, $excludeFiles, true)) $skip = true;
    }
    if (!$skip) {
        foreach ($excludePatterns as $pattern) {
            if (preg_match($pattern, $relativePath)) { $skip = true; break; }
        }
    }
    if ($skip) continue;

    $zip->addFile($filePath, $relativePath);
    $added++;
}
$zip->close();

echo "=====================================================\n";
echo " PRODUCTION DEPLOYMENT PACKAGE BUILT\n";
echo "=====================================================\n";
echo " File: $zipFile\n";
echo " Files packaged: $added\n";
echo " Size: " . number_format(filesize($zipFile) / 1024, 2) . " KB\n";

/* ------------------------- Verification ------------------------- */
$verify = new ZipArchive();
if ($verify->open($zipFile) !== true) {
    echo "ERROR: archive cannot be reopened.\n";
    exit(1);
}

$names = [];
for ($i = 0; $i < $verify->numFiles; $i++) {
    $names[] = $verify->getNameIndex($i);
}

$required = [
    'index.php', 'dashboard.php', '.htaccess', 'config/db.php',
    'includes/functions.php', 'includes/header.php', 'includes/sidebar.php',
    'auth/login.php', 'auth/login_process.php',
    'database/migrate.php', 'database/migrations/0015_enterprise_roles_and_modules.sql',
    'docs/FINAL_DEPLOYMENT_READINESS_REPORT.md',
];
$missing = array_values(array_filter($required, fn($r) => !in_array($r, $names, true)));

$forbidden = [];
foreach ($names as $name) {
    if (preg_match('#(^|/)\.env#', $name) || preg_match('#\.(log|zip|sql\.gz|sql\.bak|pem|key)$#', $name)
        || preg_match('#^(node_modules|tests|scratch|\.git)/#', $name)) {
        $forbidden[] = $name;
    }
}

// Content secret scan over text-like files
$secretHits = [];
$textExt = ['php', 'md', 'txt', 'js', 'css', 'json', 'sql', 'htaccess', 'example', 'yml', 'yaml', 'xml', 'ini'];
for ($i = 0; $i < $verify->numFiles; $i++) {
    $name = $verify->getNameIndex($i);
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $base = strtolower(basename($name));
    if ($base === '.htaccess') $ext = 'htaccess';
    if (!in_array($ext, $textExt, true)) continue;
    $content = (string)$verify->getFromIndex($i);
    $hit = false;
    if (preg_match('/BEGIN (RSA |EC |OPENSSH )?PRIVATE KEY/', $content) || preg_match('/AKIA[0-9A-Z]{16}/', $content)) {
        $hit = true;
    } elseif (preg_match_all('/^\s*(?:DB_PASS|MAIL_PASSWORD)\s*=\s*(.+)$/m', $content, $mm)) {
        foreach ($mm[1] as $value) {
            $value = trim($value, "\"' \t\r\n");
            // Angle-bracket placeholders and obvious example words are safe.
            if ($value === '' || preg_match('/^<[^>]*>$/', $value)
                || in_array(strtolower($value), ['change-me', 'your_database_password', 'your_smtp_password', 'password', 'secret'], true)) {
                continue;
            }
            $hit = true;
            break;
        }
    }
    if ($hit) {
        $secretHits[] = $name;
    }
}
$verify->close();

echo "-----------------------------------------------------\n";
echo " Manifest: " . count($names) . " entries\n";
echo " Required files present: " . ($missing ? 'NO -> ' . implode(', ', $missing) : 'YES') . "\n";
echo " Forbidden entries: " . ($forbidden ? 'FOUND -> ' . implode(', ', array_slice($forbidden, 0, 10)) : 'none') . "\n";
echo " Secret scan: " . ($secretHits ? 'POTENTIAL SECRETS -> ' . implode(', ', $secretHits) : 'clean') . "\n";
echo "=====================================================\n";

exit(($missing || $forbidden || $secretHits) ? 1 : 0);
