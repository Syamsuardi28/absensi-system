<?php

namespace Tests\Feature;

use App\Models\Schedule;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MasterDataAndQrTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_can_manage_school_years_and_partial_update_works(): void
    {
        $admin = User::where('email', 'admin@sekolah.test')->first();
        Sanctum::actingAs($admin);

        $create = $this->postJson('/api/v1/school-years', [
            'name' => 'Tahun Ajaran 2026/2027',
            'start_date' => '2026-07-13',
            'end_date' => '2027-06-30',
            'is_active' => true,
        ]);

        $create->assertStatus(201)->assertJsonPath('data.is_active', true);
        $newId = $create->json('data.id');

        // Previous active school year should now be inactive
        $old = SchoolYear::where('name', 'Tahun Ajaran 2025/2026')->first();
        $this->assertFalse($old->is_active);

        // Updating only end_date without start_date should succeed
        $this->putJson("/api/v1/school-years/{$newId}", [
            'end_date' => '2027-07-15',
        ])->assertOk()->assertJsonPath('data.end_date', '2027-07-15');
    }

    public function test_admin_can_list_and_create_schedule_without_resource_crash_and_conflict_is_blocked(): void
    {
        $admin = User::where('email', 'admin@sekolah.test')->first();
        $class = SchoolClass::first();
        $subject = Subject::first();
        $teacher = Teacher::first();

        Sanctum::actingAs($admin);

        // Existing seeded schedule renders cleanly
        $this->getJson('/api/v1/schedules')
            ->assertOk()
            ->assertJsonPath('data.data.0.start_time', '07:30')
            ->assertJsonPath('data.data.0.end_time', '09:00');

        // Overlapping schedule on same day & class/teacher fails validation (422)
        $this->postJson('/api/v1/schedules', [
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'day' => 'senin',
            'start_time' => '08:00',
            'end_time' => '09:30',
        ])->assertStatus(422);

        // Non-overlapping schedule succeeds
        $this->postJson('/api/v1/schedules', [
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'day' => 'senin',
            'start_time' => '09:30',
            'end_time' => '11:00',
        ])->assertStatus(201)->assertJsonPath('data.start_time', '09:30');
    }

    public function test_admin_can_clear_nullable_student_fields_on_update(): void
    {
        $admin = User::where('email', 'admin@sekolah.test')->first();
        $student = Student::first();
        Sanctum::actingAs($admin);

        $this->putJson("/api/v1/students/{$student->id}", [
            'parent_email' => null,
            'phone' => null,
        ])->assertOk()
            ->assertJsonPath('data.parent_email', null);

        $student->refresh();
        $this->assertNull($student->parent_email);
        $this->assertNull($student->user->phone);
    }

    public function test_qr_endpoints_for_self_and_admin(): void
    {
        $student = User::where('email', 'siswa@sekolah.test')->first();
        $admin = User::where('email', 'admin@sekolah.test')->first();

        Sanctum::actingAs($student);

        $this->getJson('/api/v1/qr/my')
            ->assertOk()
            ->assertJsonPath('data.qr_token', $student->qr_token);

        $this->getJson("/api/v1/qr/{$student->id}")->assertStatus(403);
        $this->postJson("/api/v1/qr/regenerate/{$student->id}")->assertStatus(403);

        Sanctum::actingAs($admin);

        $this->getJson("/api/v1/qr/{$student->id}")
            ->assertOk()
            ->assertJsonPath('data.qr_token', $student->qr_token);

        $regen = $this->postJson("/api/v1/qr/regenerate/{$student->id}");
        $regen->assertOk();
        $this->assertNotSame($student->qr_token, $regen->json('data.qr_token'));
    }
}
