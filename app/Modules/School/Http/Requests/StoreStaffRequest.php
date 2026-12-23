<?php

namespace App\Modules\School\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->user()?->role === 'director';
    }

    public function rules(): array
    {
        return [
            'name'                      => ['required', 'string', 'max:191'],
            'email'                     => ['required', 'email', 'max:191', 'unique:users,email'],
            'role'                      => ['required', 'in:teacher,cashier,secretary'],
            'password'                  => ['required', 'string', 'min:8'],
            'subject_ids'               => ['nullable', 'array'],
            'subject_ids.*'             => ['integer', 'exists:subjects,id'],
            'profile'                   => ['nullable', 'array'],
            'profile.phone'             => ['nullable', 'string', 'max:20'],
            'profile.national_id'       => ['nullable', 'string', 'max:20'],
            'profile.address'           => ['nullable', 'string'],
            'profile.date_of_birth'     => ['nullable', 'date'],
            'profile.gender'            => ['nullable', 'in:male,female'],
            'profile.qualification'     => ['nullable', 'string', 'max:191'],
            'profile.speciality'        => ['nullable', 'string', 'max:191'],
            'profile.contract_type'     => ['nullable', 'in:permanent,temporary,contractor'],
            'profile.hire_date'         => ['nullable', 'date'],
            'profile.weekly_hours'      => ['nullable', 'integer', 'min:1', 'max:50'],
            'profile.notes'             => ['nullable', 'string'],
        ];
    }
}
