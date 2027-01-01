<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('results', function (Blueprint $table) {
            // Grading scale labels support 25 characters (e.g. Distinction).
            $table->string('grade', 25)->nullable()->change();
        });
        Schema::table('examinations', function (Blueprint $table) {
            // Never infer the grading policy for already published records.
            $table->json('publication_policy')->nullable();
        });
    }

    public function down(): void
    {
        if (\Illuminate\Support\Facades\DB::table('examinations')->whereNotNull('publication_policy')->exists()) {
            throw new \RuntimeException('Cannot discard publication policies after new results have been published.');
        }
        // Refuse a destructive data truncation if a long grade has since been published.
        if (\Illuminate\Support\Facades\DB::table('results')->whereRaw('LENGTH(grade) > 10')->exists()) {
            throw new \RuntimeException('Cannot shrink grade labels while longer grades exist.');
        }
        Schema::table('results', function (Blueprint $table) {
            $table->string('grade', 10)->nullable()->change();
        });
        Schema::table('examinations', function (Blueprint $table) {
            $table->dropColumn('publication_policy');
        });
    }
};
