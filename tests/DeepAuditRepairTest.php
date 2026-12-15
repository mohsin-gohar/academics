<?php
/**
 * Deep-audit Phase 1 repair regressions.
 *
 * Covers the fixes made from docs/deep-audit/: auto-login session version,
 * SEO/GEO domain rendering, .htaccess public/private file rules and the
 * deployment separation manifest.
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/tenant.php';
require_once __DIR__ . '/../includes/seo.php';

class DeepAuditRepairTest
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    private function check(string $name, bool $pass, string $detail = ''): array
    {
        return ['name' => $name . ($detail !== '' ? " [$detail]" : ''), 'pass' => $pass];
    }

    private function cacheUser(int $userId): void
    {
        $stmt = $this->pdo->prepare("SELECT id, school_id, email, role FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user) {
            return;
        }
        $this->pdo->prepare(
            "INSERT INTO user_redis_cache (user_id, school_id, email, role, cache_key, last_login)
             VALUES (?,?,?,?,?,NOW())
             ON DUPLICATE KEY UPDATE school_id = VALUES(school_id), email = VALUES(email), role = VALUES(role)"
        )->execute([$userId, $user['school_id'], $user['email'], $user['role'], 'user:' . $userId]);
    }

    public function run(): array
    {
        $results = [];

        /* ---- session version comparison ---- */
        $results[] = $this->check('session version: current value matches', session_version_matches(['session_version' => 3], 3));
        $results[] = $this->check('session version: stale value rejected', !session_version_matches(['session_version' => 3], 2));
        $results[] = $this->check('session version: missing session value rejected', !session_version_matches(['session_version' => 3], null));
        $results[] = $this->check('session version: legacy row without column passes', session_version_matches([], null));

        /* ---- auto-login token lifecycle ---- */
        try {
            $this->cacheUser(2);
            $before = (int)$this->pdo->query("SELECT session_version FROM users WHERE id = 2")->fetchColumn();

            $validToken = create_auto_login_token($this->pdo, 2, 300);
            $results[] = $this->check('auto-login: token is 64 hex chars', is_string($validToken) && (bool)preg_match('/^[a-f0-9]{64}$/', $validToken));

            // A version bump after token issuance must not pin the stale value.
            $this->pdo->prepare("UPDATE users SET session_version = session_version + 1 WHERE id = 2")->execute();
            $current = (int)$this->pdo->query("SELECT session_version FROM users WHERE id = 2")->fetchColumn();

            $row = consume_auto_login_token($this->pdo, (string)$validToken);
            $results[] = $this->check('auto-login: valid token is consumed with the CURRENT session version',
                is_array($row) && (int)$row['session_version'] === $current);

            establish_auto_login_session((array)$row);
            $results[] = $this->check('auto-login: session pins the authoritative version',
                isset($_SESSION['session_version']) && (int)$_SESSION['session_version'] === $current);
            $results[] = $this->check('auto-login: a stale session version is rejected',
                !session_version_matches(['session_version' => $current], $current - 1));

            $replay = consume_auto_login_token($this->pdo, (string)$validToken);
            $results[] = $this->check('auto-login: token cannot be replayed', $replay === null);

            $results[] = $this->check('auto-login: malformed token rejected', consume_auto_login_token($this->pdo, 'not-a-token') === null);

            $expired = create_auto_login_token($this->pdo, 2, 300);
            $this->pdo->prepare("UPDATE user_redis_cache SET token_expires_at = DATE_SUB(NOW(), INTERVAL 1 MINUTE) WHERE user_id = 2")->execute();
            $results[] = $this->check('auto-login: expired token rejected', consume_auto_login_token($this->pdo, (string)$expired) === null);

            $this->pdo->prepare("UPDATE users SET session_version = ? WHERE id = 2")->execute([$before]);
        } catch (Throwable $e) {
            $results[] = $this->check('auto-login lifecycle', false, $e->getMessage());
        }

        /* ---- SEO / GEO domain rendering ---- */
        $results[] = $this->check('seo: domain normalized from URL',
            seo_normalize_domain('https://School.Example.org/') === 'school.example.org');
        foreach (['', '{APP_DOMAIN}', 'localhost', 'not a domain', 'example'] as $bad) {
            $results[] = $this->check('seo: invalid domain rejected (' . ($bad === '' ? 'empty' : $bad) . ')',
                seo_normalize_domain($bad) === null);
        }

        $sitemap = seo_render_sitemap('school.example.org', ['/', '/contact.php']);
        $results[] = $this->check('seo: sitemap uses the configured domain',
            strpos($sitemap, 'https://school.example.org/') !== false
            && strpos($sitemap, 'https://school.example.org/contact.php') !== false);
        $results[] = $this->check('seo: sitemap has no unresolved placeholder', !seo_has_unresolved_placeholder($sitemap));

        $robots = seo_render_robots('school.example.org', "User-agent: *\nDisallow: /admin/\nSitemap: /sitemap.xml\n");
        $results[] = $this->check('seo: robots sitemap becomes absolute',
            strpos($robots, 'Sitemap: https://school.example.org/sitemap.xml') !== false
            && substr_count($robots, 'Sitemap:') === 1);
        $results[] = $this->check('seo: robots keeps private disallows', strpos($robots, 'Disallow: /admin/') !== false);

        $publicText = seo_render_public_text('school.example.org', "Home: https://{APP_DOMAIN}/\n");
        $results[] = $this->check('geo: public text domain substituted',
            $publicText === "Home: https://school.example.org/\n");

        $results[] = $this->check('placeholder detector: unresolved is detected', seo_has_unresolved_placeholder('https://{APP_DOMAIN}/sitemap'));
        $results[] = $this->check('placeholder detector: resolved URL passes', !seo_has_unresolved_placeholder('https://school.example.org/'));

        /* ---- .htaccess public/private rules (simulated FilesMatch) ---- */
        try {
            $htaccess = (string)file_get_contents(dirname(__DIR__) . '/.htaccess');
            if (preg_match('/<FilesMatch "([^"]+)"/', $htaccess, $m)) {
                $filesMatch = '#' . str_replace('#', '\#', $m[1]) . '#';
                $allowed = ['robots.txt', 'llms.txt', 'index.md'];
                $denied = ['.env', '.env.production', 'database.sql', 'debug.log', 'README.md', 'docs/audit/report.md', 'package.json'];
                foreach ($allowed as $name) {
                    $results[] = $this->check('htaccess: public file allowed (' . $name . ')', !@preg_match($filesMatch, basename($name)));
                }
                foreach ($denied as $name) {
                    $results[] = $this->check('htaccess: private file denied (' . $name . ')', (bool)@preg_match($filesMatch, basename($name)));
                }
            } else {
                $results[] = $this->check('htaccess: FilesMatch rule found', false);
            }
        } catch (Throwable $e) {
            $results[] = $this->check('htaccess rules', false, $e->getMessage());
        }

        /* ---- deployment separation manifest (root target) ---- */
        $root = dirname(__DIR__);
        $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $process = proc_open([PHP_BINARY, $root . '/scripts/deploy_manifest.php', 'root', '--verify', '--json'], $descriptors, $pipes, $root);
        if (is_resource($process)) {
            fclose($pipes[0]);
            $stdout = stream_get_contents($pipes[1]);
            fclose($pipes[1]);
            $stderr = stream_get_contents($pipes[2]);
            fclose($pipes[2]);
            $exit = proc_close($process);
            $manifest = json_decode((string)$stdout, true);
            $results[] = $this->check('deploy: root manifest verifies', $exit === 0 && is_array($manifest) && $manifest['problems'] === [], trim($stderr));
            $hasLaravel = false;
            foreach ((array)($manifest['files'] ?? []) as $file) {
                if (strpos($file, 'laravel/') === 0) {
                    $hasLaravel = true;
                }
            }
            $results[] = $this->check('deploy: root manifest contains no Laravel files', !$hasLaravel);
        } else {
            $results[] = $this->check('deploy: root manifest verifies', false, 'could not start');
        }

        return $results;
    }
}
