<?php

namespace App\Http\Requests\Schedule;

use App\Models\Schedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $schedule = $this->route('schedule');

        return [
            'class_id' => ['sometimes', 'exists:school_classes,id'],
            'subject_id' => ['sometimes', 'exists:subjects,id'],
            'teacher_id' => ['sometimes', 'exists:teachers,id'],
            'day' => ['sometimes', 'in:senin,selasa,rabu,kamis,jumat,sabtu'],
            'start_time' => ['sometimes', 'date_format:H:i'],
            'end_time' => ['sometimes', 'date_format:H:i', function ($attribute, $value, $fail) use ($schedule) {
                $start = substr((string) $this->input('start_time', $schedule?->start_time), 0, 5);
                if ($start && $value <= $start) {
                    $fail('Jam selesai harus setelah jam mulai.');
                }
            }],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $schedule = $this->route('schedule');
                if (! $schedule) {
                    return;
                }

                $classId = $this->input('class_id', $schedule->class_id);
                $teacherId = $this->input('teacher_id', $schedule->teacher_id);
                $day = $this->input('day', $schedule->day?->value ?? $schedule->day);
                $start = substr((string) $this->input('start_time', $schedule->start_time), 0, 5);
                $end = substr((string) $this->input('end_time', $schedule->end_time), 0, 5);

                $classConflict = Schedule::where('id', '!=', $schedule->id)
                    ->where('class_id', $classId)
                    ->where('day', $day)
                    ->where('start_time', '<', $end)
                    ->where('end_time', '>', $start)
                    ->exists();

                if ($classConflict) {
                    $validator->errors()->add('start_time', 'Jadwal kelas bentrok dengan jadwal lain di hari yang sama.');
                }

                $teacherConflict = Schedule::where('id', '!=', $schedule->id)
                    ->where('teacher_id', $teacherId)
                    ->where('day', $day)
                    ->where('start_time', '<', $end)
                    ->where('end_time', '>', $start)
                    ->exists();

                if ($teacherConflict) {
                    $validator->errors()->add('teacher_id', 'Guru sudah memiliki jadwal lain di jam tersebut.');
                }
            },
        ];
    }
}
