<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\AttendanceType;
use App\Enums\LeaveStatus;
use App\Enums\UserStatus;
use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\Notification as NotificationRecord;
use App\Models\NotificationTemplate;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Notifications\TemplatedNotification;
use App\Services\Notifications\TemplateRenderer;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PrdGapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_daily_alpa_command_creates_attendance_notification_and_is_idempotent(): void
    {
        Notification::fake();

        $student = User::where('email', 'siswa@sekolah.test')->first();

        $this->artisan('attendance:mark-alpa', ['date' => '2025-12-01'])
            ->assertExitCode(0);

        $this->assertDatabaseHas('attendances', [
            'user_id' => $student->id,
            'type' => AttendanceType::SelfIn->value,
            'status' => AttendanceStatus::Alpa->value,
            'attendance_date' => '2025-12-01',
        ]);

        $this->assertDatabaseHas('audit_logs', ['action' => 'attendance_auto_alpa']);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $student->id,
            'type' => 'alpa_alert',
            'channel' => 'email',
            'status' => 'sent',
        ]);
        Notification::assertSentOnDemand(TemplatedNotification::class);

        $this->artisan('attendance:mark-alpa', ['date' => '2025-12-01'])
            ->assertExitCode(0);

        $this->assertSame(1, Attendance::where('user_id', $student->id)
            ->where('attendance_date', '2025-12-01')
            ->count());
        $this->assertSame(1, NotificationRecord::where('type', 'alpa_alert')->count());
    }

    public function test_daily_alpa_skips_approved_leave(): void
    {
        Notification::fake();

        $student = User::where('email', 'siswa@sekolah.test')->first();

        LeaveRequest::create([
            'user_id' => $student->id,
            'type' => 'izin',
            'start_date' => '2025-12-02',
            'end_date' => '2025-12-02',
            'reason' => 'Keperluan keluarga',
            'status' => LeaveStatus::Approved,
        ]);

        $this->artisan('attendance:mark-alpa', ['date' => '2025-12-02'])
            ->assertExitCode(0);

        $this->assertDatabaseMissing('attendances', [
            'user_id' => $student->id,
            'attendance_date' => '2025-12-02',
        ]);
    }

    public function test_notification_template_crud_and_renderer_override(): void
    {
        $admin = User::where('email', 'admin@sekolah.test')->first();
        $student = User::where('email', 'siswa@sekolah.test')->first();
        Sanctum::actingAs($admin);

        $create = $this->postJson('/api/v1/notification-templates', [
            'key' => 'custom_alert',
            'channel' => 'email',
            'subject' => 'Halo {{student_name}}',
            'body' => 'Pesan untuk {{student_name}}.',
            'is_active' => true,
        ]);

        $create->assertStatus(201)->assertJsonPath('data.key', 'custom_alert');
        $id = $create->json('data.id');

        $this->putJson("/api/v1/notification-templates/{$id}", [
            'key' => 'custom_alert',
            'channel' => 'email',
            'subject' => 'Perubahan {{student_name}}',
            'body' => 'Body baru.',
            'is_active' => true,
        ])->assertOk()->assertJsonPath('data.subject', 'Perubahan {{student_name}}');

        Sanctum::actingAs($student);
        $this->getJson('/api/v1/notification-templates')->assertStatus(403);

        Sanctum::actingAs($admin);
        $this->deleteJson("/api/v1/notification-templates/{$id}")->assertOk();

        NotificationTemplate::where('key', 'alpa_alert')
            ->where('channel', 'email')
            ->update(['body' => 'Kustom: {{student_name}} alpa {{date}}.']);

        $rendered = app(TemplateRenderer::class)->render('alpa_alert', 'email', [
            'student_name' => 'Siswa Contoh',
            'date' => '2025-12-01',
        ]);

        $this->assertSame('Kustom: Siswa Contoh alpa 2025-12-01.', $rendered['body']);
    }

    public function test_leave_attachment_is_private_and_scoped_to_authorized_users(): void
    {
        Notification::fake();
        Storage::fake('local');

        $student = User::where('email', 'siswa@sekolah.test')->first();
        $teacher = User::where('email', 'guru@sekolah.test')->first();
        $admin = User::where('email', 'admin@sekolah.test')->first();

        Sanctum::actingAs($student);
        $submit = $this->postJson('/api/v1/leave-requests', [
            'type' => 'sakit',
            'start_date' => '2025-12-03',
            'end_date' => '2025-12-03',
            'reason' => 'Demam',
            'attachment' => UploadedFile::fake()->create('surat.pdf', 10, 'application/pdf'),
        ]);

        $submit->assertStatus(201);
        $leaveId = $submit->json('data.id');
        $path = $submit->json('data.attachment_path');
        $url = $submit->json('data.attachment_url');

        $this->assertStringContainsString("/leave-requests/{$leaveId}/attachment", $url);
        $this->assertStringNotContainsString('/storage/', $url);
        Storage::disk('local')->assertExists($path);

        Sanctum::actingAs($student);
        $this->get($url)->assertOk();

        Sanctum::actingAs($teacher);
        $this->get($url)->assertOk();

        $outsider = User::factory()->create(['status' => UserStatus::Active]);
        $outsider->assignRole('teacher');
        Teacher::create(['user_id' => $outsider->id, 'nip' => '999999999']);

        Sanctum::actingAs($outsider);
        $this->get($url)->assertStatus(403);

        Sanctum::actingAs($admin);
        $this->get($url)->assertOk();
    }

    public function test_report_export_returns_excel_and_pdf_downloads(): void
    {
        $admin = User::where('email', 'admin@sekolah.test')->first();
        $student = User::where('email', 'siswa@sekolah.test')->first();

        Attendance::create([
            'user_id' => $student->id,
            'type' => AttendanceType::SelfIn,
            'status' => AttendanceStatus::Hadir,
            'scan_time' => '2025-12-01 07:00:00',
        ]);

        Sanctum::actingAs($admin);

        $excel = $this->get('/api/v1/attendance/export?format=excel&date=2025-12-01');
        $excel->assertOk();
        $this->assertStringContainsString('application/vnd.ms-excel', $excel->headers->get('content-type'));
        $this->assertStringContainsString('.xls', $excel->headers->get('content-disposition'));

        $pdf = $this->get('/api/v1/attendance/export?format=pdf&date=2025-12-01');
        $pdf->assertOk();
        $this->assertStringContainsString('application/pdf', $pdf->headers->get('content-type'));
        $this->assertStringContainsString('.pdf', $pdf->headers->get('content-disposition'));
    }

    public function test_stateful_login_returns_no_token_and_inactive_token_is_blocked(): void
    {
        $login = $this->withHeaders([
            'Origin' => 'http://localhost',
            'Referer' => 'http://localhost/login',
        ])->postJson('/api/v1/auth/login', [
            'email' => 'siswa@sekolah.test',
            'password' => 'password',
        ]);

        $login->assertOk()->assertJsonPath('data.token', null);

        $user = User::where('email', 'siswa@sekolah.test')->first();
        $user->update(['status' => UserStatus::Inactive]);
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/auth/me')->assertStatus(403);
    }
}
