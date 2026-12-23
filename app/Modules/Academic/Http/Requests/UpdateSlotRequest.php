<?php

namespace App\Modules\Academic\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSlotRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'academic_year_id' => ['sometimes', 'integer', Rule::exists('academic_years', 'id')],
            'school_class_id'  => ['sometimes', 'integer', Rule::exists('school_classes', 'id')],
            'subject_id'       => ['sometimes', 'integer', Rule::exists('subjects', 'id')],
            'teacher_id'       => ['sometimes', 'integer', Rule::exists('users', 'id')],
            'room_id'          => ['nullable', 'integer', Rule::exists('rooms', 'id')],
            'day_of_week'      => ['sometimes', 'integer', 'min:1', 'max:6'],
            'start_time'       => ['sometimes', 'date_format:H:i'],
            'end_time'         => ['sometimes', 'date_format:H:i', 'after:start_time'],
        ];
    }
}
