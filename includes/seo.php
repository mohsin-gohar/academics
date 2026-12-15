<?php
/**
 * Public-domain rendering for SEO/GEO resources.
 *
 * The production domain is an owner decision, so it is never hardcoded.
 * Deployment runs scripts/configure_public_domain.php with APP_DOMAIN; the
 * repository keeps the templates with the {APP_DOMAIN} placeholder and a
 * deploy-time check refuses to publish unresolved placeholders.
 */

/**
 * Normalize and validate a production domain (no scheme, path or port).
 * Returns null for empty, placeholder or malformed values.
 */
function seo_normalize_domain(?string $domain): ?string
{
    $domain = strtolower(trim((string)$domain));
    $domain = preg_replace('#^https?://#i', '', $domain) ?? '';
    $domain = explode('/', $domain, 2)[0];
    $domain = rtrim($domain, '.');

    if ($domain === '' || strpos($domain, '{') !== false || strpos($domain, '}') !== false) {
        return null;
    }
    // Hostname only: labels 1-63 chars, at least one dot, alphabetic TLD.
    if (strlen($domain) > 253
        || !preg_match('/^(?=.{4,253}$)([a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $domain)) {
        return null;
    }
    return $domain;
}

/** True when a public artifact still contains the unresolved domain token. */
function seo_has_unresolved_placeholder(string $content): bool
{
    return strpos($content, '{APP_DOMAIN}') !== false;
}

/** Render sitemap.xml for a validated domain and an ordered URL path list. */
function seo_render_sitemap(string $domain, array $paths, ?string $lastmod = null): string
{
    $lastmod = $lastmod ?: date('Y-m-d');
    $priorities = ['/' => '1.0', '/index.php' => '0.9', '/public/index.php' => '0.8',
        '/public_events.php' => '0.8', '/contact.php' => '0.5', '/register.php' => '0.5'];

    $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
    $xml .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
    foreach ($paths as $path) {
        $path = '/' . ltrim($path, '/');
        $priority = $priorities[$path] ?? '0.5';
        $changefreq = in_array($path, ['/', '/index.php', '/public/index.php', '/public_events.php'], true) ? 'daily' : 'monthly';
        $xml .= "    <url>\n";
        $xml .= '        <loc>https://' . $domain . ($path === '/' ? '/' : $path) . "</loc>\n";
        $xml .= '        <lastmod>' . $lastmod . "</lastmod>\n";
        $xml .= '        <changefreq>' . $changefreq . "</changefreq>\n";
        $xml .= '        <priority>' . $priority . "</priority>\n";
        $xml .= "    </url>\n";
    }
    return $xml . "</urlset>\n";
}

/** Replace (or append) the absolute Sitemap directive in robots.txt content. */
function seo_render_robots(string $domain, string $template): string
{
    $line = 'Sitemap: https://' . $domain . '/sitemap.xml';
    if (preg_match('/^\s*Sitemap:.*$/mi', $template)) {
        return preg_replace('/^\s*Sitemap:.*$/mi', $line, $template, 1) ?? $template;
    }
    return rtrim($template) . "\n" . $line . "\n";
}

/** Substitute the public domain into an AI-readable text asset (llms.txt). */
function seo_render_public_text(string $domain, string $template): string
{
    return str_replace('{APP_DOMAIN}', $domain, $template);
}
