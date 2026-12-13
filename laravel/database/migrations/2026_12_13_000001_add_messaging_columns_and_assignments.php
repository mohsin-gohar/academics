<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Messaging: the parent portal composes messages with a subject and a
        // receiver type, but the original shared-table migration omitted both
        // columns. Persist them so subjects are not silently discarded.
        Schema::table('messages', function (Blueprint $table) {
            if (! Schema::hasColumn('messages', 'subject')) {
                $table->string('subject', 200)->nullable()->after('receiver_id');
            }
            if (! Schema::hasColumn('messages', 'receiver_type')) {
                $table->string('receiver_type', 50)->nullable()->after('subject');
            }
        });

        // Teacher assignments referenced by the teacher workspace.
        if (! Schema::hasTable('assignments')) {
            Schema::create('assignments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->onDelete('cascade');
                $table->foreignId('course_id')->constrained('courses')->onDelete('cascade');
                $table->string('title', 200);
                $table->text('description')->nullable();
                $table->date('due_date');
                $table->decimal('max_score', 8, 2)->default(100);
                $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
                $table->timestamps();
                $table->index(['school_id', 'course_id']);
                $table->index(['due_date']);
            });
        }

        if (! Schema::hasTable('assignment_submissions')) {
            Schema::create('assignment_submissions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->onDelete('cascade');
                $table->foreignId('assignment_id')->constrained('assignments')->onDelete('cascade');
                $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
                $table->decimal('score', 8, 2)->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->string('submission_file', 255)->nullable();
                $table->timestamps();
                $table->unique(['assignment_id', 'student_id']);
                $table->index(['school_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('assignment_submissions');
        Schema::dropIfExists('assignments');

        Schema::table('messages', function (Blueprint $table) {
            if (Schema::hasColumn('messages', 'receiver_type')) {
                $table->dropColumn('receiver_type');
            }
            if (Schema::hasColumn('messages', 'subject')) {
                $table->dropColumn('subject');
            }
        });
    }
};
