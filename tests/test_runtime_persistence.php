<?php

require_once __DIR__ . '/../includes/tenant.php';

class TestRuntimePersistenceSuite
{
    public function __construct(private PDO $pdo)
    {
    }

    public function run(): array
    {
        $results = [];
        $sessionId = bin2hex(random_bytes(32));
        $sessionPayload = 'persistent-session-test-' . bin2hex(random_bytes(8));
        $firstHandler = new DatabaseSessionHandler($this->pdo);
        $initialRead = false;
        $writeSucceeded = false;

        try {
            $firstHandler->open('', 'PHPSESSID');
            $initialRead = $firstHandler->read($sessionId) === '';
            $writeSucceeded = $firstHandler->write($sessionId, $sessionPayload);
        } catch (Throwable $exception) {
            error_log('Runtime persistence session test failed: ' . $exception->getMessage());
        } finally {
            $firstHandler->close();
        }

        $secondHandler = new DatabaseSessionHandler($this->pdo);
        $storedPayload = false;
        $validId = false;
        try {
            $secondHandler->open('', 'PHPSESSID');
            $storedPayload = $secondHandler->read($sessionId);
            $validId = $secondHandler->validateId($sessionId);
        } catch (Throwable $exception) {
            error_log('Runtime persistence session reload test failed: ' . $exception->getMessage());
        } finally {
            $secondHandler->destroy($sessionId);
            $secondHandler->close();
        }

        $results[] = [
            'name' => 'Database sessions persist between handler instances and validate existing IDs',
            'pass' => $initialRead && $writeSucceeded && $storedPayload === $sessionPayload && $validId,
        ];

        $cacheKey = 'runtime-test:' . bin2hex(random_bytes(16));
        $cacheValue = ['message' => 'persistent cache test', 'count' => 7];
        $cacheWrite = cache_set($cacheKey, $cacheValue, 60);
        $cacheRead = cache_get($cacheKey);
        cache_forget($cacheKey);

        $results[] = [
            'name' => 'Database cache entries persist and can be removed',
            'pass' => $cacheWrite && $cacheRead === $cacheValue && cache_get($cacheKey) === null,
        ];

        return $results;
    }
}
