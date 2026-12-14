<?php
/**
 * Push subscription SSRF regression tests (Wave 1, Issue 6).
 *
 * Validates push_validate_endpoint() against every SSRF-relevant URL shape
 * and push_save_subscription() end-to-end against the test database.
 * No outbound requests are made: the negative cases are rejected by policy
 * or address validation before any connection could occur.
 */
require_once __DIR__ . '/../includes/push.php';

class PushSecurityTest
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

    public function run(): array
    {
        $results = [];

        // --- Endpoint policy rejections (scheme / port / credentials / shape) ---
        $policyCases = [
            'plain http'                    => 'http://fcm.googleapis.com/fcm/send/abc',
            'missing scheme'                => 'fcm.googleapis.com/fcm/send',
            'not a URL'                     => 'not-a-url',
            'empty endpoint'                => '',
            'ftp scheme'                    => 'ftp://fcm.googleapis.com/x',
            'javascript scheme'             => 'javascript://fcm.googleapis.com/x',
            'embedded credentials'          => 'https://user:pass@fcm.googleapis.com/x',
            'non-443 port'                  => 'https://fcm.googleapis.com:8080/x',
            'bare hostname (localhost)'     => 'https://localhost/fcm/send',
            '.localhost subdomain'          => 'https://api.localhost/fcm/send',
            'dotless single-label host'     => 'https://pushgateway/fcm/send',
            'over-length endpoint'          => 'https://' . str_repeat('a', 2000) . '.com/x',
        ];
        foreach ($policyCases as $label => $endpoint) {
            $v = push_validate_endpoint($endpoint);
            $results[] = $this->check(
                "Endpoint policy rejection: $label",
                $v['ok'] === false,
                'reason=' . $v['reason']
            );
        }

        // --- Literal private / reserved IPv4 rejections ---
        $privateV4 = [
            'loopback 127.0.0.1'            => 'https://127.0.0.1/fcm/send',
            'loopback 127.8.8.8'            => 'https://127.8.8.8/fcm/send',
            'this-network 0.0.0.0'          => 'https://0.0.0.0/fcm/send',
            'private 10.0.0.5'              => 'https://10.0.0.5/fcm/send',
            'private 192.168.1.10'          => 'https://192.168.1.10/fcm/send',
            'private 172.16.0.9'            => 'https://172.16.0.9/fcm/send',
            'link-local 169.254.169.254'    => 'https://169.254.169.254/latest/meta-data/',
            'link-local 169.254.1.1'        => 'https://169.254.1.1/x',
            'CGNAT 100.64.0.1'              => 'https://100.64.0.1/x',
            'benchmarking 198.18.0.5'       => 'https://198.18.0.5/x',
            'multicast 224.0.0.1'           => 'https://224.0.0.1/x',
            'reserved 240.0.0.1'            => 'https://240.0.0.1/x',
            'broadcast 255.255.255.255'     => 'https://255.255.255.255/x',
        ];
        foreach ($privateV4 as $label => $endpoint) {
            $v = push_validate_endpoint($endpoint);
            $results[] = $this->check(
                "Private IPv4 rejection: $label",
                $v['ok'] === false && $v['reason'] === 'private-address'
            );
        }

        // --- Literal private / reserved IPv6 rejections ---
        $privateV6 = [
            'IPv6 loopback'                 => 'https://[::1]/fcm/send',
            'IPv6 unspecified'              => 'https://[::]/fcm/send',
            'IPv6 link-local fe80::1'       => 'https://[fe80::1]/x',
            'IPv6 unique-local fd00::1'     => 'https://[fd00::1]/x',
            'IPv6 multicast ff02::1'        => 'https://[ff02::1]/x',
            'IPv6 doc range 2001:db8::1'    => 'https://[2001:db8::1]/x',
            'IPv4-mapped ::ffff:10.0.0.1'   => 'https://[::ffff:10.0.0.1]/x',
            'IPv4-mapped ::ffff:192.168.0.1' => 'https://[::ffff:192.168.0.1]/x',
        ];
        foreach ($privateV6 as $label => $endpoint) {
            $v = push_validate_endpoint($endpoint);
            $results[] = $this->check(
                "Private IPv6 rejection: $label",
                $v['ok'] === false && $v['reason'] === 'private-address'
            );
        }

        // --- Literal public IPs accepted (no DNS needed) ---
        foreach (['8.8.8.8' => 'https://8.8.8.8/fcm/send',
                  '1.1.1.1' => 'https://1.1.1.1/fcm/send'] as $label => $endpoint) {
            $v = push_validate_endpoint($endpoint);
            $results[] = $this->check(
                "Public literal IP accepted: $label",
                $v['ok'] === true && $v['ip'] !== null,
                $v['reason']
            );
        }

        // --- Hostname cases (DNS-dependent; skipped gracefully when offline) ---
        $host = 'fcm.googleapis.com';
        $resolved = @gethostbyname($host);
        $dnsAvailable = $resolved !== $host;
        if ($dnsAvailable) {
            $v = push_validate_endpoint('https://' . $host . '/fcm/send/abc123');
            $results[] = $this->check(
                'Real public push host accepted',
                $v['ok'] === true,
                'reason=' . $v['reason']
            );
        } else {
            $results[] = $this->check(
                'Real public push host accepted',
                true,
                'SKIPPED: DNS unavailable in this environment'
            );
        }

        // --- push_save_subscription integration (DB-backed) ---
        $tableExists = false;
        try {
            $stmt = $this->pdo->prepare(
                "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'push_subscriptions'"
            );
            $stmt->execute();
            $tableExists = (int)$stmt->fetchColumn() > 0;
        } catch (Throwable $e) {
            $tableExists = false;
        }

        if ($tableExists) {
            $userId = 0;
            try {
                $row = $this->pdo->query('SELECT id FROM users ORDER BY id ASC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
                $userId = $row ? (int)$row['id'] : 0;
            } catch (Throwable $e) {
                $userId = 0;
            }
            $goodKeys = [
                'keys' => [
                    'p256dh' => str_repeat('B', 87) . '=',
                    'auth'   => str_repeat('a', 22) . '==',
                ],
            ];

            // Invalid endpoints must never reach the database.
            $badEndpoints = [
                'http plaintext'    => 'http://fcm.googleapis.com/fcm/send/bad1',
                'loopback literal'  => 'https://127.0.0.1/fcm/send/bad2',
                'metadata IP'       => 'https://169.254.169.254/fcm/send/bad3',
            ];
            foreach ($badEndpoints as $label => $endpoint) {
                $sub = array_merge(['endpoint' => $endpoint], $goodKeys);
                $saved = push_save_subscription($this->pdo, max($userId, 1), null, $sub);
                $count = 0;
                try {
                    $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM push_subscriptions WHERE endpoint = ?');
                    $stmt->execute([$endpoint]);
                    $count = (int)$stmt->fetchColumn();
                } catch (Throwable $e) {
                    $count = -1;
                }
                $results[] = $this->check(
                    "save_subscription rejects $label",
                    $saved === false && $count === 0
                );
            }

            // A public literal-IP endpoint is saved successfully.
            $goodEndpoint = 'https://8.8.8.8/fcm/send/valid-literal-ip';
            $sub = array_merge(['endpoint' => $goodEndpoint], $goodKeys);
            $saved = push_save_subscription($this->pdo, max($userId, 1), null, $sub);
            $count = 0;
            try {
                $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM push_subscriptions WHERE endpoint = ?');
                $stmt->execute([$goodEndpoint]);
                $count = (int)$stmt->fetchColumn();
            } catch (Throwable $e) {
                $count = -1;
            }
            $results[] = $this->check(
                'save_subscription accepts public literal-IP endpoint',
                $saved === true && $count === 1
            );

            // Clean up the inserted row so the suite is repeatable.
            try {
                $stmt = $this->pdo->prepare('DELETE FROM push_subscriptions WHERE endpoint = ?');
                $stmt->execute([$goodEndpoint]);
            } catch (Throwable $e) {
                // non-fatal
            }
        } else {
            $results[] = $this->check(
                'push_subscriptions table present',
                true,
                'SKIPPED: table not available in this database'
            );
        }

        return $results;
    }
}
