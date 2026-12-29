<?php

namespace Tests\Feature;

use App\Services\HostedMigrationLineage as Lineage;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB,Schema};
use Illuminate\Support\Str;
use Tests\TestCase;

class HostedMigrationLineageTest extends TestCase
{
    private function fixture(callable $run): void
    {
        $original=config('database.default');
        config(['database.default'=>'hosted_lineage_fixture','database.connections.hosted_lineage_fixture'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>'','foreign_key_constraints'=>true]]);
        try {
            Schema::create('migrations',function(Blueprint $t){$t->increments('id');$t->string('migration');$t->integer('batch');});
            Schema::create('students',function(Blueprint $t){$t->id();$t->unsignedBigInteger('school_id');$t->string('email');$t->string('student_number');$t->unique(['school_id','email']);$t->unique('student_number');});
            Schema::create('payments',function(Blueprint $t){$t->id();$t->unsignedBigInteger('school_id');$t->uuid('request_id')->nullable();$t->uuid('idempotency_key')->nullable();$t->unique(['school_id','request_id']);$t->unique(['school_id','idempotency_key'],'uq_payment_submission');});
            Schema::create('users',function(Blueprint $t){$t->id();$t->boolean('must_change_password');$t->string('session_version',20);});
            Schema::create('messages',function(Blueprint $t){$t->id();$t->string('subject',200)->nullable();$t->string('receiver_type',50)->nullable();});
            foreach(['assignments','assignment_submissions'] as $table) Schema::create($table,fn(Blueprint $t)=>$t->id());
            Schema::create('password_reset_tokens',function(Blueprint $t){$t->string('email')->primary();$t->string('token');$t->timestamp('created_at')->nullable();});
            foreach(Lineage::PRIOR as $name) DB::table('migrations')->insert(['migration'=>$name,'batch'=>2]);
            $run(require database_path('migrations/'.Lineage::BRIDGE.'.php'));
        } finally {
            config(['database.default'=>$original]);DB::purge('hosted_lineage_fixture');
        }
    }

    public function test_known_history_preserves_receipt_ids_and_school_scoped_student_numbers(): void
    {
        $this->fixture(function($migration){
            $id=(string)Str::uuid(); DB::table('payments')->insert(['school_id'=>1,'request_id'=>$id]);
            DB::table('students')->insert(['school_id'=>1,'email'=>'a@example.test','student_number'=>'STU-2026-001']);
            $migration->up();$migration->up();
            $this->assertSame($id,DB::table('payments')->value('idempotency_key'));
            DB::table('students')->insert(['school_id'=>2,'email'=>'b@example.test','student_number'=>'STU-2026-001']);
            $this->assertSame(2,DB::table('students')->count());
            $this->assertFalse(Lineage::recognizedAndReconciled(Lineage::PRIOR,Lineage::PRIOR));
            $this->assertTrue(Lineage::recognizedAndReconciled(Lineage::PRIOR,[...Lineage::PRIOR,Lineage::BRIDGE]));
            $this->assertFalse(Lineage::recognizedAndReconciled([...Lineage::PRIOR,'unknown'],[...Lineage::PRIOR,Lineage::BRIDGE]));
            $this->expectExceptionMessage('forward-only');
            $migration->down();
        });
    }

    public function test_partial_history_fails_closed(): void
    {
        $this->fixture(function($migration){
            DB::table('migrations')->where('migration',Lineage::PRIOR[0])->delete();
            $this->expectExceptionMessage('Unexpected historical schema');
            $migration->up();
        });
    }

    public function test_conflicting_request_id_fails_closed(): void
    {
        $this->fixture(function($migration){
            DB::table('payments')->insert(['school_id'=>1,'request_id'=>(string)Str::uuid(),'idempotency_key'=>(string)Str::uuid()]);
            $this->expectExceptionMessage('Historical payment identifier conflict');
            $migration->up();
        });
    }
}
