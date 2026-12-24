<?php

namespace App\Modules\Platform\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSchoolRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'name'              => ['required', 'string', 'max:191'],
            'email'             => ['nullable', 'email', 'max:191'],
            'plan'              => ['nullable', Rule::in(array_keys(config('platform.plans', [])))],
            'director_name'     => ['required', 'string', 'max:191'],
            'director_email'    => ['required', 'email', 'max:191', 'unique:users,email'],
            'director_password' => ['required', 'string', 'min:8'],
        ];
    }
}
