<?php
namespace Tests\Feature;

use App\Services\HostedMigrationLineage;
use App\Services\SchoolAccountProvisioner;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class HostedConstraintDriftTest extends TestCase
{
    public function test_verified_historical_drift_reconciles_and_preserves_rows(): void
    {
        $original = config('database.default');
        config(['database.default' => 'historical_drift', 'database.connections.historical_drift' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
        ]]);
        try {
            Schema::create('migrations', fn(Blueprint $t) => [$t->id(), $t->string('migration')]);
            foreach ([...HostedMigrationLineage::PRIOR, HostedMigrationLineage::BRIDGE] as $name) {
                DB::table('migrations')->insert(['migration' => $name]);
            }
            Schema::create('courses', function(Blueprint $t) {
                $t->id(); $t->unsignedBigInteger('school_id'); $t->string('course_code')->unique();
            });
            Schema::create('students', function(Blueprint $t) {
                $t->id(); $t->unsignedBigInteger('user_id'); $t->date('enrollment_date');
            });
            DB::table('courses')->insert(['id'=>1,'school_id'=>1,'course_code'=>'MATH']);
            DB::table('students')->insert(['id'=>1,'user_id'=>3,'enrollment_date'=>'2026-12-01']);
            $migration = require database_path('migrations/2026_12_26_000001_reconcile_hosted_course_and_student_constraints.php');
            $migration->up(); $migration->up();
            $this->assertSame('MATH', DB::table('courses')->where('id',1)->value('course_code'));
            DB::table('courses')->insert(['school_id'=>2,'course_code'=>'MATH']);
            $this->assertSame(2, DB::table('courses')->count());
            $this->assertSame(3, (int) DB::table('students')->where('id',1)->value('user_id'));
            DB::table('students')->where('id',1)->update(['user_id'=>null,'enrollment_date'=>null]);
            $this->assertNull(DB::table('students')->where('id',1)->value('user_id'));
            $this->assertNull(DB::table('students')->where('id',1)->value('enrollment_date'));
            $this->expectExceptionMessage('forward-only');
            $migration->down();
        } finally {
            config(['database.default'=>$original]); DB::purge('historical_drift');
        }
    }

    public function test_demo_cannot_create_unreachable_email_based_accounts(): void
    {
        config(['app.academics_demo'=>true]);
        try {
            SchoolAccountProvisioner::create(1, 'Synthetic test', 'never-create@example.test', 'student');
            self::fail('Provisioning must be blocked in demo mode.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('email delivery', $exception->errors()['email'][0]);
        }
        $this->assertDatabaseMissing('users', ['email'=>'never-create@example.test']);
    }
}
