<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            Schema::table('attendances', function (Blueprint $table) {
                $table->string('type', 20)->change();
            });

            return;
        }

        DB::statement("ALTER TABLE attendances MODIFY COLUMN type enum('self_in','self_out','session') NOT NULL");
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        DB::statement("ALTER TABLE attendances MODIFY COLUMN type enum('self','session') NOT NULL");
    }
};
