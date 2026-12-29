<?php
declare(strict_types=1);

/** Credentials for disposable local QA only. Never include defaults or real deployment logins. */
function requireIsolatedQaFixture(): void
{
    $env = strtolower((string) getenv('APP_ENV'));
    $name = (string) (getenv('DB_NAME_TEST') ?: getenv('DB_NAME'));
    $allow = array_filter(array_map('trim', explode(',', (string) (getenv('FIXTURE_DB_ALLOWLIST') ?: getenv('DB_NAME_TEST') ?: ''))));
    $host = (string) getenv('DB_HOST');
    if (PHP_SAPI !== 'cli' || !in_array($env, ['test', 'testing'], true)
        || $name === '' || !in_array($name, $allow, true)
        || preg_match('/prod|live|production/i', $name)
        || !in_array($host, ['127.0.0.1', 'localhost', '::1'], true)) {
        throw new RuntimeException('QA requires an explicit allowlisted loopback synthetic database.');
    }
}

function requireLoopbackQaUrl(string $url): void
{
    $parts = parse_url($url);
    if (!is_array($parts) || !in_array($parts['scheme'] ?? '', ['http', 'https'], true)
        || !in_array($parts['host'] ?? '', ['localhost', '127.0.0.1', '::1', '[::1]'], true)
        || isset($parts['user']) || isset($parts['pass'])) {
        throw new RuntimeException('QA requires a loopback fixture HTTP server.');
    }
}

function qaFixtureCredentials(string $role): array
{
    if (!preg_match('/^[A-Z_]+$/D', $role)) throw new InvalidArgumentException('Invalid fixture role.');
    $prefix = 'ACADEMICS_QA_'.$role;
    $email = getenv($prefix.'_EMAIL');
    $password = getenv($prefix.'_PASSWORD');
    if (!is_string($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || !is_string($password) || $password === '') {
        throw new RuntimeException('Set '.$prefix.'_EMAIL and '.$prefix.'_PASSWORD for an isolated synthetic account.');
    }
    return [$email, $password];
}
