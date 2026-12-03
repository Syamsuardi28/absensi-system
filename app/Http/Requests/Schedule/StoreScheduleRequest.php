<?php

namespace App\Http\Requests\Schedule;

use App\Models\Schedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'class_id' => ['required', 'exists:school_classes,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'teacher_id' => ['required', 'exists:teachers,id'],
            'day' => ['required', 'in:senin,selasa,rabu,kamis,jumat,sabtu'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $start = $this->input('start_time');
                $end = $this->input('end_time');
                $day = $this->input('day');

                $classConflict = Schedule::where('class_id', $this->input('class_id'))
                    ->where('day', $day)
                    ->where('start_time', '<', $end)
                    ->where('end_time', '>', $start)
                    ->exists();

                if ($classConflict) {
                    $validator->errors()->add('start_time', 'Jadwal kelas bentrok dengan jadwal lain di hari yang sama.');
                }

                $teacherConflict = Schedule::where('teacher_id', $this->input('teacher_id'))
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
