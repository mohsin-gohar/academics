<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admission_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('student_id')->nullable()->unique()->constrained('students')->nullOnDelete();
            $table->string('applicant_name', 100);
            $table->string('applicant_email', 150);
            $table->string('guardian_name', 100)->nullable();
            $table->string('guardian_phone', 20)->nullable();
            $table->string('class_interest', 100)->nullable();
            $table->string('status', 20)->default('submitted');
            $table->date('enrolled_on')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'status']);
            $table->index(['school_id', 'applicant_email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_applications');
    }
};
