<?php

namespace Tests\Feature;

use App\Enums\AttendanceType;
use App\Models\Attendance;
use App\Models\Schedule;
use App\Models\User;
use App\Notifications\TemplatedNotification;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_self_scan_records_in_then_out_then_blocks_third_scan(): void
    {
        Carbon::setTestNow(Carbon::today()->setTime(7, 15));

        $admin = User::where('email', 'admin@sekolah.test')->first();
        $student = User::where('email', 'siswa@sekolah.test')->first();
        Sanctum::actingAs($admin);

        // First scan -> self_in (hadir)
        $first = $this->postJson('/api/v1/attendance/scan', [
            'qr_token' => $student->qr_token,
        ]);

        $first->assertOk()
            ->assertJsonPath('data.type', 'self_in')
            ->assertJsonPath('data.status', 'hadir');

        // Second scan -> self_out
        Carbon::setTestNow(Carbon::today()->setTime(15, 5));
        $second = $this->postJson('/api/v1/attendance/scan', [
            'qr_token' => $student->qr_token,
        ]);

        $second->assertOk()
            ->assertJsonPath('data.type', 'self_out');

        // Third scan -> 409 conflict
        $third = $this->postJson('/api/v1/attendance/scan', [
            'qr_token' => $student->qr_token,
        ]);

        $third->assertStatus(409);

        Carbon::setTestNow();
    }

    public function test_late_self_scan_marks_terlambat(): void
    {
        Carbon::setTestNow(Carbon::today()->setTime(8, 30));

        $student = User::where('email', 'siswa@sekolah.test')->first();
        Sanctum::actingAs($student);

        $response = $this->postJson('/api/v1/attendance/scan', [
            'qr_token' => $student->qr_token,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.type', 'self_in')
            ->assertJsonPath('data.status', 'terlambat');

        Carbon::setTestNow();
    }

    public function test_scan_with_schedule_records_session_attendance(): void
    {
        Carbon::setTestNow(Carbon::today()->setTime(7, 35));

        $student = User::where('email', 'siswa@sekolah.test')->first();
        $schedule = Schedule::first();
        Sanctum::actingAs($student);

        $response = $this->postJson('/api/v1/attendance/scan', [
            'qr_token' => $student->qr_token,
            'schedule_id' => $schedule->id,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.type', 'session')
            ->assertJsonPath('data.schedule_id', $schedule->id)
            ->assertJsonPath('data.status', 'hadir');

        Carbon::setTestNow();
    }

    public function test_teacher_can_record_and_update_session_attendance_and_send_alpa_notification(): void
    {
        Notification::fake();

        $teacher = User::where('email', 'guru@sekolah.test')->first();
        $student = User::where('email', 'siswa@sekolah.test')->first();
        $schedule = Schedule::first();
        Sanctum::actingAs($teacher);

        // Teacher can list schedules and students for session UI
        $this->getJson('/api/v1/schedules')->assertOk();
        $this->getJson('/api/v1/students?class_id='.$schedule->class_id)->assertOk();

        $date = '2026-12-01';

        $response = $this->postJson('/api/v1/attendance/session', [
            'schedule_id' => $schedule->id,
            'date' => $date,
            'attendances' => [
                ['user_id' => $student->id, 'status' => 'alpa', 'notes' => 'Tanpa keterangan'],
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('data.0.status', 'alpa');

        $attendance = Attendance::where('user_id', $student->id)
            ->where('schedule_id', $schedule->id)
            ->whereDate('scan_time', $date)
            ->first();

        $this->assertNotNull($attendance);
        $this->assertSame(AttendanceType::Session, $attendance->type);

        Notification::assertSentOnDemand(TemplatedNotification::class);

        // Re-save with updated status on the same date
        $update = $this->postJson('/api/v1/attendance/session', [
            'schedule_id' => $schedule->id,
            'date' => $date,
            'attendances' => [
                ['user_id' => $student->id, 'status' => 'izin'],
            ],
        ]);

        $update->assertOk()
            ->assertJsonPath('data.0.status', 'izin');

        $this->assertDatabaseCount('attendances', 1);

        // Teacher can filter report by schedule_id and date
        $this->getJson("/api/v1/attendance/report?schedule_id={$schedule->id}&date={$date}")
            ->assertOk()
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.student_id', $student->student->id);
    }

    public function test_student_cannot_record_session_or_view_report_but_can_view_dashboard_and_history(): void
    {
        $student = User::where('email', 'siswa@sekolah.test')->first();
        $schedule = Schedule::first();
        Sanctum::actingAs($student);

        $this->postJson('/api/v1/attendance/session', [
            'schedule_id' => $schedule->id,
            'date' => now()->toDateString(),
            'attendances' => [
                ['user_id' => $student->id, 'status' => 'hadir'],
            ],
        ])->assertStatus(403);

        $this->getJson('/api/v1/attendance/report')->assertStatus(403);

        $this->getJson('/api/v1/dashboard/summary')
            ->assertOk()
            ->assertJsonStructure(['data' => ['today', 'total_students', 'recent_attendances']]);

        $this->getJson('/api/v1/attendance/history')->assertOk();
    }
}
