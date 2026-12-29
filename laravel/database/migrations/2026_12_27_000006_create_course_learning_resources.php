<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up():void {
        Schema::create('course_learning_resources',function(Blueprint $t){
            $t->id();$t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();$t->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();$t->string('title',150);$t->string('kind',20);$t->text('content');$t->boolean('is_active')->default(true);$t->timestamps();
            $t->index(['school_id','course_id','is_active']);
        });
    }
    public function down():void{Schema::dropIfExists('course_learning_resources');}
};
