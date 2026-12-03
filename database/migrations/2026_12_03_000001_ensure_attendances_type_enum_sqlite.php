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
        }
    }

    public function down(): void
    {
        // No-op: keep expanded type values intact.
    }
};
