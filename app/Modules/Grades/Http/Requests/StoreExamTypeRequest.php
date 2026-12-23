<?php

namespace App\Modules\Grades\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExamTypeRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name'                => ['required', 'string', 'max:100',
                Rule::unique('exam_types')->where('school_id', app('current_school_id')),
            ],
            'name_ar'             => ['nullable', 'string', 'max:100'],
            'default_coefficient' => ['nullable', 'numeric', 'min:0.1', 'max:10'],
            'max_score'           => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
