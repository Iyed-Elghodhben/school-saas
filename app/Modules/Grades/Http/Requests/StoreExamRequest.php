<?php

namespace App\Modules\Grades\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExamRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'academic_year_id' => ['required', 'integer', Rule::exists('academic_years', 'id')],
            'school_class_id'  => ['required', 'integer', Rule::exists('school_classes', 'id')],
            'subject_id'       => ['required', 'integer', Rule::exists('subjects', 'id')],
            'exam_type_id'     => ['required', 'integer', Rule::exists('exam_types', 'id')],
            'teacher_id'       => ['required', 'integer', Rule::exists('users', 'id')],
            'name'             => ['required', 'string', 'max:150'],
            'date'             => ['required', 'date_format:Y-m-d'],
            'trimester'        => ['required', 'integer', 'min:1', 'max:3'],
            'coefficient'      => ['nullable', 'numeric', 'min:0.1', 'max:10'],
            'max_score'        => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
