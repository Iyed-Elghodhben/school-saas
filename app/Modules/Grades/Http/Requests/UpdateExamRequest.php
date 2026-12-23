<?php

namespace App\Modules\Grades\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateExamRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name'        => ['sometimes', 'string', 'max:150'],
            'date'        => ['sometimes', 'date_format:Y-m-d'],
            'trimester'   => ['sometimes', 'integer', 'min:1', 'max:3'],
            'coefficient' => ['nullable', 'numeric', 'min:0.1', 'max:10'],
            'max_score'   => ['nullable', 'integer', 'min:1', 'max:100'],
            'teacher_id'  => ['sometimes', 'integer', Rule::exists('users', 'id')],
        ];
    }
}
