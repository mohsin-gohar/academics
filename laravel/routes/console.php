<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

 
// Read-only deployment diagnostics. Never print connection details or secrets.
Artisan::command('academics:preflight', function () {
    $issues = 0;
    $fail = function (string $message) use (&$issues) {
        $issues++;
        $this->error($message);
    };

    $this->info('Academics Laravel deployment preflight');
    $this->line('PHP: '.PHP_VERSION);
    if (version_compare(PHP_VERSION, '8.2', '<')) {
        $fail('PHP 8.2 or newer is required.');
    }
    if (! config('app.key')) {
        $fail('Application key is not configured. Preserve the existing key for upgrades.');
    }
    if (config('app.env') !== 'production' || config('app.debug')) {
        $fail('Expected APP_ENV=production and APP_DEBUG=false.');
    }
    if (! str_starts_with((string) config('app.url'), 'https://')) {
        $fail('Expected HTTPS APP_URL.');
    }
    foreach ([storage_path(), storage_path('framework'), storage_path('logs'), base_path('bootstrap/cache')] as $directory) {
        if (! is_dir($directory) || ! is_writable($directory)) {
            $fail('A Laravel storage/cache directory is missing or not writable.');
        }
    }

    try {
        \Illuminate\Support\Facades\DB::connection()->getPdo();
        \Illuminate\Support\Facades\DB::select('SELECT 1');
        $this->info('Database connection: OK');

        $schema = \Illuminate\Support\Facades\Schema::getFacadeRoot();
        if ($schema->hasTable('schema_migrations') && ! $schema->hasTable('migrations')) {
            $fail('Legacy database detected. Do not run Laravel migrations against it; use a backed-up copy and a reviewed migration plan.');
        }
        foreach (['migrations', 'schools', 'users', 'students', 'courses', 'password_reset_tokens'] as $table) {
            if (! $schema->hasTable($table)) {
                $fail('Required Laravel table missing: '.$table);
            }
        }
        if (config('session.driver') === 'database' && ! $schema->hasTable(config('session.table', 'sessions'))) {
            $fail('Database session table missing.');
        }
        if (config('cache.default') === 'database' && ! $schema->hasTable(config('cache.stores.database.table', 'cache'))) {
            $fail('Database cache table missing.');
        }
    } catch (\Throwable $e) {
        // Error text may include hostnames, credentials, query values or paths.
        $driverCode = $e instanceof \PDOException ? ($e->errorInfo[1] ?? null) : null;
        $hint = match ($driverCode) {
            1045 => 'Authentication or database privileges rejected.',
            1049 => 'Database name is not recognized.',
            2002, 2003 => 'Could not reach the configured database server.',
            default => 'Check the private server error log and DB driver/configuration.',
        };
        $fail('Database preflight failed. '.$hint);
    }
    if (config('mail.enabled', true) && in_array(config('mail.default'), ['log', 'array'], true)) {
        $fail('Production password reset needs a working mail transport, not the log or array transport.');
    }
    if ($issues !== 0) {
        $this->error('Release blocked: '.$issues.' issue(s). No records were changed.');
        return 1;
    }
    $this->info('Basic preflight passes. Complete migration status and role-specific smoke tests before release.');
    return 0;
})->purpose('Check production configuration and read-only database connectivity');
