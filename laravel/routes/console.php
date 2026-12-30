<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Only expired password-reset tokens are cleared; no school/financial records are pruned.
Schedule::command('auth:clear-resets')->hourly()->withoutOverlapping(10);
Schedule::command('academics:mark-overdue-invoices')->dailyAt('00:15')->withoutOverlapping(15);

Artisan::command('academics:mark-overdue-invoices', function () {
    $count = \App\Models\Invoice::where('status', 'unpaid')
        ->whereNotNull('due_date')
        ->whereDate('due_date', '<', today())
        ->update(['status' => 'overdue']);
    $this->info("Marked {$count} past-due unpaid invoice(s) as overdue.");
    return 0;
})->purpose('Transition past-due unpaid invoices to overdue status');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

 
// Read-only deployment diagnostics. Never print connection details or secrets.
$releasePreflight = function (bool $demo = false) {
    $issues = 0;
    $fail = function (string $message) use (&$issues) {
        $issues++;
        $this->error($message);
    };

    $this->info($demo ? 'Academics temporary-host demo preflight (not production)' : 'Academics Laravel deployment preflight');
    if ($demo) {
        if (config('app.academics_demo') !== true
            || rtrim((string) config('app.url'), '/') !== 'https://sturdy-seashell-dragonfly-19.hostingersite.com'
            || config('mail.default') !== 'array' || config('clerk.enabled') || config('queue.default') !== 'sync') {
            $fail('Demo release requires the exact approved temporary URL, explicit demo mode, array mail, sync queue and disabled Clerk.');
        }
    } elseif (config('app.academics_demo') === true) {
        $fail('Demo mode cannot pass production preflight.');
    }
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
    if (config('turnstile.enabled') && ! app(\App\Services\TurnstileVerification::class)->configured()) {
        $fail('Turnstile is enabled but its hostname or provider configuration is invalid.');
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
            $expected = array_map(fn ($migration) => basename($migration, '.php'),
                glob(database_path('migrations/*.php')) ?: []);
            if (array_diff($expected, $ran)) {
                $fail('A Laravel migration is pending or missing from history.');
            }
            $extra = array_values(array_diff($ran, $expected));
            if ($extra && ! \App\Services\HostedMigrationLineage::recognizedAndReconciled($extra, $ran)) {
                $fail('Prior-branch or unknown migration history requires reviewed schema reconciliation on an isolated backup clone.');
            }
        }
        foreach (['users' => ['school_id', 'session_version'], 'schools' => ['school_name', 'is_active'],
            'school_group_branches' => ['school_id'], 'school_group_managers' => ['user_id'],
            'academic_terms' => ['school_id', 'code'], 'academic_programs' => ['school_id', 'program_code'],
            'grading_scales' => ['school_id', 'grade_letter'], 'student_certificates' => ['school_id', 'verification_code'],
            'course_attendance' => ['school_id', 'course_id', 'student_id'], 'invoice_installments' => ['school_id', 'invoice_id']] as $table => $columns) {
            if (! $schema->hasTable($table) || ! $schema->hasColumns($table, $columns)) {
                $fail('Required current schema is missing or inconsistent: '.$table);
            }
        }
        if ($schema->hasTable('courses') && ! \App\Services\HostedMigrationLineage::index('courses', 'courses_school_id_course_code_unique', ['school_id', 'course_code'])) {
            $fail('Course code uniqueness must be scoped to each school.');
        }
        if ($schema->hasTable('students')) {
            $studentColumns = collect($schema->getColumns('students'))->keyBy('name');
            foreach (['user_id','enrollment_date'] as $column) {
                if (!($studentColumns->get($column)['nullable'] ?? false)) {
                    $fail('Student column nullability requires historical reconciliation: '.$column);
                }
            }
        }
        if (config('session.driver') === 'database' && ! $schema->hasTable(config('session.table', 'sessions'))) {
            $fail('Database session table missing.');
        }
        if (config('cache.default') === 'database' && ! $schema->hasTable(config('cache.stores.database.table', 'cache'))) {
            $fail('Database cache table missing.');
        }
        $queue = config('queue.default');
        $queueConfig = is_string($queue) ? config('queue.connections.'.$queue) : null;
        if (! is_array($queueConfig) || ! in_array($queueConfig['driver'] ?? null, ['sync', 'database', 'redis', 'sqs', 'beanstalkd'], true)) {
            $fail('Queue driver is missing or unsupported.');
        } elseif ($queueConfig['driver'] === 'database') {
            $connection = $queueConfig['connection'] ?? config('database.default');
            if ($connection !== config('database.default')) {
                $fail('A separate database queue connection requires reviewed connectivity verification.');
            } else {
                $table = $queueConfig['table'] ?? 'jobs';
                if (! is_string($table) || $table === '' || ! $schema->hasTable($table)) {
                    $fail('Database queue jobs table missing.');
                }
            }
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
    if (! $demo && ! \App\Services\ProductionMailPolicy::permitsDelivery(config('mail.default'), config('mail.mailers'))) {
        $fail('Production password reset needs a working mail transport; log, array, invalid or cyclic fallback transports are not allowed.');
    }
    if ($issues !== 0) {
        $this->error('Release blocked: '.$issues.' issue(s). No records were changed.');
        return 1;
    }
    $this->info($demo ? 'Demo preflight passes; email recovery and Clerk are disabled. Not production-ready.' : 'Basic preflight passes. Complete migration status and role-specific smoke tests before release.');
    return 0;
};

Artisan::command('academics:preflight', function () use ($releasePreflight) {
    return $releasePreflight->call($this, false);
})->purpose('Check production configuration and read-only database connectivity');

Artisan::command('academics:demo-preflight', function () use ($releasePreflight) {
    return $releasePreflight->call($this, true);
})->purpose('Check explicitly limited temporary-host demo; never certifies production');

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
