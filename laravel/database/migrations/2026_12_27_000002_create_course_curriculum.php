<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('course_topics',function(Blueprint $t){
            $t->id();$t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $t->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->unsignedInteger('position');$t->string('title',150);$t->text('objectives')->nullable();
            $t->string('status',20)->default('planned');$t->timestamps();
            $t->unique(['course_id','position']);$t->index(['school_id','course_id','status']);
        });
        Schema::create('course_topic_deliveries',function(Blueprint $t){
            $t->id();$t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $t->foreignId('course_topic_id')->unique()->constrained('course_topics')->cascadeOnDelete();
            $t->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->date('delivered_on');$t->text('staff_summary')->nullable();$t->timestamps();
            $t->index(['school_id','delivered_on']);
        });
    }
    public function down(): void {Schema::dropIfExists('course_topic_deliveries');Schema::dropIfExists('course_topics');}
};
