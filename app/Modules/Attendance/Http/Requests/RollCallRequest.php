<?php

namespace App\Modules\Attendance\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RollCallRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'date'                   => ['required', 'date_format:Y-m-d'],
            'records'                => ['required', 'array', 'min:1'],
            'records.*.student_id'   => ['required', 'integer', Rule::exists('students', 'id')],
            'records.*.status'       => ['required', Rule::in(['present', 'absent', 'late', 'early_departure'])],
            'records.*.justified'    => ['sometimes', 'boolean'],
            'records.*.reason'       => ['nullable', 'string', 'max:300'],
        ];
    }
}
