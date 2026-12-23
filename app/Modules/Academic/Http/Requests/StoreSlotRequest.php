<?php

namespace App\Modules\Academic\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSlotRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'academic_year_id' => ['required', 'integer', Rule::exists('academic_years', 'id')],
            'school_class_id'  => ['required', 'integer', Rule::exists('school_classes', 'id')],
            'subject_id'       => ['required', 'integer', Rule::exists('subjects', 'id')],
            'teacher_id'       => ['required', 'integer', Rule::exists('users', 'id')],
            'room_id'          => ['nullable', 'integer', Rule::exists('rooms', 'id')],
            'day_of_week'      => ['required', 'integer', 'min:1', 'max:6'],
            'start_time'       => ['required', 'date_format:H:i'],
            'end_time'         => ['required', 'date_format:H:i', 'after:start_time'],
        ];
    }
}
