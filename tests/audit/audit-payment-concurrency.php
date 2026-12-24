<?php
require __DIR__.'/../../laravel/vendor/autoload.php';
$app = require __DIR__.'/../../laravel/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['database.default' => 'mysql', 'database.connections.mysql.host' => '127.0.0.1',
    'database.connections.mysql.port' => 33319, 'database.connections.mysql.database' => 'academics_audit_test',
    'database.connections.mysql.username' => 'root', 'database.connections.mysql.password' => '',
    'session.driver' => 'array', 'cache.default' => 'array']);
Illuminate\Support\Facades\DB::purge();
$mode = $argv[1];
if ($mode === 'setup') {
    $school = App\Models\School::create(['school_name' => 'Concurrency Audit', 'school_code' => 'CON-'.time(), 'school_email' => 'con@example.test', 'owner_name' => 'Synthetic', 'status' => 'active', 'is_active' => 1]);
    $user = App\Models\User::create(['school_id' => $school->id, 'full_name' => 'Synthetic Accountant', 'email' => 'con-'.time().'@example.test', 'password' => bcrypt('SyntheticOnly123'), 'role' => 'accountant', 'is_active' => 1]);
    $student = App\Models\Student::create(['school_id' => $school->id, 'full_name' => 'Synthetic', 'student_number' => 'CON-'.time(), 'email' => 'con@example.test', 'status' => 'Active']);
    $ids = [];
    foreach ([1, 2] as $n) { $ids[] = App\Models\Invoice::create(['school_id' => $school->id, 'student_id' => $student->id, 'invoice_number' => 'CON-'.time().'-'.$n, 'title' => 'Concurrency', 'amount' => 100, 'issued_at' => now(), 'status' => 'unpaid'])->id; }
    echo json_encode(['user' => $user->id, 'invoices' => $ids]);
} elseif ($mode === 'pay') {
    Illuminate\Support\Facades\Auth::setUser(App\Models\User::findOrFail($argv[2]));
    $request = Illuminate\Http\Request::create('/accountant/payment', 'POST', ['invoice_id' => $argv[3], 'request_id' => $argv[4], 'amount' => $argv[5], 'payment_date' => date('Y-m-d'), 'method' => 'cash']);
    $request->setLaravelSession($app['session']->driver());
    $app->instance('request', $request);
    try { (new App\Http\Controllers\Accountant\FinanceDeskController)->storePayment($request); echo 'accepted'; }
    catch (Illuminate\Validation\ValidationException $e) { echo 'rejected'; }
} else {
    $rows = [];
    foreach (array_slice($argv, 2) as $id) { $rows[] = ['count' => App\Models\Payment::where('invoice_id', $id)->count(), 'total' => (float) App\Models\Payment::where('invoice_id', $id)->sum('amount')]; }
    echo json_encode($rows);
}
