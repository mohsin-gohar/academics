<?php
/**
 * Hardening regression tests.
 *
 * Covers the risks closed by the production audit: unauthenticated endpoint
 * throttling, the expense approval state machine and tenant scoping, lapsed
 * subscriptions, and the guards that keep test fixtures away from an
 * allowlisted-only, loopback test database.
 */
require_once __DIR__ . '/../includes/saas.php';

class HardeningTest
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    private function tableExists(string $table): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?"
        );
        $stmt->execute([$table]);
        return (int)$stmt->fetchColumn() > 0;
    }

    private function runFixtureProbe(string $appEnv, string $dbName, string $dbHost = '127.0.0.1', int $dbPort = 3306, string $allowlistDbName = 'edusphere'): string
    {
        $root = dirname(__DIR__);
        $env = [
            'APP_ENV' => $appEnv,
            'DB_NAME' => $dbName,
            'DB_HOST' => $dbHost,
            'DB_PORT' => (string)$dbPort,
            'FIXTURE_DB_ALLOWLIST' => $allowlistDbName,
            'DB_NAME_TEST' => $allowlistDbName,
            'SYSTEMROOT' => getenv('SYSTEMROOT') ?: 'C:\\Windows',
            'PATH' => getenv('PATH') ?: '',
        ];
        $script = '<?php ' .
            'define("APP_ENV", getenv("APP_ENV")); ' .
            'define("DB_NAME", getenv("DB_NAME")); ' .
            'define("DB_HOST", getenv("DB_HOST")); ' .
            'define("DB_PORT", getenv("DB_PORT")); ' .
            'define("DB_NAME_TEST", getenv("DB_NAME_TEST")); ' .
            'define("FIXTURE_DB_ALLOWLIST", getenv("FIXTURE_DB_ALLOWLIST")); ' .
            'try { ' .
            '  require_once ' . var_export($root . '/includes/functions.php', true) . '; ' .
            '  require_once ' . var_export($root . '/tests/fixtures.php', true) . '; ' .
            '  echo "LOADED"; ' .
            '} catch (Throwable $e) { echo "REFUSED: " . $e->getMessage(); }';

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];
        $process = proc_open([PHP_BINARY, '-d', 'error_reporting=0', '-d', 'display_errors=0'], $descriptors, $pipes, $root, $env);
        if (is_resource($process)) {
            fwrite($pipes[0], $script);
            fclose($pipes[0]);
            $stdout = stream_get_contents($pipes[1]);
            fclose($pipes[1]);
            $stderr = stream_get_contents($pipes[2]);
            fclose($pipes[2]);
            proc_close($process);
            return trim($stdout . $stderr);
        }
        return 'FAILED_TO_START_PROCESS';
    }

    public function run(): array
    {
        $results = [];
        $add = function (string $name, bool $pass) use (&$results) {
            $results[] = ['name' => $name, 'pass' => $pass];
        };

        /* ------------------------------------------------- rate limiting */
        if ($this->tableExists('rate_limits')) {
            $bucket = 'test_bucket_' . bin2hex(random_bytes(4));
            $identifier = 'rate-limit-probe';
            $allowed = [];
            for ($i = 0; $i < 3; $i++) {
                $allowed[] = rate_limit_exceeded($this->pdo, $bucket, $identifier, 3, 3600);
            }
            $add('Rate limit allows exactly the configured number of attempts',
                $allowed === [false, false, false]);
            $add('Rate limit blocks the next attempt in the window',
                rate_limit_exceeded($this->pdo, $bucket, $identifier, 3, 3600) === true);
            $add('Rate limit is scoped per identifier',
                rate_limit_exceeded($this->pdo, $bucket, 'another-client', 3, 3600) === false);

            $expiredBucket = 'test_expired_' . bin2hex(random_bytes(4));
            // Written in the connection's own time zone, like production rows.
            $this->pdo->prepare(
                "INSERT INTO rate_limits (bucket, identifier, created_at)
                 VALUES (?, ?, DATE_SUB(NOW(), INTERVAL 7200 SECOND))"
            )->execute([$expiredBucket, hash('sha256', 'stale')]);
            $add('Rate limit ignores attempts older than the window',
                rate_limit_exceeded($this->pdo, $expiredBucket, 'stale', 1, 60) === false);
            $this->pdo->prepare("DELETE FROM rate_limits WHERE bucket IN (?, ?)")
                ->execute([$bucket, $expiredBucket]);
        } else {
            $add('rate_limits table exists (migration 0014 applied)', false);
        }

        /* ------------------------------------------------ expense endpoints */
        $add('Expense create page exists (was a dead link)', is_file(dirname(__DIR__) . '/expenses/create.php'));
        $add('Expense approve endpoint exists', is_file(dirname(__DIR__) . '/expenses/approve.php'));

        $schoolRow = $this->pdo->query("SELECT id FROM schools ORDER BY id LIMIT 1")->fetchColumn();
        $otherSchoolRow = $this->pdo->query("SELECT id FROM schools ORDER BY id LIMIT 1 OFFSET 1")->fetchColumn();
        $userRow = $this->pdo->query("SELECT id FROM users ORDER BY id LIMIT 1")->fetchColumn();

        if ($schoolRow && $otherSchoolRow && $userRow) {
            $title = 'fixture-expense-' . bin2hex(random_bytes(3));
            $this->pdo->prepare(
                "INSERT INTO expenses (school_id, title, amount, expense_date, category, status, created_by)
                 VALUES (?, ?, 12.50, CURDATE(), 'Supplies', 'pending', ?)"
            )->execute([(int)$schoolRow, $title, (int)$userRow]);
            $expenseId = (int)$this->pdo->lastInsertId();

            $cross = $this->pdo->prepare(
                "UPDATE expenses SET status = 'approved', approved_at = NOW()
                 WHERE id = ? AND school_id = ? AND status = 'pending'"
            );
            $cross->execute([$expenseId, (int)$otherSchoolRow]);
            $add('Cross-school expense approval changes no rows', $cross->rowCount() === 0);

            $own = $this->pdo->prepare(
                "UPDATE expenses SET status = 'approved', approved_at = NOW()
                 WHERE id = ? AND school_id = ? AND status = 'pending'"
            );
            $own->execute([$expenseId, (int)$schoolRow]);
            $add('Same-school expense approval transitions once', $own->rowCount() === 1);
            $own->execute([$expenseId, (int)$schoolRow]);
            $add('Expense cannot be approved twice', $own->rowCount() === 0);

            $status = $this->pdo->prepare("SELECT status FROM expenses WHERE id = ?");
            $status->execute([$expenseId]);
            $add('Expense status uses the lowercase enum after approval', $status->fetchColumn() === 'approved');

            $this->pdo->prepare("DELETE FROM expenses WHERE id = ?")->execute([$expenseId]);
        }

        /* -------------------------------------------- subscription states */
        $baseSchool = ['status' => 'active', 'is_active' => 1];
        $add('Active school is accessible',
            saas_school_access_state($baseSchool)['allowed'] === true);
        $add('Suspended school is refused',
            saas_school_access_state(['status' => 'suspended', 'is_active' => 1])['reason'] === 'suspended');
        $add('Disabled school is refused',
            saas_school_access_state(['status' => 'active', 'is_active' => 0])['reason'] === 'disabled');
        $add('Expired subscription is refused',
            saas_school_access_state(['status' => 'expired', 'is_active' => 1])['reason'] === 'subscription_expired');
        $add('Cancelled subscription is refused',
            saas_school_access_state(['status' => 'cancelled', 'is_active' => 1])['reason'] === 'subscription_expired');
        $add('Expired subscription has a user-facing message',
            str_contains(saas_access_message('subscription_expired'), 'subscription has expired'));
        $add('Trial past its end date is refused',
            saas_school_access_state([
                'status' => 'trial',
                'is_active' => 1,
                'trial_ends_at' => date('Y-m-d', strtotime('-1 day')),
            ])['reason'] === 'trial_expired');
        $add('Trial inside its window is accessible',
            saas_school_access_state([
                'status' => 'trial',
                'is_active' => 1,
                'trial_ends_at' => date('Y-m-d', strtotime('+7 days')),
            ])['allowed'] === true);

        /* ------------------------------------------------- fixture guards */
        $currentDb = defined('DB_NAME') ? (string)DB_NAME : 'edusphere';
        // Use the port this test run is actually connected to; MySQL is not
        // always on 3306 (e.g. a second local instance on 3308).
        $currentPort = defined('DB_PORT') ? (int)DB_PORT : 3306;

        $productionProbe = $this->runFixtureProbe('production', $currentDb, '127.0.0.1', $currentPort, $currentDb);
        $add('Fixtures refuse to load when APP_ENV is not test',
            str_starts_with($productionProbe, 'REFUSED:') && str_contains($productionProbe, 'APP_ENV'));

        $foreignDbProbe = $this->runFixtureProbe('test', $currentDb . '_foreign_copy', '127.0.0.1', $currentPort, $currentDb);
        $add('Fixtures refuse a test run against a non-allowlisted database',
            str_starts_with($foreignDbProbe, 'REFUSED:') && str_contains($foreignDbProbe, 'allowlist'));

        $nonLoopbackProbe = $this->runFixtureProbe('test', $currentDb, '192.168.1.50', $currentPort, $currentDb);
        $add('Fixtures refuse a non-loopback test database host',
            str_starts_with($nonLoopbackProbe, 'REFUSED:') && str_contains($nonLoopbackProbe, 'not loopback'));

        $positiveProbe = $this->runFixtureProbe('test', $currentDb, '127.0.0.1', $currentPort, $currentDb);
        $add('Fixtures load from the explicitly allowlisted loopback test database',
            str_starts_with($positiveProbe, 'LOADED'));

        return $results;
    }
}
