<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasColumn('payments', 'request_id')) {
            if (! Schema::hasIndex('payments', ['school_id', 'request_id'], 'unique')) {
                throw new RuntimeException('Review the existing payment request unique index before proceeding.');
            }
            return;
        }

        Schema::table('payments', function (Blueprint $table) {
            $table->uuid('request_id')->nullable();
            $table->unique(['school_id', 'request_id']);
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Forward-only migration. The schema may predate this release.');
    }
};
