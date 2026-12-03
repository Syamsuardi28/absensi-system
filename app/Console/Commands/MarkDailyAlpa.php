<?php

namespace App\Console\Commands;

use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('attendance:mark-alpa {date?}')]
#[Description('Tandai siswa tanpa absensi masuk sebagai alpa untuk tanggal tertentu.')]
class MarkDailyAlpa extends Command
{
    public function handle(AttendanceService $attendanceService): int
    {
        $date = $this->argument('date')
            ? Carbon::parse($this->argument('date'))
            : Carbon::now();

        if ($date->isFuture()) {
            $this->error('Tanggal tidak boleh melebihi hari ini.');

            return self::FAILURE;
        }

        $result = $attendanceService->markDailyAbsences($date);

        $this->info(sprintf(
            'Alpa harian %s: %d dibuat, %d dilewati.',
            $date->toDateString(),
            $result['created'],
            $result['skipped'],
        ));

        return self::SUCCESS;
    }
}
