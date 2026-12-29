<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('admission_followups',function(Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('contact_message_id')->nullable()->unique()->constrained('contact_messages')->nullOnDelete();
            $table->foreignId('application_id')->nullable()->unique()->constrained('admission_applications')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('contact_name',100);
            $table->string('contact_email',150)->nullable();
            $table->string('contact_phone',30)->nullable();
            $table->string('interest',150)->nullable();
            $table->string('source',25)->default('manual');
            $table->string('status',20)->default('open');
            $table->date('next_followup_on')->nullable();
            $table->timestamps();
            $table->index(['school_id','status','next_followup_on']);
            $table->index(['school_id','owner_id']);
        });
        Schema::create('admission_followup_notes',function(Blueprint $table){
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('followup_id')->constrained('admission_followups')->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event',40);
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['school_id','followup_id','id']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('admission_followup_notes');
        Schema::dropIfExists('admission_followups');
    }
};
