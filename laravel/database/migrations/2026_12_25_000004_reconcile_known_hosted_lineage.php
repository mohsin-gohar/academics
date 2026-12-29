<?php

use App\Services\HostedMigrationLineage;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $ran=DB::table('migrations')->pluck('migration')->all();
        $expected=array_map(fn($file)=>basename($file,'.php'),glob(database_path('migrations/*.php')) ?: []);
        if (array_diff($ran,$expected,HostedMigrationLineage::PRIOR)) throw new RuntimeException('Unknown historical migrations require reviewed reconciliation.');
        $prior=array_intersect(HostedMigrationLineage::PRIOR,$ran);
        if (!$prior) return; // Fresh or ordinary candidate install; no historical objects to adopt.
        if (count($prior)!==count(HostedMigrationLineage::PRIOR) || !HostedMigrationLineage::priorSchemaMatches()) {
            throw new RuntimeException('Unexpected historical schema: reviewed backup-clone reconciliation is required.');
        }
        // Preserve all old payment request IDs and their replay protection. Never overwrite a conflicting receipt.
        DB::transaction(function () {
            DB::table('payments')->whereNotNull('request_id')->orderBy('id')->chunkById(200,function ($rows) {
                foreach ($rows as $row) {
                    if (!Str::isUuid($row->request_id) || ($row->idempotency_key!==null && strcasecmp($row->idempotency_key,$row->request_id)!==0)) {
                        throw new RuntimeException('Historical payment identifier conflict requires reviewed reconciliation.');
                    }
                    if ($row->idempotency_key===null) DB::table('payments')->where('id',$row->id)->whereNull('idempotency_key')->update(['idempotency_key'=>$row->request_id]);
                }
            });
        });
        // The deployed branch used a GLOBAL student-number unique index.
        // Introduce the current school-scoped uniqueness before dropping only
        // the exact recognized historical index; both fresh and interrupted
        // upgrade states are safe to retry.
        $global=HostedMigrationLineage::index('students','students_student_number_unique',['student_number']);
        if (!HostedMigrationLineage::hasScopedStudentNumber()) {
            if (!$global) throw new RuntimeException('Student-number index requires reviewed schema reconciliation.');
            Schema::table('students',fn(Blueprint $t)=>$t->unique(['school_id','student_number'],'students_school_id_student_number_unique'));
        }
        if ($global) Schema::table('students',fn(Blueprint $t)=>$t->dropUnique('students_student_number_unique'));
    }

    public function down(): void
    {
        if (DB::table('migrations')->whereIn('migration',HostedMigrationLineage::PRIOR)->exists()) {
            throw new RuntimeException('Historical lineage reconciliation is forward-only; restore the verified pre-upgrade backup instead.');
        }
    }
};
