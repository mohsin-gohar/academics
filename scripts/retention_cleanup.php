<?php
/**
 * Records retention cleanup (owner decision applied: configurable retention
 * period, default 365 days).
 *
 * Deletes rows older than RETENTION_DAYS (default 365) from the audit /
 * security tables that carry a created_at column:
 *   activity_logs, login_attempts, contact_messages, documents
 *
 * Set RETENTION_DRY_RUN=1 to only report what would be deleted.
 * Usage: php scripts/retention_cleanup.php
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only'); }
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/tenant.php';
require __DIR__ . '/../config/db.php';

$days = (int) (getenv('RETENTION_DAYS') ?: '365');
$dryRun = (getenv('RETENTION_DRY_RUN') === '1');
$tables = ['activity_logs', 'login_attempts', 'contact_messages', 'documents'];

echo "Retention cleanup: deleting rows older than {$days} day(s)" . PHP_EOL;
if ($dryRun) { echo "Dry run: no rows will be deleted." . PHP_EOL; }

foreach ($tables as $table) {
    $columns = $pdo->query("SHOW COLUMNS FROM `" . $table . "`")->fetchAll(PDO::FETCH_ASSOC);
    $timeColumn = null;
    foreach (['created_at', 'updated_at', 'attempted_at', 'last_activity', 'timestamp'] as $candidate) {
        foreach ($columns as $col) {
            if ($col['Field'] === $candidate) { $timeColumn = $candidate; break 2; }
        }
    }
    if ($timeColumn === null) {
        echo "  {$table}: no timestamp column found, skipped" . PHP_EOL;
        continue;
    }
    $cutoff = date('Y-m-d H:i:s', strtotime("-{$days} days"));
    $selectSql = "SELECT COUNT(*) AS c FROM `{$table}` WHERE `{$timeColumn}` < '{$cutoff}'";
    $deleteSql = "DELETE FROM `{$table}` WHERE `{$timeColumn}` < '{$cutoff}'";
    $count = (int) $pdo->query($selectSql)->fetchColumn();
    echo "  {$table} (column `{$timeColumn}`): {$count} rows older than {$cutoff}" . PHP_EOL;
    if (!$dryRun && $count > 0) {
        $pdo->exec($deleteSql);
        echo "    deleted" . PHP_EOL;
    }
}

echo "Done." . PHP_EOL;
