<?php

namespace App\Modules\Grades\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BatchGradeRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'grades'               => ['required', 'array', 'min:1'],
            'grades.*.student_id'  => ['required', 'integer', Rule::exists('students', 'id')],
            'grades.*.score'       => ['required', 'numeric', 'min:0'],
            'grades.*.comment'     => ['nullable', 'string', 'max:300'],
        ];
    }
}
