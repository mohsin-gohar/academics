<?php

final class TenantCache
{
    public static function usingDatabase(): bool
    {
        $pdo = self::pdo();
        if (!$pdo) {
            return false;
        }

        try {
            $pdo->query('SELECT 1 FROM `app_cache` LIMIT 0');
            return true;
        } catch (Throwable $exception) {
            return false;
        }
    }

    public static function set(string $key, $value, int $ttl = 604800): bool
    {
        $pdo = self::pdo();
        if (!$pdo) {
            return false;
        }

        try {
            $payload = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
            $expiresAt = time() + max(1, min($ttl, 31536000));
            $cleanup = $pdo->prepare('DELETE FROM `app_cache` WHERE `expires_at` <= ?');
            $cleanup->execute([time()]);
            $statement = $pdo->prepare(
                'INSERT INTO `app_cache` (`cache_key`, `payload`, `expires_at`) VALUES (?, ?, ?) '
                . 'ON DUPLICATE KEY UPDATE `payload` = VALUES(`payload`), `expires_at` = VALUES(`expires_at`)'
            );
            return $statement->execute([hash('sha256', $key), $payload, $expiresAt]);
        } catch (Throwable $exception) {
            error_log('Database-backed cache write failed: ' . $exception->getMessage());
            return false;
        }
    }

    public static function get(string $key)
    {
        $pdo = self::pdo();
        if (!$pdo) {
            return null;
        }

        try {
            $statement = $pdo->prepare(
                'SELECT `payload` FROM `app_cache` WHERE `cache_key` = ? AND `expires_at` > ? LIMIT 1'
            );
            $statement->execute([hash('sha256', $key), time()]);
            $payload = $statement->fetchColumn();
            if ($payload === false) {
                return null;
            }

            return json_decode((string)$payload, true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable $exception) {
            error_log('Database-backed cache read failed: ' . $exception->getMessage());
            return null;
        }
    }

    public static function forget(string $key): void
    {
        $pdo = self::pdo();
        if (!$pdo) {
            return;
        }

        try {
            $statement = $pdo->prepare('DELETE FROM `app_cache` WHERE `cache_key` = ?');
            $statement->execute([hash('sha256', $key)]);
        } catch (Throwable $exception) {
            error_log('Database-backed cache delete failed: ' . $exception->getMessage());
        }
    }

    private static function pdo(): ?PDO
    {
        global $pdo;
        return $pdo instanceof PDO ? $pdo : null;
    }
}
