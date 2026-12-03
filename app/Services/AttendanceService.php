<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\AttendanceType;
use App\Jobs\SendNotificationJob;
use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    public function recordScan(User $user, ?Schedule $schedule = null): Attendance
    {
        try {
            return DB::transaction(function () use ($user, $schedule) {
                $now = Carbon::now();

                if ($schedule) {
                    return $this->recordSessionScan($user, $schedule, $now);
                }

                return $this->recordSelfScan($user, $now);
            });
        } catch (QueryException $exception) {
            if ($this->isDuplicateEntry($exception)) {
                throw new \RuntimeException('Absensi sudah tercatat untuk hari ini.');
            }

            throw $exception;
        }
    }

    private function recordSessionScan(User $user, Schedule $schedule, Carbon $now): Attendance
    {
        if ($user->isStudent() && $user->student && $user->student->class_id !== $schedule->class_id) {
            throw new \RuntimeException('Jadwal ini bukan untuk kelas Anda.');
        }

        $existingSession = Attendance::where('user_id', $user->id)
            ->where('attendance_date', $now->toDateString())
            ->where('type', AttendanceType::Session)
            ->where('schedule_id', $schedule->id)
            ->lockForUpdate()
            ->first();

        if ($existingSession) {
            throw new \RuntimeException('Anda sudah melakukan absensi untuk sesi ini hari ini.');
        }

        $start = $now->copy()->setTimeFromTimeString((string) $schedule->start_time);
        $gracePeriod = (int) config('attendance.grace_period', 15);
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

    private function recordSelfScan(User $user, Carbon $now): Attendance
    {
        $date = $now->toDateString();

        $existingSelfIn = Attendance::where('user_id', $user->id)
            ->where('attendance_date', $date)
            ->where('type', AttendanceType::SelfIn)
            ->lockForUpdate()
            ->first();

        if ($existingSelfIn && in_array($existingSelfIn->status, [AttendanceStatus::Izin, AttendanceStatus::Sakit], true)) {
            throw new \RuntimeException('Anda sedang dalam status '.$existingSelfIn->status->label().' hari ini.');
        }

        $existingSelfOut = Attendance::where('user_id', $user->id)
            ->where('attendance_date', $date)
            ->where('type', AttendanceType::SelfOut)
            ->lockForUpdate()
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
        $gracePeriod = (int) config('attendance.grace_period', 15);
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
        $schedule = Schedule::findOrFail($scheduleId);
        $targetDate = $date ? Carbon::parse($date) : Carbon::now();
        $scanTime = $targetDate->isToday()
            ? Carbon::now()
            : $targetDate->copy()->setTime(8, 0, 0);

        $userIds = collect($studentStatuses)->pluck('user_id')->map(fn ($id) => (int) $id)->unique();

        $validStudentIds = Student::whereIn('user_id', $userIds)
            ->where('class_id', $schedule->class_id)
            ->pluck('user_id')
            ->map(fn ($id) => (int) $id);

        $activeUserIds = User::whereIn('id', $userIds)
            ->where('status', 'active')
            ->pluck('id')
            ->map(fn ($id) => (int) $id);

        $invalidUserIds = $userIds->diff($validStudentIds)->merge($userIds->diff($activeUserIds))->unique();

        if ($invalidUserIds->isNotEmpty()) {
            throw ValidationException::withMessages([
                'attendances' => 'Sebagian siswa tidak terdaftar pada kelas jadwal atau tidak aktif.',
            ]);
        }

        try {
            return DB::transaction(function () use ($schedule, $studentStatuses, $recordedBy, $targetDate, $scanTime) {
                $results = [];

                foreach ($studentStatuses as $item) {
                    $status = AttendanceStatus::from($item['status']);

                    $existing = Attendance::where('user_id', $item['user_id'])
                        ->where('schedule_id', $schedule->id)
                        ->where('type', AttendanceType::Session)
                        ->where('attendance_date', $targetDate->toDateString())
                        ->lockForUpdate()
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
                            'schedule_id' => $schedule->id,
                            'type' => AttendanceType::Session,
                            'status' => $status,
                            'scan_time' => $scanTime,
                            'notes' => $item['notes'] ?? null,
                            'recorded_by' => $recordedBy->id,
                        ]);
                    }

                    AuditLogService::log('attendance_session', Attendance::class, $attendance->id, $recordedBy, [
                        'schedule_id' => $schedule->id,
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
        } catch (QueryException $exception) {
            if ($this->isDuplicateEntry($exception)) {
                throw new \RuntimeException('Absensi sesi sudah tercatat. Muat ulang data lalu coba lagi.');
            }

            throw $exception;
        }
    }


    public function markDailyAbsences(Carbon $date): array
    {
        $date = $date->copy()->startOfDay();

        if ($date->isSunday()) {
            return ['created' => 0, 'skipped' => 0];
        }

        $dateString = $date->toDateString();
        $created = 0;
        $skipped = 0;

        Student::with('user')
            ->whereHas('user', fn ($query) => $query->where('status', 'active'))
            ->chunkById(200, function ($students) use ($date, $dateString, &$created, &$skipped) {
                foreach ($students as $student) {
                    $hasSelfAttendance = Attendance::where('user_id', $student->user_id)
                        ->where('type', AttendanceType::SelfIn)
                        ->where('attendance_date', $dateString)
                        ->exists();

                    $onApprovedLeave = LeaveRequest::where('user_id', $student->user_id)
                        ->where('status', 'approved')
                        ->whereDate('start_date', '<=', $dateString)
                        ->whereDate('end_date', '>=', $dateString)
                        ->exists();

                    if ($hasSelfAttendance || $onApprovedLeave) {
                        $skipped++;

                        continue;
                    }

                    try {
                        $attendance = Attendance::create([
                            'user_id' => $student->user_id,
                            'schedule_id' => null,
                            'type' => AttendanceType::SelfIn,
                            'status' => AttendanceStatus::Alpa,
                            'scan_time' => $date->copy()->setTime(23, 59, 59),
                            'notes' => 'Otomatis: tidak ada absensi masuk.',
                        ]);
                    } catch (QueryException $exception) {
                        if ($this->isDuplicateEntry($exception)) {
                            $skipped++;

                            continue;
                        }

                        throw $exception;
                    }

                    $created++;
                    AuditLogService::log('attendance_auto_alpa', Attendance::class, $attendance->id, null, [
                        'date' => $dateString,
                    ]);

                    if ($student->user?->student?->parent_email) {
                        SendNotificationJob::dispatch($student->user, 'email', 'alpa_alert', [
                            'attendance_id' => $attendance->id,
                            'student_name' => $student->user->name,
                            'date' => $dateString,
                        ]);
                    }
                }
            });

        return ['created' => $created, 'skipped' => $skipped];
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

    public function getReport(array $filters, ?User $actor = null)
    {
        $perPage = min(max((int) ($filters['per_page'] ?? 20), 1), 200);

        return $this->buildReportQuery($filters, $actor)
            ->latest('scan_time')
            ->paginate($perPage);
    }

    public function getReportRows(array $filters, ?User $actor = null)
    {
        return $this->buildReportQuery($filters, $actor)
            ->latest('scan_time')
            ->limit(10000)
            ->get();
    }

    private function buildReportQuery(array $filters, ?User $actor = null): Builder
    {
        $query = Attendance::query()
            ->with(['user.student.class', 'user.teacher', 'schedule.class', 'schedule.subject']);

        if ($actor && $actor->isTeacher() && ! $actor->isAdmin()) {
            $teacher = $actor->teacher;
            $teacherId = $teacher?->id;
            $classIds = $teacher?->classIds() ?? collect();

            if (! empty($filters['class_id']) && ! $classIds->contains((int) $filters['class_id'])) {
                throw new AuthorizationException('Anda tidak berhak melihat kelas ini.');
            }

            if (! empty($filters['schedule_id'])) {
                $ownsSchedule = Schedule::whereKey($filters['schedule_id'])
                    ->where('teacher_id', $teacherId)
                    ->exists();

                if (! $ownsSchedule) {
                    throw new AuthorizationException('Anda tidak berhak melihat jadwal ini.');
                }
            }

            $query->where(function ($q) use ($teacherId, $classIds) {
                $q->whereHas('user.student', fn ($sq) => $sq->whereIn('class_id', $classIds))
                    ->orWhereHas('schedule', fn ($sq) => $sq->where('teacher_id', $teacherId));
            });
        }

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
            $query->where('attendance_date', $filters['date']);
        }

        if (! empty($filters['start_date'])) {
            $query->where('attendance_date', '>=', $filters['start_date']);
        }

        if (! empty($filters['end_date'])) {
            $query->where('attendance_date', '<=', $filters['end_date']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query;
    }

    private function isDuplicateEntry(QueryException $exception): bool
    {
        return $exception->getCode() === '23000'
            || str_contains(strtolower($exception->getMessage()), 'unique constraint')
            || str_contains(strtolower($exception->getMessage()), 'duplicate entry');
    }
}
