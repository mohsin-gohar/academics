<?php

use App\Http\Controllers\Accountant\FinanceDeskController;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\School;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Process;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

if (! $app->environment('testing') || getenv('GITHUB_ACTIONS') !== 'true'
    || config('database.default') !== 'mysql' || config('database.connections.mysql.host') !== '127.0.0.1'
    || config('database.connections.mysql.database') !== 'academics_ci'
    || config('database.connections.mysql.url') || ! getenv('QA_PASSWORD')) {
    exit(1);
}

if (($argv[1] ?? '') === 'volume') {
    $school = School::where('school_code', 'RELEASE')->sole();
    foreach (array_chunk(range(1, 10000), 500) as $batch) {
        Student::insert(array_map(fn ($i) => [
            'school_id' => $school->id, 'student_number' => sprintf('LOAD%05d', $i),
            'full_name' => sprintf('Load Student %05d', $i), 'status' => 'Active',
            'email' => "load$i@example.test",
        ], $batch));
    }
    School::insert(array_map(fn ($i) => [
        'school_name' => sprintf('Load Campus %03d', $i), 'school_code' => "LC$i",
        'school_email' => "campus$i@example.test", 'owner_name' => 'Test Owner',
        'status' => 'active', 'is_active' => 1,
    ], range(1, 100)));
    exit;
}

if (isset($argv[1])) {
    Auth::setUser(User::whereEmail('person@example.test')->firstOrFail());
    $invoice = Invoice::sole();
    touch($argv[2].$argv[3]);
    $deadline = time() + 15;
    while (! is_file($argv[2])) {
        if (time() > $deadline) {
            exit(1);
        }
        usleep(1000);
    }
    try {
        app(FinanceDeskController::class)->storePayment(Request::create('/accountant/payment', 'POST', [
            'invoice_id' => $invoice->id, 'request_id' => $argv[1],
            'amount' => '6.00', 'method' => 'cash', 'payment_date' => today()->toDateString(),
        ]));
        echo "accepted\n";
    } catch (ValidationException $e) {
        if (! isset($e->errors()['amount'])) {
            throw $e;
        }
        echo "rejected\n";
    }
    exit;
}

$school = School::create([
    'school_name' => 'Release Test School',
    'school_code' => 'RELEASE',
    'school_email' => 'school@example.test',
    'owner_name' => 'Test Owner',
    'status' => 'active',
    'is_active' => 1,
]);

$user = User::create([
    'school_id' => $school->id,
    'full_name' => 'Release Test Account',
    'email' => 'person@example.test',
    'role' => 'accountant',
    'is_active' => 1,
    'password' => Hash::make(getenv('QA_PASSWORD')),
    'session_version' => 'old-version',
]);

$student = Student::create([
    'school_id' => $user->school_id, 'student_number' => 'QA1',
    'full_name' => 'Test Student', 'email' => 'student@example.test', 'status' => 'Active',
]);

Auth::setUser($user);
app(FinanceDeskController::class)->store(Request::create('/accountant/fees', 'POST', [
    'student_id' => $student->id, 'title' => 'Race', 'amount' => '10.00', 'due_date' => today()->toDateString(),
]));

$barrier = storage_path('framework/'.bin2hex(random_bytes(16)));
foreach ([0, 1] as $i) {
    $workers[$i] = new Process([PHP_BINARY, __FILE__, (string) Illuminate\Support\Str::uuid(), $barrier, (string) $i]);
    $workers[$i]->start();
}
$deadline = time() + 12;
while (! is_file($barrier.'0') || ! is_file($barrier.'1')) {
    if (time() > $deadline) {
        throw new RuntimeException('Worker failed to initialize');
    }
    usleep(1000);
}
touch($barrier);
$results = [];
foreach ($workers as $worker) {
    if ($worker->wait() !== 0) {
        throw new RuntimeException('Payment worker failed');
    }
    $results[] = trim($worker->getOutput());
}
unlink($barrier.'0');
unlink($barrier.'1');
unlink($barrier);
sort($results);
if ($results !== ['accepted', 'rejected'] || (float) Payment::sole()->amount !== 6.0) {
    throw new RuntimeException('Concurrent payments exceeded expected result');
}
echo "Concurrent payments passed\n";

foreach (['super_admin', 'school_admin', 'admin', 'principal', 'hr_manager', 'librarian',
          'transport_manager', 'teacher', 'student', 'parent'] as $role) {
    $account = $user->replicate();
    $account->role = $role;
    $account->email = $role.'@example.test';
    $account->save();
    if ($role === 'student') {
        $student->update(['user_id' => $account->id]);
    }
    if ($role === 'parent') {
        App\Models\ParentStudent::create([
            'school_id' => $school->id, 'parent_id' => $account->id,
            'student_id' => $student->id, 'relationship' => 'Parent',
        ]);
    }
}

$teacher = User::where('role', 'teacher')->sole();
$course = App\Models\Course::create([
    'school_id' => $school->id, 'course_code' => 'QA101', 'course_name' => 'Practice',
    'instructor_id' => $teacher->id, 'created_by' => $teacher->id,
]);
App\Models\Enrollment::create([
    'student_id' => $student->id, 'course_id' => $course->id, 'school_id' => $school->id,
    'status' => 'Enrolled', 'enrollment_date' => today(),
]);
