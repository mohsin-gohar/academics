<?php
/**
 * Deployment manifest / separation verifier.
 *
 * Usage:
 *   php scripts/deploy_manifest.php root [--json]
 *   php scripts/deploy_manifest.php laravel [--json]
 *   php scripts/deploy_manifest.php root --verify
 *   php scripts/deploy_manifest.php laravel --verify
 *
 * `root` prints the files the standalone PHP application would deploy.
 * `laravel` prints the files the Laravel ERP would deploy (document root
 * laravel/public). `--verify` exits non-zero when one application's files
 * would leak into the other's deployment, or when a private development file
 * would be published.
 *
 * This script never uploads anything; it is safe to run in CI.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__);
$target = $argv[1] ?? '';
$json = in_array('--json', $argv, true);
$verify = in_array('--verify', $argv, true);

if (!in_array($target, ['root', 'laravel'], true)) {
    fwrite(STDERR, "Usage: php scripts/deploy_manifest.php [root|laravel] [--json] [--verify]\n");
    exit(2);
}

$raw = shell_exec('git -C ' . escapeshellarg($root) . ' ls-files -z');
if ($raw === null) {
    fwrite(STDERR, "Could not read the tracked file list from git.\n");
    exit(2);
}
$tracked = array_values(array_filter(explode("\0", $raw), static fn ($p) => $p !== ''));

/** @return bool true when the path must NOT be deployed for the target app */
function deploy_is_excluded(string $path, string $target): bool
{
    $p = str_replace('\\', '/', $path);

    if ($target === 'root') {
        $patterns = [
            '#^laravel/#', '#^\.git#', '#^\.github/#', '#^tests/#', '#^scripts/#',
            '#^docs/#', '#^\.env#', '#^scratch/#', '#^config/db_test\.php$#',
            '#^storage/.*\.php$#', '#^storage/(cache|logs|tmp)/#',
            '#^database\.sql$#', '#^database/schema\.sql$#', '#^database/seed\.sql$#',
            '#\.md$#', '#^.*_test_output\.txt$#', '#^full_test_output\.txt$#',
            '#^test_pages_output\.txt$#', '#^test_suite_output\.txt$#',
        ];
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $p)) return true;
        }
        return false;
    }

    // Laravel deployment: only the Laravel subtree, without private/dev files.
    if (!preg_match('#^laravel/#', $p)) {
        return true;
    }
    $patterns = [
        '#^laravel/\.env#', '#^laravel/\.git#', '#^laravel/vendor/#',
        '#^laravel/node_modules/#', '#^laravel/tests/#',
        '#^laravel/bootstrap/cache/#', '#^laravel/storage/#',
        '#^laravel/database/database\.sqlite$#', '#^laravel/public/hot$#',
    ];
    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $p)) return true;
    }
    return false;
}

$included = [];
foreach ($tracked as $path) {
    if (!deploy_is_excluded($path, $target)) {
        $included[] = $path;
    }
}
sort($included);

$problems = [];
if ($verify) {
    foreach ($included as $path) {
        if ($target === 'root' && preg_match('#^laravel/#', $path)) {
            $problems[] = "Root deployment includes Laravel file: {$path}";
        }
        if ($target === 'laravel' && !preg_match('#^laravel/#', $path)) {
            $problems[] = "Laravel deployment includes root-application file: {$path}";
        }
        if (preg_match('#(^|/)\.env($|\.)#', $path)) {
            $problems[] = "Deployment includes environment file: {$path}";
        }
        if (preg_match('#\.(sql|log)$#', $path)
            && !preg_match('#^(laravel/)?database/migrations/#', $path)) {
            $problems[] = "Deployment includes private dump/log: {$path}";
        }
    }

    $required = $target === 'root'
        ? ['index.php', 'includes/functions.php', 'config/db.php', 'robots.txt', 'sitemap.xml']
        : ['laravel/public/index.php', 'laravel/app/Providers/AppServiceProvider.php', 'laravel/routes/web.php', 'laravel/composer.json'];
    foreach ($required as $path) {
        if (!in_array($path, $included, true)) {
            $problems[] = "Required deployment file is missing: {$path}";
        }
    }

    if ($target === 'laravel' && !is_file($root . '/laravel/public/build/manifest.json')) {
        $problems[] = 'Laravel frontend build is missing (laravel/public/build/manifest.json). Run npm ci && npm run build before packaging.';
    }
}

if ($json) {
    echo json_encode([
        'target' => $target,
        'included_count' => count($included),
        'excluded_count' => count($tracked) - count($included),
        'files' => $included,
        'problems' => $problems,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
} else {
    echo "Deployment manifest for '{$target}': " . count($included) . " files ("
        . (count($tracked) - count($included)) . " excluded)\n";
    if ($verify) {
        if ($problems) {
            foreach ($problems as $problem) {
                fwrite(STDERR, "[FAIL] {$problem}\n");
            }
        } else {
            echo "[OK] No cross-application or private files in the deployment.\n";
        }
    } else {
        foreach ($included as $path) {
            echo $path . "\n";
        }
    }
}

exit($verify && $problems ? 1 : 0);
