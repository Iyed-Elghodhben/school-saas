<?php

namespace App\Modules\Enrollment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->user()?->isDirector() ?? false;
    }

    public function rules(): array
    {
        return [
            'first_name'    => 'sometimes|string|max:100',
            'last_name'     => 'sometimes|string|max:100',
            'first_name_ar' => 'nullable|string|max:100',
            'last_name_ar'  => 'nullable|string|max:100',
            'date_of_birth' => 'nullable|date',
            'gender'        => 'sometimes|in:male,female',
            'national_id'   => 'nullable|string|max:20',
            'address'       => 'nullable|string|max:255',
            'city'          => 'nullable|string|max:100',
            'parent_name'   => 'nullable|string|max:191',
            'parent_phone'  => 'nullable|string|max:20',
            'parent_email'  => 'nullable|email|max:191',
            'notes'         => 'nullable|string',
        ];
    }
}
