<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\LeaveStatus;
use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Notifications\LeaveStatusNotification;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LeaveRequestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_student_can_submit_leave_request_and_teacher_can_approve_multiday_leave(): void
    {
        Storage::fake('public');
        Notification::fake();

        $student = User::where('email', 'siswa@sekolah.test')->first();
        $teacher = User::where('email', 'guru@sekolah.test')->first();

        Sanctum::actingAs($student);

        $submit = $this->postJson('/api/v1/leave-requests', [
            'type' => 'sakit',
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-03',
            'reason' => 'Demam tinggi',
            'attachment' => UploadedFile::fake()->create('surat-dokter.pdf', 100, 'application/pdf'),
        ]);

        $submit->assertStatus(201)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.type', 'sakit');

        $leaveId = $submit->json('data.id');
        $this->assertNotNull($submit->json('data.attachment_url'));

        // Student cannot view pending or approve
        $this->getJson('/api/v1/leave-requests/pending')->assertStatus(403);
        $this->patchJson("/api/v1/leave-requests/{$leaveId}/approve")->assertStatus(403);

        // Teacher views pending and approves
        Sanctum::actingAs($teacher);

        $this->getJson('/api/v1/leave-requests/pending')
            ->assertOk()
            ->assertJsonCount(1, 'data.data');

        $approve = $this->patchJson("/api/v1/leave-requests/{$leaveId}/approve");
        $approve->assertOk()
            ->assertJsonPath('data.status', 'approved');

        // Must create 3 distinct attendance records (2026-12-01, 2026-12-02, 2026-12-03)
        $attendances = Attendance::where('user_id', $student->id)
            ->orderBy('scan_time')
            ->get();

        $this->assertCount(3, $attendances);
        $this->assertSame(
            ['2026-12-01', '2026-12-02', '2026-12-03'],
            $attendances->map(fn ($a) => $a->scan_time->toDateString())->all()
        );
        $this->assertTrue($attendances->every(fn ($a) => $a->status === AttendanceStatus::Sakit));

        Notification::assertSentTo($student, LeaveStatusNotification::class);

        // Cannot approve an already approved request
        $this->patchJson("/api/v1/leave-requests/{$leaveId}/approve")->assertStatus(403);
    }

    public function test_teacher_can_reject_leave_request_with_note(): void
    {
        Notification::fake();

        $student = User::where('email', 'siswa@sekolah.test')->first();
        $teacher = User::where('email', 'guru@sekolah.test')->first();

        $leave = LeaveRequest::create([
            'user_id' => $student->id,
            'type' => 'izin',
            'start_date' => '2026-12-05',
            'end_date' => '2026-12-05',
            'reason' => 'Acara keluarga',
            'status' => LeaveStatus::Pending,
        ]);

        Sanctum::actingAs($teacher);

        $this->patchJson("/api/v1/leave-requests/{$leave->id}/reject", [
            'rejection_note' => 'Bertepatan dengan ujian',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'rejected')
            ->assertJsonPath('data.rejection_note', 'Bertepatan dengan ujian');

        $this->assertDatabaseCount('attendances', 0);
        Notification::assertSentTo($student, LeaveStatusNotification::class);
    }
}
