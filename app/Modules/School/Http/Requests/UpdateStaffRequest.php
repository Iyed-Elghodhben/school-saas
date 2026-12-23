<?php

namespace App\Modules\School\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->user()?->role === 'director';
    }

    public function rules(): array
    {
        $id = $this->route('id');

        return [
            'name'                      => ['sometimes', 'string', 'max:191'],
            'email'                     => ['sometimes', 'email', 'max:191', "unique:users,email,{$id}"],
            'password'                  => ['sometimes', 'string', 'min:8'],
            'status'                    => ['sometimes', 'in:active,inactive'],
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
