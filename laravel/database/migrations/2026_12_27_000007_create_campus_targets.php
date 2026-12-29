<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up():void{
        Schema::create('campus_targets',function(Blueprint $t){
            $t->id();$t->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->date('month_start');$t->string('metric',40);$t->decimal('target',14,2);$t->timestamps();
            $t->unique(['school_id','month_start','metric']);
        });
    }
    public function down():void{Schema::dropIfExists('campus_targets');}
};
