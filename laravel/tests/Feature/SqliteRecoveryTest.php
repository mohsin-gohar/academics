<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use PDO;
use Tests\TestCase;

class SqliteRecoveryTest extends TestCase
{
    public function test_disposable_snapshot_round_trip_and_refusal_paths(): void
    {
        $name = 'qa-'.bin2hex(random_bytes(8));
        $dir = storage_path('app/private/academics-recovery');
        $source = tempnam(sys_get_temp_dir(), 'acad-qa-');
        $archive = "$dir/$name.acbackup";
        $restored = "$dir/$name.sqlite";
        $broken = "$dir/$name-broken.acbackup";
        $other = "$dir/$name-other.sqlite";
        $default = config('database.default');
        $key = 'base64:'.base64_encode(random_bytes(32));
        $pdo = new PDO('sqlite:'.$source);
        // Synthetic fixture with evidence of rows crossing chunk boundaries.
        $pdo->exec('CREATE TABLE migrations (id INTEGER PRIMARY KEY); CREATE TABLE schools (id INTEGER PRIMARY KEY, name TEXT); CREATE TABLE users (id INTEGER PRIMARY KEY, school_id INTEGER, payload BLOB); INSERT INTO schools VALUES (1, "Synthetic A"), (2, "Synthetic B")');
        $payload = random_bytes(180000);
        $insert = $pdo->prepare('INSERT INTO users VALUES (1, 2, ?)');
        $insert->bindValue(1, $payload, PDO::PARAM_LOB);
        $insert->execute();
        $insert = $pdo = null;
        config([
            'database.connections.rehearsal' => ['driver' => 'sqlite', 'database' => $source, 'prefix' => '', 'foreign_key_constraints' => true],
            'database.default' => 'rehearsal',
            'academics_recovery.key' => $key,
        ]);
        try {
            $this->artisan('academics:sqlite-backup', ['name' => $name])->assertExitCode(1);
            $this->artisan('academics:sqlite-backup', ['name' => '../bad', '--disposable' => true])->assertExitCode(1);
            $this->artisan('academics:sqlite-backup', ['name' => $name, '--disposable' => true])->assertExitCode(0);
            $this->assertFileExists($archive);
            if (PHP_OS_FAMILY !== 'Windows') {
                $this->assertSame(0600, fileperms($archive) & 0777);
            }
            $this->assertStringNotContainsString('Synthetic A', file_get_contents($archive));
            $hash = hash_file('sha256', $archive);
            $this->artisan('academics:sqlite-backup', ['name' => $name, '--disposable' => true])->assertExitCode(1);
            $this->assertSame($hash, hash_file('sha256', $archive));
            $this->artisan('academics:sqlite-verify', ['archive' => $name, '--disposable' => true])->assertExitCode(0);
            $this->artisan('academics:sqlite-restore', ['archive' => $name, 'name' => $name, '--disposable' => true])->assertExitCode(0);
            $copy = new PDO('sqlite:'.$restored);
            $this->assertSame(2, (int) $copy->query('SELECT COUNT(*) FROM schools')->fetchColumn());
            $this->assertSame($payload, $copy->query('SELECT payload FROM users')->fetchColumn());
            $copy = null;
            if (PHP_OS_FAMILY !== 'Windows') {
                $this->assertSame(0600, fileperms($restored) & 0777);
            }
            $this->artisan('academics:sqlite-restore', ['archive' => $name, 'name' => $name, '--disposable' => true])->assertExitCode(1);
            config(['academics_recovery.key' => 'base64:'.base64_encode(random_bytes(32))]);
            $this->artisan('academics:sqlite-restore', ['archive' => $name, 'name' => $name.'-other', '--disposable' => true])->assertExitCode(1);
            $this->assertFileDoesNotExist($other);
            config(['academics_recovery.key' => $key]);
            file_put_contents($broken, substr(file_get_contents($archive), 0, -10));
            chmod($broken, 0600);
            $this->artisan('academics:sqlite-verify', ['archive' => $name.'-broken', '--disposable' => true])->assertExitCode(1);
            $this->artisan('academics:sqlite-restore', ['archive' => $name.'-broken', 'name' => $name.'-other', '--disposable' => true])->assertExitCode(1);
            $this->assertFileDoesNotExist($other);
            config(['app.env' => 'production']);
            $this->artisan('academics:sqlite-verify', ['archive' => $name, '--disposable' => true])->assertExitCode(1);
        } finally {
            config(['database.default' => $default, 'app.env' => 'testing']);
            DB::purge('rehearsal');
            foreach ([$source, $archive, $restored, $broken, $other] as $path) {
                if (is_file($path)) {
                    unlink($path);
                }
            }
        }
    }
}
