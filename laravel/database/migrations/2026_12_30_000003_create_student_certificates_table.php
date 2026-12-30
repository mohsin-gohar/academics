<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('student_certificates')) {
            Schema::create('student_certificates', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->unsignedBigInteger('program_id')->nullable()->index();
                $table->string('certificate_type', 30);
                $table->string('certificate_number', 64);
                $table->string('verification_code', 32)->unique('uq_student_certificates_verify_code');
                $table->string('title', 200);
                $table->text('description')->nullable();
                $table->date('issue_date');
                $table->string('status', 20)->default('Issued');
                $table->string('revoked_reason', 255)->nullable();
                $table->timestamp('revoked_at')->nullable();
                $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->unique(['school_id', 'certificate_number'], 'uq_student_certificates_school_num');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('student_certificates');
    }
};
