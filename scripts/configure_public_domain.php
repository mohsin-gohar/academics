<?php
/**
 * Render the production domain into public SEO/GEO resources.
 *
 * Usage:
 *   php scripts/configure_public_domain.php --domain=example.com --write
 *   php scripts/configure_public_domain.php --check
 *
 * --check exits non-zero when a deployable public file still contains an
 * unresolved {PLACEHOLDER}, so production cannot ship a broken sitemap.
 * No domain is invented: APP_DOMAIN (env or .env) is used when --domain is
 * omitted.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/seo.php';

$root = dirname(__DIR__);
$files = [
    'sitemap' => $root . '/sitemap.xml',
    'robots'  => $root . '/robots.txt',
    'llms'    => $root . '/llms.txt',
];

$domain = null;
$write = false;
$check = false;
foreach (array_slice($argv, 1) as $arg) {
    if (strpos($arg, '--domain=') === 0) {
        $domain = substr($arg, 9);
    } elseif ($arg === '--write') {
        $write = true;
    } elseif ($arg === '--check') {
        $check = true;
    } elseif ($arg === '--help' || $arg === '-h') {
        fwrite(STDOUT, "Usage: php scripts/configure_public_domain.php [--domain=example.com] [--write|--check]\n");
        exit(0);
    } else {
        fwrite(STDERR, "Unknown argument: {$arg}\n");
        exit(2);
    }
}

if ($domain === null) {
    $domain = getenv('APP_DOMAIN') !== false ? (string)getenv('APP_DOMAIN') : null;
}
$normalized = seo_normalize_domain($domain);

if ($check && !$write) {
    $unresolved = [];
    foreach ($files as $label => $path) {
        if (is_file($path) && seo_has_unresolved_placeholder((string)file_get_contents($path))) {
            $unresolved[] = basename($path);
        }
    }
    if ($unresolved) {
        fwrite(STDERR, 'Unresolved public placeholders in: ' . implode(', ', $unresolved) . "\n");
        fwrite(STDERR, "Run with a real APP_DOMAIN and --write before deploying.\n");
        exit(1);
    }
    fwrite(STDOUT, "OK: no unresolved public placeholders.\n");
    exit(0);
}

if ($normalized === null) {
    fwrite(STDERR, "A valid production domain is required (--domain=... or APP_DOMAIN). Placeholders are rejected.\n");
    exit(2);
}

$sitemapPaths = ['/', '/index.php', '/public/index.php', '/public_events.php', '/contact.php', '/register.php'];
$rendered = [
    'sitemap' => seo_render_sitemap($normalized, $sitemapPaths),
    'robots'  => seo_render_robots($normalized, (string)file_get_contents($files['robots'])),
    'llms'    => seo_render_public_text($normalized, (string)file_get_contents($files['llms'])),
];

if ($write) {
    foreach ($rendered as $label => $content) {
        if (file_put_contents($files[$label], $content, LOCK_EX) === false) {
            fwrite(STDERR, "Could not write {$files[$label]}\n");
            exit(1);
        }
    }
    fwrite(STDOUT, "Rendered https://{$normalized} into sitemap.xml, robots.txt and llms.txt.\n");
    exit(0);
}

foreach ($rendered as $label => $content) {
    fwrite(STDOUT, "===== {$label} =====\n{$content}\n");
}
exit(0);
