<?php

final class DatabaseSessionHandler implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface
{
    private const LOCK_TIMEOUT_SECONDS = 15;

    private ?string $lockName = null;
    private ?string $lockedSessionId = null;

    public function __construct(private PDO $pdo)
    {
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return $this->releaseLock();
    }

    public function read(string $id): string|false
    {
        if (!$this->acquireLock($id)) {
            return false;
        }

        try {
            $statement = $this->pdo->prepare(
                'SELECT `payload` FROM `app_sessions` WHERE `session_id` = ? AND `expires_at` > ? LIMIT 1'
            );
            $statement->execute([$id, time()]);
            $payload = $statement->fetchColumn();
            return $payload === false ? '' : (string)$payload;
        } catch (Throwable $exception) {
            error_log('Database-backed session read failed: ' . $exception->getMessage());
            return false;
        }
    }

    public function write(string $id, string $data): bool
    {
        if (!$this->acquireLock($id)) {
            return false;
        }

        try {
            $expiresAt = time() + max(1, (int)ini_get('session.gc_maxlifetime'));
            $statement = $this->pdo->prepare(
                'INSERT INTO `app_sessions` (`session_id`, `payload`, `expires_at`) VALUES (?, ?, ?) '
                . 'ON DUPLICATE KEY UPDATE `payload` = VALUES(`payload`), `expires_at` = VALUES(`expires_at`)'
            );
            return $statement->execute([$id, $data, $expiresAt]);
        } catch (Throwable $exception) {
            error_log('Database-backed session write failed: ' . $exception->getMessage());
            return false;
        }
    }

    public function destroy(string $id): bool
    {
        try {
            $statement = $this->pdo->prepare('DELETE FROM `app_sessions` WHERE `session_id` = ?');
            return $statement->execute([$id]);
        } catch (Throwable $exception) {
            error_log('Database-backed session delete failed: ' . $exception->getMessage());
            return false;
        }
    }

    public function gc(int $max_lifetime): int|false
    {
        try {
            $statement = $this->pdo->prepare('DELETE FROM `app_sessions` WHERE `expires_at` <= ?');
            $statement->execute([time()]);
            return $statement->rowCount();
        } catch (Throwable $exception) {
            error_log('Database-backed session cleanup failed: ' . $exception->getMessage());
            return false;
        }
    }

    public function validateId(string $id): bool
    {
        try {
            $statement = $this->pdo->prepare(
                'SELECT 1 FROM `app_sessions` WHERE `session_id` = ? AND `expires_at` > ? LIMIT 1'
            );
            $statement->execute([$id, time()]);
            return (bool)$statement->fetchColumn();
        } catch (Throwable $exception) {
            error_log('Database-backed session validation failed: ' . $exception->getMessage());
            return false;
        }
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        if (!$this->acquireLock($id)) {
            return false;
        }

        try {
            $expiresAt = time() + max(1, (int)ini_get('session.gc_maxlifetime'));
            $statement = $this->pdo->prepare(
                'UPDATE `app_sessions` SET `expires_at` = ? WHERE `session_id` = ? AND `expires_at` > ?'
            );
            $statement->execute([$expiresAt, $id, time()]);
            return $statement->rowCount() > 0 || $this->write($id, $data);
        } catch (Throwable $exception) {
            error_log('Database-backed session timestamp update failed: ' . $exception->getMessage());
            return false;
        }
    }

    private function acquireLock(string $id): bool
    {
        if ($this->lockName !== null && $this->lockedSessionId === $id) {
            return true;
        }
        if ($this->lockName !== null && !$this->releaseLock()) {
            return false;
        }

        $lockName = 'sess:' . substr(hash('sha256', $id), 0, 56);
        try {
            $statement = $this->pdo->prepare('SELECT GET_LOCK(?, ?)');
            $statement->execute([$lockName, self::LOCK_TIMEOUT_SECONDS]);
            if ((int)$statement->fetchColumn() !== 1) {
                return false;
            }

            $this->lockName = $lockName;
            $this->lockedSessionId = $id;
            return true;
        } catch (Throwable $exception) {
            error_log('Database-backed session lock acquisition failed: ' . $exception->getMessage());
            return false;
        }
    }

    private function releaseLock(): bool
    {
        if ($this->lockName === null) {
            return true;
        }

        try {
            $statement = $this->pdo->prepare('SELECT RELEASE_LOCK(?)');
            $statement->execute([$this->lockName]);
            $statement->fetchColumn();
            $this->lockName = null;
            $this->lockedSessionId = null;
            return true;
        } catch (Throwable $exception) {
            error_log('Database-backed session lock release failed: ' . $exception->getMessage());
            return false;
        }
    }
}
