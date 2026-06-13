<?php

namespace App\Modules\Enrollment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreEnrollmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->user()?->isDirector() ?? false;
    }

    public function rules(): array
    {
        return [
            'student_id'       => 'required|integer|exists:students,id',
            'academic_year_id' => 'required|integer|exists:academic_years,id',
            'enrollment_date'  => 'nullable|date',
            'notes'            => 'nullable|string',
        ];
    }
}
