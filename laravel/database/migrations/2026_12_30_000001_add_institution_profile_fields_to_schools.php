<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            if (! Schema::hasColumn('schools', 'institution_type')) {
                $table->string('institution_type', 30)->default('school')->after('school_code');
            }
            if (! Schema::hasColumn('schools', 'currency_code')) {
                $table->string('currency_code', 10)->default('PKR')->after('institution_type');
            }
            if (! Schema::hasColumn('schools', 'grading_mode')) {
                $table->string('grading_mode', 20)->default('percentage')->after('currency_code');
            }
            if (! Schema::hasColumn('schools', 'attendance_mode')) {
                $table->string('attendance_mode', 20)->default('daily')->after('grading_mode');
            }
            if (! Schema::hasColumn('schools', 'certificate_verification_public')) {
                $table->boolean('certificate_verification_public')->default(false)->after('attendance_mode');
            }
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            foreach (['certificate_verification_public', 'attendance_mode', 'grading_mode', 'currency_code', 'institution_type'] as $column) {
                if (Schema::hasColumn('schools', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
