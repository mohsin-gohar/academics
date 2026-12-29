<?php

use App\Services\HostedMigrationLineage;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $ran = DB::table('migrations')->pluck('migration')->all();
        $prior = array_intersect(HostedMigrationLineage::PRIOR, $ran);
        $globalCourse = HostedMigrationLineage::index('courses', 'courses_course_code_unique', ['course_code']);
        $scopedCourse = HostedMigrationLineage::index('courses', 'courses_school_id_course_code_unique', ['school_id', 'course_code']);
        $columns = collect(Schema::getColumns('students'))->keyBy('name');
        $user = $columns->get('user_id');
        $enrollment = $columns->get('enrollment_date');
        if (!$user || !$enrollment || (!$globalCourse && !$scopedCourse)) {
            throw new RuntimeException('Unexpected course/student constraint shape; reviewed reconciliation required.');
        }
        $otherGlobalCourse = collect(Schema::getIndexes('courses'))->contains(
            fn ($index) => $index['unique'] && $index['columns'] === ['course_code'] && $index['name'] !== 'courses_course_code_unique'
        );
        if ($otherGlobalCourse) {
            throw new RuntimeException('Unknown global course-code index; reviewed reconciliation required.');
        }
        if ($globalCourse || !$user['nullable'] || !$enrollment['nullable']) {
            if (count($prior) !== count(HostedMigrationLineage::PRIOR) || !in_array(HostedMigrationLineage::BRIDGE, $ran, true)) {
                throw new RuntimeException('Unexpected hosted schema drift: historical bridge required.');
            }
        }
        // Add the scoped index before removing the exact obsolete global one.
        if (!$scopedCourse) {
            Schema::table('courses', fn (Blueprint $table) => $table->unique(['school_id','course_code'], 'courses_school_id_course_code_unique'));
        }
        if ($globalCourse) {
            Schema::table('courses', fn (Blueprint $table) => $table->dropUnique('courses_course_code_unique'));
        }
        // The deployed schema had stricter nullability than the audited
        // baseline. Relax only these recognized constraints; preserve values
        // and existing foreign keys.
        if (!$user['nullable']) {
            Schema::table('students', fn (Blueprint $table) => $table->unsignedBigInteger('user_id')->nullable()->change());
        }
        if (!$enrollment['nullable']) {
            Schema::table('students', fn (Blueprint $table) => $table->date('enrollment_date')->nullable()->change());
        }
    }

    public function down(): void
    {
        if (DB::table('migrations')->whereIn('migration', HostedMigrationLineage::PRIOR)->exists()) {
            throw new RuntimeException('Historical constraint reconciliation is forward-only; use the verified pre-upgrade recovery copy.');
        }
    }
};
