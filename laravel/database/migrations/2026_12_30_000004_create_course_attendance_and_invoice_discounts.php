<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('course_attendance')) {
            Schema::create('course_attendance', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
                $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->date('session_date');
                $table->string('session_label', 60)->default('Regular Session');
                $table->string('status', 20);
                $table->string('remarks', 255)->nullable();
                $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->unique(['school_id', 'course_id', 'student_id', 'session_date', 'session_label'], 'uq_course_attendance_session');
            });
        }

        Schema::table('invoices', function (Blueprint $table) {
            if (! Schema::hasColumn('invoices', 'discount_amount')) {
                $table->decimal('discount_amount', 10, 2)->default(0)->after('amount');
            }
            if (! Schema::hasColumn('invoices', 'discount_reason')) {
                $table->string('discount_reason', 150)->nullable()->after('discount_amount');
            }
        });

        if (! Schema::hasTable('invoice_installments')) {
            Schema::create('invoice_installments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
                $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
                $table->unsignedTinyInteger('installment_number');
                $table->string('title', 100);
                $table->decimal('amount', 10, 2);
                $table->date('due_date');
                $table->string('status', 20)->default('pending');
                $table->timestamps();
                $table->unique(['invoice_id', 'installment_number'], 'uq_invoice_installment_number');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_installments');

        Schema::table('invoices', function (Blueprint $table) {
            foreach (['discount_reason', 'discount_amount'] as $column) {
                if (Schema::hasColumn('invoices', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::dropIfExists('course_attendance');
    }
};
