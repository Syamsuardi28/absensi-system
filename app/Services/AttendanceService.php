<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\AttendanceType;
use App\Jobs\SendNotificationJob;
use App\Models\Attendance;
use App\Models\Schedule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AttendanceService
{
    public function recordScan(User $user, ?Schedule $schedule = null): Attendance
    {
        $now = Carbon::now();
        $gracePeriod = (int) config('attendance.grace_period', 15);

        if ($schedule) {
            if ($user->isStudent() && $user->student && $user->student->class_id !== $schedule->class_id) {
                throw new \RuntimeException('Jadwal ini bukan untuk kelas Anda.');
            }

            $existingSession = Attendance::where('user_id', $user->id)
                ->whereDate('scan_time', $now->toDateString())
                ->where('type', AttendanceType::Session)
                ->where('schedule_id', $schedule->id)
                ->exists();

            if ($existingSession) {
                throw new \RuntimeException('Anda sudah melakukan absensi untuk sesi ini hari ini.');
            }

            $start = $now->copy()->setTimeFromTimeString((string) $schedule->start_time);
            $status = $now->gt($start->copy()->addMinutes($gracePeriod))
                ? AttendanceStatus::Terlambat
                : AttendanceStatus::Hadir;

            $attendance = Attendance::create([
                'user_id' => $user->id,
                'schedule_id' => $schedule->id,
                'type' => AttendanceType::Session,
                'status' => $status,
                'scan_time' => $now,
            ]);

            AuditLogService::log('attendance_scan_session', Attendance::class, $attendance->id, $user);

            return $attendance->load(['user', 'schedule.subject', 'schedule.class']);
        }

        $existingSelfIn = Attendance::where('user_id', $user->id)
            ->whereDate('scan_time', $now->toDateString())
            ->where('type', AttendanceType::SelfIn)
            ->first();

        if ($existingSelfIn && in_array($existingSelfIn->status, [AttendanceStatus::Izin, AttendanceStatus::Sakit], true)) {
            throw new \RuntimeException('Anda sedang dalam status '.$existingSelfIn->status->label().' hari ini.');
        }

        $existingSelfOut = Attendance::where('user_id', $user->id)
            ->whereDate('scan_time', $now->toDateString())
            ->where('type', AttendanceType::SelfOut)
            ->exists();

        if ($existingSelfOut) {
            throw new \RuntimeException('Anda sudah melakukan absensi masuk dan pulang hari ini.');
        }

        if ($existingSelfIn) {
            $attendance = Attendance::create([
                'user_id' => $user->id,
                'type' => AttendanceType::SelfOut,
                'status' => AttendanceStatus::Hadir,
                'scan_time' => $now,
            ]);

            AuditLogService::log('attendance_scan_out', Attendance::class, $attendance->id, $user);

            return $attendance->load('user');
        }

        $cutoffTime = $now->copy()->setTimeFromTimeString(
            (string) config('attendance.entry_cutoff', '07:30')
        );
        $status = $now->gt($cutoffTime->copy()->addMinutes($gracePeriod))
            ? AttendanceStatus::Terlambat
            : AttendanceStatus::Hadir;

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'schedule_id' => null,
            'type' => AttendanceType::SelfIn,
            'status' => $status,
            'scan_time' => $now,
        ]);

        AuditLogService::log('attendance_scan', Attendance::class, $attendance->id, $user);

        return $attendance->load('user');
    }

    public function recordSession(int $scheduleId, array $studentStatuses, User $recordedBy, ?string $date = null): array
    {
        $targetDate = $date ? Carbon::parse($date) : Carbon::now();
        $scanTime = $targetDate->isToday()
            ? Carbon::now()
            : $targetDate->copy()->setTime(8, 0, 0);

        return DB::transaction(function () use ($scheduleId, $studentStatuses, $recordedBy, $targetDate, $scanTime) {
            $results = [];

            foreach ($studentStatuses as $item) {
                $status = AttendanceStatus::from($item['status']);

                $existing = Attendance::where('user_id', $item['user_id'])
                    ->where('schedule_id', $scheduleId)
                    ->where('type', AttendanceType::Session)
                    ->whereDate('scan_time', $targetDate->toDateString())
                    ->first();

                $previousStatus = $existing?->status;

                if ($existing) {
                    $existing->update([
                        'status' => $status,
                        'notes' => $item['notes'] ?? $existing->notes,
                        'recorded_by' => $recordedBy->id,
                    ]);
                    $attendance = $existing->fresh();
                } else {
                    $attendance = Attendance::create([
                        'user_id' => $item['user_id'],
                        'schedule_id' => $scheduleId,
                        'type' => AttendanceType::Session,
                        'status' => $status,
                        'scan_time' => $scanTime,
                        'notes' => $item['notes'] ?? null,
                        'recorded_by' => $recordedBy->id,
                    ]);
                }

                AuditLogService::log('attendance_session', Attendance::class, $attendance->id, $recordedBy, [
                    'schedule_id' => $scheduleId,
                    'status' => $status->value,
                    'date' => $targetDate->toDateString(),
                ]);

                $results[] = $attendance;

                if ($status === AttendanceStatus::Alpa && $previousStatus !== AttendanceStatus::Alpa) {
                    $student = User::with('student')->find($item['user_id']);
                    if ($student?->student?->parent_email) {
                        SendNotificationJob::dispatch($student, 'email', 'alpa_alert', [
                            'attendance_id' => $attendance->id,
                            'student_name' => $student->name,
                            'date' => $targetDate->toDateString(),
                        ]);
                    }
                }
            }

            return $results;
        });
    }

    public function getHistory(User $user, ?string $month = null, ?string $year = null, int $perPage = 20)
    {
        $query = Attendance::where('user_id', $user->id)
            ->with(['schedule.subject', 'schedule.class']);

        if ($month) {
            $query->whereMonth('scan_time', $month);
        }

        if ($year) {
            $query->whereYear('scan_time', $year);
        }

        return $query->latest('scan_time')->paginate($perPage);
    }

    public function getReport(array $filters)
    {
        $perPage = min(max((int) ($filters['per_page'] ?? 20), 1), 200);

        $query = Attendance::query()
            ->with(['user.student.class', 'user.teacher', 'schedule.class', 'schedule.subject']);

        if (! empty($filters['class_id'])) {
            $query->where(function ($q) use ($filters) {
                $q->whereHas('user.student', fn ($sq) => $sq->where('class_id', $filters['class_id']))
                    ->orWhereHas('schedule', fn ($sq) => $sq->where('class_id', $filters['class_id']));
            });
        }

        if (! empty($filters['schedule_id'])) {
            $query->where('schedule_id', $filters['schedule_id']);
        }

        if (! empty($filters['date'])) {
            $query->whereDate('scan_time', $filters['date']);
        }

        if (! empty($filters['start_date'])) {
            $query->whereDate('scan_time', '>=', $filters['start_date']);
        }

        if (! empty($filters['end_date'])) {
            $query->whereDate('scan_time', '<=', $filters['end_date']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->latest('scan_time')->paginate($perPage);
    }
}
