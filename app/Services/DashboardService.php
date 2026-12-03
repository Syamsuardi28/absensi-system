<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function getSummary(?User $user = null): array
    {
        $today = now()->toDateString();
        $baseQuery = Attendance::where('attendance_date', $today);
        $classIds = null;

        if ($user && $user->isStudent() && ! $user->isAdmin() && ! $user->isTeacher()) {
            $baseQuery->where('user_id', $user->id);
        }

        if ($user && $user->isTeacher() && ! $user->isAdmin()) {
            $classIds = $user->teacher?->classIds() ?? collect();
            $teacherId = $user->teacher?->id;

            $baseQuery->where(function ($query) use ($classIds, $teacherId) {
                $query->whereHas('user.student', fn ($q) => $q->whereIn('class_id', $classIds))
                    ->orWhereHas('schedule', fn ($q) => $q->where('teacher_id', $teacherId));
            });
        }

        $todayStats = (clone $baseQuery)
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $totalStudents = Student::when($classIds !== null, fn ($q) => $q->whereIn('class_id', $classIds))->count();

        $recentAttendances = (clone $baseQuery)
            ->with(['user.student.class'])
            ->latest('scan_time')
            ->limit(10)
            ->get()
            ->map(fn ($a) => [
                'id' => $a->id,
                'name' => $a->user->name,
                'status' => $a->status->value,
                'status_label' => $a->status->label(),
                'time' => $a->scan_time->format('H:i'),
            ]);

        return [
            'today' => [
                'hadir' => $todayStats['hadir'] ?? 0,
                'terlambat' => $todayStats['terlambat'] ?? 0,
                'izin' => $todayStats['izin'] ?? 0,
                'sakit' => $todayStats['sakit'] ?? 0,
                'alpa' => $todayStats['alpa'] ?? 0,
            ],
            'total_students' => $totalStudents,
            'recent_attendances' => $recentAttendances,
        ];
    }
}
