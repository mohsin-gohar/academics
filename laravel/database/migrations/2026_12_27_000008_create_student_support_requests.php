<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up():void{
        Schema::create('student_support_requests',function(Blueprint $t){
            $t->id();$t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $t->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $t->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $t->string('category',30);$t->string('subject',150);$t->text('description');$t->string('status',20)->default('open');
            $t->text('staff_response')->nullable();$t->dateTime('resolved_at')->nullable();$t->timestamps();
            $t->index(['school_id','status']);$t->index(['school_id','submitted_by']);
        });
    }
    public function down():void{Schema::dropIfExists('student_support_requests');}
};
