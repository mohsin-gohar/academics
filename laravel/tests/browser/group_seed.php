<?php

if (getenv('APP_ENV') !== 'testing' || getenv('DB_CONNECTION') !== 'sqlite'
    || basename(getenv('DB_DATABASE') ?: '') !== 'qa.sqlite' || ! getenv('QA_PASSWORD')) {
    throw new RuntimeException('Only a disposable QA SQLite database is allowed.');
}
require $argv[1].'/vendor/autoload.php';
$app = require $argv[1].'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\School;
use App\Models\Student;
use App\Models\User;

if (School::exists() || User::exists()) {
    throw new RuntimeException('QA database must be empty.');
}
User::create(['school_id' => null, 'full_name' => 'QA Platform', 'email' => 'platform@example.test',
    'password' => bcrypt(getenv('QA_PASSWORD')), 'role' => 'super_admin', 'is_active' => true]);
foreach (['A' => 1, 'B' => 2, 'C' => 3] as $code => $count) {
    $school = School::create(['school_name' => 'QA Campus '.$code, 'school_code' => 'QA-'.$code,
        'school_email' => 'campus'.strtolower($code).'@example.test', 'owner_name' => 'QA Owner',
        'status' => 'active', 'is_active' => true]);
    User::create(['school_id' => $school->id, 'full_name' => 'QA Campus '.$code.' Admin',
        'email' => 'admin'.strtolower($code).'@example.test', 'password' => bcrypt(getenv('QA_PASSWORD')),
        'role' => 'school_admin', 'is_active' => true]);
    for ($i = 1; $i <= $count; $i++) {
        Student::create(['school_id' => $school->id, 'student_number' => 'QA-'.$code.'-'.$i,
            'full_name' => 'Synthetic '.$code.' Pupil '.$i, 'email' => strtolower($code).$i.'@example.test',
            'status' => 'Active']);
    }
}
