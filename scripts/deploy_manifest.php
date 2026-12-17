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
 * `laravel` lists the Laravel sources and generated Vite assets. `--stage=DIR`
 * copies those files into a new directory. Install production dependencies
 * there, then use `--package-dir=DIR --verify` to verify the exact artifact.
 * `--verify` exits non-zero when one application's files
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
$stage = null;
$packageDir = null;
foreach (array_slice($argv, 2) as $option) {
    if (str_starts_with($option, '--stage=')) {
        $stage = substr($option, strlen('--stage='));
    } elseif (str_starts_with($option, '--package-dir=')) {
        $packageDir = substr($option, strlen('--package-dir='));
    } elseif (!in_array($option, ['--verify', '--json'], true)) {
        fwrite(STDERR, "Unknown option: {$option}\n");
        exit(2);
    }
}

if (!in_array($target, ['root', 'laravel'], true)) {
    fwrite(STDERR, "Usage: php scripts/deploy_manifest.php [root|laravel] [--json] [--verify] [--stage=DIR | --package-dir=DIR]\n");
    exit(2);
}
if (($stage !== null && ($stage === '' || $packageDir !== null || $target !== 'laravel'))
    || ($packageDir !== null && ($packageDir === '' || $target !== 'laravel' || !is_dir($packageDir)))) {
    fwrite(STDERR, "Provide one Laravel staging or existing package directory.\n");
    exit(2);
}
$verify = $verify || $stage !== null || $packageDir !== null;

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
        '#^laravel/database/database\.sqlite$#', '#^laravel/public/(hot$|build/)#',
        '#^laravel/(phpunit\.xml|vite\.config\.js|package(?:-lock)?\.json|README\.md)$#',
    ];
    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $p)) return true;
    }
    return false;
}

/** @return list<string> Manifest and the build outputs it references. */
function deploy_vite_files(string $base, array &$problems): array
{
    $prefix = 'laravel/public/build/';
    $manifest = $prefix . 'manifest.json';
    $entries = is_file($base . '/' . $manifest)
        ? json_decode((string) file_get_contents($base . '/' . $manifest), true)
        : null;
    if (!is_array($entries) || $entries === [] || is_link($base . '/' . $manifest)) {
        $problems[] = 'Missing or invalid Laravel Vite manifest. Run npm ci and npm run build in laravel.';
        return [];
    }

    $files = [$manifest];
    foreach ($entries as $key => $entry) {
        if (!is_array($entry) || !is_string($entry['file'] ?? null)
            || !is_array($entry['css'] ?? []) || !is_array($entry['assets'] ?? [])) {
            $problems[] = "Invalid Vite manifest entry: {$key}";
            continue;
        }

        foreach ([$entry['file'], ...($entry['css'] ?? []), ...($entry['assets'] ?? [])] as $asset) {
            if (!is_string($asset) || !preg_match('#^(?:[a-zA-Z0-9_-]+/)*[a-zA-Z0-9_][a-zA-Z0-9_.-]*$#D', $asset)) {
                $problems[] = "Invalid output path in Vite manifest entry: {$key}";
                continue;
            }
            $file = $prefix . $asset;
            $path = $base . '/' . $file;
            if (!is_file($path) || is_link($path)) {
                $problems[] = "Vite output is missing or is a symlink: {$file}";
                continue;
            }
            $files[] = $file;
        }
    }

    return array_values(array_unique($files));
}

function deploy_package_files(string $directory, array &$problems): array
{
    $files = [];
    $paths = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS));
    foreach ($paths as $path => $entry) {
        $relative = str_replace('\\', '/', substr($path, strlen($directory) + 1));
        if ($entry->isLink()) {
            $problems[] = "Package includes a symlink: {$relative}";
        } elseif ($entry->isFile()) {
            $files[] = $relative;
        }
    }

    return $files;
}

$included = [];
foreach ($tracked as $path) {
    if (!deploy_is_excluded($path, $target)) {
        $included[] = $path;
    }
}
$excludedCount = count($tracked) - count($included);
$problems = [];
$artifactRoot = $packageDir === null ? $root : realpath($packageDir);
if ($target === 'laravel') {
    $assets = deploy_vite_files($artifactRoot, $problems);
    if ($packageDir === null) {
        $included = array_merge($included, $assets);
    } else {
        $expected = array_merge($included, $assets);
        $included = deploy_package_files($artifactRoot, $problems);
        $lock = json_decode((string) @file_get_contents($artifactRoot . '/laravel/composer.lock'), true);
        $installed = json_decode((string) @file_get_contents($artifactRoot . '/laravel/vendor/composer/installed.json'), true);
        $lockedPackages = array_column($lock['packages'] ?? [], 'version', 'name');
        $installedPackages = array_column($installed['packages'] ?? [], 'version', 'name');
        ksort($lockedPackages);
        ksort($installedPackages);
        if (($installed['dev'] ?? true) !== false || $lockedPackages === [] || $lockedPackages !== $installedPackages
            || !is_file($artifactRoot . '/laravel/vendor/autoload.php')) {
            $problems[] = 'The artifact needs the complete locked Composer production installation. Run composer install --no-dev in the staging directory.';
        }
        foreach (array_diff($expected, $included) as $path) {
            $problems[] = "Package is missing: {$path}";
        }
        foreach (array_diff($included, $expected) as $path) {
            if (!str_starts_with($path, 'laravel/vendor/')) {
                $problems[] = "Unexpected file in the staged package: {$path}";
            }
        }
    }
}
sort($included, SORT_STRING);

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
        if (preg_match('#(^|/)\.git(/|$)#', $path)) {
            $problems[] = "Deployment includes Git metadata: {$path}";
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

    if ($stage !== null && $problems === []) {
        if (file_exists($stage) || is_link($stage) || !mkdir($stage, 0755)) {
            $problems[] = 'Stage requires a new directory inside an existing parent.';
        } else {
            foreach (['bootstrap/cache', 'storage/app/private', 'storage/app/public', 'storage/framework/cache/data',
                'storage/framework/sessions', 'storage/framework/views', 'storage/logs'] as $directory) {
                if (!mkdir($stage . '/laravel/' . $directory, 0755, true)) {
                    $problems[] = "Could not create runtime directory: {$directory}";
                }
            }
            foreach ($included as $path) {
                $destination = $stage . '/' . $path;
                if ((!is_dir(dirname($destination)) && !mkdir(dirname($destination), 0755, true))
                    || !copy($root . '/' . $path, $destination)) {
                    $problems[] = "Could not stage: {$path}";
                }
            }
        }
    }
}

if ($json) {
    echo json_encode([
        'target' => $target,
        'included_count' => count($included),
        'excluded_count' => $excludedCount,
        'files' => $included,
        'problems' => $problems,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
} else {
    echo "Deployment manifest for '{$target}': " . count($included) . " files ("
        . $excludedCount . " tracked files excluded)\n";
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
