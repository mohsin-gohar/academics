<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Audit B12: the global unique index on students.email blocks legitimate
 * cross-school duplicates. Student emails are only meaningful within a
 * school; login identity uniqueness is enforced on users.email.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropUnique('students_email_unique');
            $table->unique(['school_id', 'email']);
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropUnique(['school_id', 'email']);
            $table->unique('email');
        });
    }
};
