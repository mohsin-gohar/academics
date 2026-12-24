<?php
require __DIR__.'/../../laravel/vendor/autoload.php';
$app = require __DIR__.'/../../laravel/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => __DIR__.'/../../scratch/audit-browser.sqlite',
    'mail.default' => 'smtp', 'mail.from.address' => 'audit@example.test', 'mail.from.name' => 'Synthetic audit',
    'mail.mailers.smtp' => ['transport' => 'smtp', 'scheme' => 'smtp', 'url' => null, 'host' => '127.0.0.1', 'port' => 10293, 'username' => null, 'password' => null, 'timeout' => 5]]);
Illuminate\Support\Facades\DB::purge();
$user = App\Models\User::where('email', 'teacher@example.test')->firstOrFail();
Illuminate\Support\Facades\Password::deleteToken($user);
$status = Illuminate\Support\Facades\Password::sendResetLink(['email' => $user->email]);
if ($status !== Illuminate\Support\Facades\Password::RESET_LINK_SENT) { exit(1); }
echo "Synthetic reset notification sent to local SMTP sink.\n";
