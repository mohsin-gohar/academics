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
    if (! config('session.secure') || ! config('session.http_only')
        || ! in_array(config('session.same_site'), ['lax', 'strict'], true)) {
        $fail('Secure HttpOnly session cookies and a reviewed SameSite policy are required.');
    }
    if (! in_array(config('database.default'), ['mysql', 'mariadb'], true)) {
        $fail('Production release requires the reviewed MySQL or MariaDB connection.');
    }
    if (config('clerk.enabled') && ! app(\App\Services\ClerkAuthentication::class)->configured()) {
        $fail('Clerk is enabled but its production provider configuration is incomplete or invalid.');
    }
    if (is_file(public_path('hot'))) {
        $fail('Vite development-server marker must not be shipped.');
    }
    $manifest = public_path('build/manifest.json');
    $assetRoot = realpath(public_path('build'));
    $assets = is_file($manifest) ? json_decode((string) @file_get_contents($manifest), true) : null;
    if (! is_array($assets) || ! isset($assets['resources/css/app.css'], $assets['resources/js/app.js'], $assets['resources/js/clerk.js']) || $assetRoot === false) {
        $fail('Production Vite manifest or required entry points missing.');
    } else {
        foreach ($assets as $entry) {
            if (! is_array($entry) || ! is_string($entry['file'] ?? null)
                || ! is_array($entry['css'] ?? []) || ! is_array($entry['assets'] ?? [])
                || ! is_array($entry['imports'] ?? []) || ! is_array($entry['dynamicImports'] ?? [])) {
                $fail('Invalid Vite manifest entry.');
                break;
            }
            foreach ([...($entry['imports'] ?? []), ...($entry['dynamicImports'] ?? [])] as $import) {
                if (! is_string($import) || ! isset($assets[$import])) {
                    $fail('A Vite manifest import is missing or invalid.');
                    break 2;
                }
            }
            $files = [$entry['file'], ...($entry['css'] ?? []), ...($entry['assets'] ?? [])];
            foreach ($files as $relative) {
                $resolved = is_string($relative) ? realpath($assetRoot.DIRECTORY_SEPARATOR.$relative) : false;
                if ($resolved === false || ! str_starts_with($resolved, $assetRoot.DIRECTORY_SEPARATOR)
                    || ! is_file($resolved) || ! is_readable($resolved)) {
                    $fail('A Vite manifest asset is missing or invalid.');
                    break 2;
                }
            }
        }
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

        $schema = \Illuminate\Support\Facades\DB::connection()->getSchemaBuilder();
        if ($schema->hasTable('schema_migrations') || $schema->hasTable('user_invites')) {
            $fail('Legacy or mixed database detected. Do not run Laravel migrations against it; use a backed-up copy and a reviewed migration plan.');
        }
        foreach (['migrations', 'schools', 'users', 'students', 'courses', 'password_reset_tokens'] as $table) {
            if (! $schema->hasTable($table)) {
                $fail('Required Laravel table missing: '.$table);
            }
        }
        if ($schema->hasTable('migrations')) {
            $ran = \Illuminate\Support\Facades\DB::table('migrations')->pluck('migration')->all();
            foreach (glob(database_path('migrations/*.php')) ?: [] as $migration) {
                if (! in_array(basename($migration, '.php'), $ran, true)) {
                    $fail('A Laravel migration is pending or missing from history.');
                    break;
                }
            }
        }
        foreach (['users' => ['school_id', 'session_version'], 'schools' => ['school_name', 'is_active'],
            'school_group_branches' => ['school_id'], 'school_group_managers' => ['user_id']] as $table => $columns) {
            if (! $schema->hasTable($table) || ! $schema->hasColumns($table, $columns)) {
                $fail('Required current schema is missing or inconsistent: '.$table);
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
    if (config('mail.default') === 'log' || config('mail.default') === 'array') {
        $fail('Production password reset needs a working mail transport, not the log or array transport.');
    }
    if ($issues !== 0) {
        $this->error('Release blocked: '.$issues.' issue(s). No records were changed.');
        return 1;
    }
    $this->info('Basic preflight passes. Complete migration status and role-specific smoke tests before release.');
    return 0;
})->purpose('Check production configuration and read-only database connectivity');

// Rehearsal commands deliberately refuse production and non-SQLite databases.
Artisan::command('academics:sqlite-backup {name} {--disposable}', function () {
    if (! $this->option('disposable')) {
        $this->error('Confirm this is a disposable synthetic SQLite environment with --disposable.');
        return 1;
    }
    try {
        app(\App\Services\SqliteRecovery::class)->backup($this->argument('name'));
    } catch (\Throwable) {
        $this->error('Backup refused or failed. No existing recovery file was replaced.');
        return 1;
    }
    $this->info('Authenticated encrypted SQLite rehearsal backup created in private storage.');
    return 0;
})->purpose('Back up a disposable SQLite database into private encrypted storage');

Artisan::command('academics:sqlite-verify {archive} {--disposable}', function () {
    if (! $this->option('disposable')) {
        $this->error('Disposable confirmation required.');
        return 1;
    }
    try {
        app(\App\Services\SqliteRecovery::class)->verify($this->argument('archive'));
    } catch (\Throwable) {
        $this->error('Archive verification refused or failed.');
        return 1;
    }
    $this->info('Archive authentication and SQLite integrity verified.');
    return 0;
})->purpose('Verify a disposable SQLite rehearsal archive');

Artisan::command('academics:sqlite-restore {archive} {name} {--disposable}', function () {
    if (! $this->option('disposable')) {
        $this->error('Disposable confirmation required.');
        return 1;
    }
    try {
        app(\App\Services\SqliteRecovery::class)->restore($this->argument('archive'), $this->argument('name'));
    } catch (\Throwable) {
        $this->error('Restore refused or failed. No existing database was replaced.');
        return 1;
    }
    $this->info('Archive restored to a new private SQLite file; configured database unchanged.');
    return 0;
})->purpose('Restore a disposable archive to a new private SQLite file');
