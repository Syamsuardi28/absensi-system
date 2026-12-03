<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->date('attendance_date')->nullable()->after('scan_time');
            $table->unsignedBigInteger('schedule_key')->default(0)->after('schedule_id');
        });

        $driver = DB::getDriverName();
        $dateExpression = $driver === 'sqlite' ? "date(scan_time)" : "DATE(scan_time)";

        DB::table('attendances')->update([
            'attendance_date' => DB::raw($dateExpression),
            'schedule_key' => DB::raw('COALESCE(schedule_id, 0)'),
        ]);

        $duplicates = DB::table('attendances')
            ->select([
                'user_id',
                'type',
                'attendance_date',
                'schedule_key',
                DB::raw('COUNT(*) as total'),
            ])
            ->groupBy('user_id', 'type', 'attendance_date', 'schedule_key')
            ->havingRaw('COUNT(*) > 1')
            ->limit(5)
            ->get();

        if ($duplicates->isNotEmpty()) {
            throw new RuntimeException(
                'Data attendances memiliki duplikasi. Bersihkan duplikat berikut sebelum migration: '
                .$duplicates->toJson()
            );
        }

        Schema::table('attendances', function (Blueprint $table) {
            $table->unique(
                ['user_id', 'type', 'attendance_date', 'schedule_key'],
                'attendances_identity_unique'
            );
            $table->index(['attendance_date', 'status'], 'attendances_date_status_index');
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropUnique('attendances_identity_unique');
            $table->dropIndex('attendances_date_status_index');
            $table->dropColumn(['attendance_date', 'schedule_key']);
        });
    }
};
