<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use App\Enums\AttendanceType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    protected $fillable = [
        'user_id', 'schedule_id', 'schedule_key', 'type', 'status',
        'scan_time', 'attendance_date', 'notes', 'recorded_by',
    ];

    protected static function booted(): void
    {
        static::saving(function (Attendance $attendance): void {
            if ($attendance->scan_time) {
                $attendance->attendance_date = $attendance->scan_time->toDateString();
            }

            $attendance->schedule_key = $attendance->schedule_id ?? 0;
        });
    }

    protected function casts(): array
    {
        return [
            'type' => AttendanceType::class,
            'status' => AttendanceStatus::class,
            'scan_time' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
