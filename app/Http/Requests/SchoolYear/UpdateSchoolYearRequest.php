<?php

namespace App\Http\Requests\SchoolYear;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSchoolYearRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $schoolYear = $this->route('school_year');

        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'start_date' => ['sometimes', 'date'],
            'end_date' => ['sometimes', 'date', function ($attribute, $value, $fail) use ($schoolYear) {
                $startDate = $this->input('start_date', $schoolYear?->start_date?->toDateString());
                if ($startDate && $value <= $startDate) {
                    $fail('Tanggal selesai harus setelah tanggal mulai.');
                }
            }],
            'is_active' => ['boolean'],
        ];
    }
}
