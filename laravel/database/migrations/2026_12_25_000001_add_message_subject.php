<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasColumn('messages', 'subject')) {
            return;
        }

        Schema::table('messages', function (Blueprint $table) {
            $table->string('subject', 200)->nullable();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Forward-only migration. The schema may predate this release.');
    }
};
