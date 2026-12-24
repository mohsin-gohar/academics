<?php
// Synthetic disposable data only. Explicit connection prevents use of .env DB.
require __DIR__.'/../../laravel/vendor/autoload.php';
$app = require __DIR__.'/../../laravel/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$path = __DIR__.'/../../scratch/audit-browser.sqlite';
if (file_exists($path)) { throw new RuntimeException('Fixture already exists; refusing to overwrite.'); }
touch($path);
config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => $path]);
Illuminate\Support\Facades\DB::purge();
Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
$school = App\Models\School::create(['school_name' => 'Synthetic Audit School', 'school_code' => 'BROWSER-AUDIT', 'school_email' => 'school@example.test', 'owner_name' => 'Synthetic', 'status' => 'active', 'is_active' => 1]);
foreach (['school_admin', 'teacher', 'student', 'parent', 'accountant', 'hr_manager', 'librarian', 'transport_manager', 'principal', 'super_admin'] as $role) {
    $user = App\Models\User::create(['full_name' => 'Synthetic '.$role, 'email' => $role.'@example.test', 'password' => bcrypt('AuditOnly12345'), 'role' => $role, 'school_id' => $role === 'super_admin' ? null : $school->id, 'is_active' => 1]);
    if ($role === 'student') {
        App\Models\Student::create(['school_id' => $school->id, 'user_id' => $user->id, 'full_name' => 'Synthetic Student', 'student_number' => 'AUD-001', 'email' => $user->email, 'status' => 'Active']);
    }
}
echo "Synthetic SQLite fixture ready.\n";
