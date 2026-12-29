<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up():void {
        Schema::create('campus_activity_sessions',function(Blueprint $t){
            $t->id();$t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('title',150);$t->string('category',20);$t->string('resource_label',100);$t->string('resource_key',100);
            $t->text('description')->nullable();$t->dateTime('starts_at');$t->dateTime('ends_at');$t->string('timezone',80);
            $t->unsignedInteger('capacity');$t->string('status',20)->default('scheduled');$t->timestamps();
            $t->index(['school_id','status','starts_at']);$t->index(['school_id','resource_key','starts_at']);
        });
        Schema::create('campus_activity_bookings',function(Blueprint $t){
            $t->id();$t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $t->foreignId('session_id')->constrained('campus_activity_sessions')->cascadeOnDelete();
            $t->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $t->string('status',20)->default('reserved');$t->dateTime('cancelled_at')->nullable();$t->timestamps();
            $t->unique(['session_id','student_id']);$t->index(['school_id','student_id','status']);
        });
    }
    public function down():void {Schema::dropIfExists('campus_activity_bookings');Schema::dropIfExists('campus_activity_sessions');}
};
