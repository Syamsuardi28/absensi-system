<?php

namespace Database\Seeders;

use App\Enums\DayEnum;
use App\Enums\UserStatus;
use App\Models\Schedule;
use App\Models\NotificationTemplate;
use App\Models\SchoolClass;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $roles = ['super_admin', 'admin', 'teacher', 'student'];

        foreach ($roles as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        $templates = [
            ['key' => 'alpa_alert', 'channel' => 'email', 'subject' => 'Notifikasi Ketidakhadiran - {{student_name}}', 'body' => 'Putra/putri Anda, {{student_name}}, tercatat tidak hadir (Alpa) pada {{date}}.'],
            ['key' => 'alpa_alert', 'channel' => 'whatsapp', 'subject' => null, 'body' => 'SIAP: {{student_name}} tercatat Alpa pada {{date}}. Mohon hubungi sekolah.'],
            ['key' => 'leave_decision', 'channel' => 'email', 'subject' => 'Status Pengajuan {{type}}', 'body' => 'Pengajuan {{type}} periode {{start_date}} s/d {{end_date}} telah {{status}}.'],
            ['key' => 'leave_decision', 'channel' => 'whatsapp', 'subject' => null, 'body' => 'SIAP: Pengajuan {{type}} {{start_date}} s/d {{end_date}} telah {{status}}.'],
        ];

        foreach ($templates as $template) {
            NotificationTemplate::firstOrCreate(
                ['key' => $template['key'], 'channel' => $template['channel']],
                ['subject' => $template['subject'], 'body' => $template['body'], 'is_active' => true]
            );
        }

        $superAdmin = User::firstOrCreate(
            ['email' => 'admin@sekolah.test'],
            [
                'name' => 'Super Admin',
                'password' => bcrypt('password'),
                'status' => UserStatus::Active,
                'qr_token' => (string) Str::uuid(),
            ]
        );
        $superAdmin->assignRole('super_admin');

        $admin = User::firstOrCreate(
            ['email' => 'tu@sekolah.test'],
            [
                'name' => 'Admin TU',
                'password' => bcrypt('password'),
                'status' => UserStatus::Active,
                'qr_token' => (string) Str::uuid(),
            ]
        );
        $admin->assignRole('admin');

        $teacherUser = User::firstOrCreate(
            ['email' => 'guru@sekolah.test'],
            [
                'name' => 'Guru Contoh',
                'password' => bcrypt('password'),
                'status' => UserStatus::Active,
                'qr_token' => (string) Str::uuid(),
            ]
        );
        $teacherUser->assignRole('teacher');

        $teacher = Teacher::firstOrCreate(
            ['user_id' => $teacherUser->id],
            ['nip' => '198501012010011001']
        );

        $schoolYear = SchoolYear::firstOrCreate(
            ['name' => 'Tahun Ajaran 2025/2026'],
            [
                'start_date' => '2025-07-14',
                'end_date' => '2026-06-30',
                'is_active' => true,
            ]
        );

        $schoolClass = SchoolClass::firstOrCreate(
            ['name' => 'X IPA 1', 'school_year_id' => $schoolYear->id],
            ['homeroom_teacher_id' => $teacher->id]
        );

        $subject = Subject::firstOrCreate(
            ['code' => 'MTK'],
            ['name' => 'Matematika']
        );

        $teacher->subjects()->syncWithoutDetaching([$subject->id]);

        $studentUser = User::firstOrCreate(
            ['email' => 'siswa@sekolah.test'],
            [
                'name' => 'Siswa Contoh',
                'password' => bcrypt('password'),
                'status' => UserStatus::Active,
                'qr_token' => (string) Str::uuid(),
            ]
        );
        $studentUser->assignRole('student');

        Student::firstOrCreate(
            ['user_id' => $studentUser->id],
            [
                'class_id' => $schoolClass->id,
                'nis' => '20250001',
                'parent_name' => 'Orang Tua Siswa',
                'parent_phone' => '081234567890',
                'parent_email' => 'ortu@sekolah.test',
            ]
        );

        Schedule::firstOrCreate(
            [
                'class_id' => $schoolClass->id,
                'subject_id' => $subject->id,
                'teacher_id' => $teacher->id,
                'day' => DayEnum::Senin,
            ],
            [
                'start_time' => '07:30',
                'end_time' => '09:00',
            ]
        );
    }
}
