<?php

namespace App\Modules\School\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSubjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->user()?->role === 'director';
    }

    public function rules(): array
    {
        return [
            'name'    => ['required', 'string', 'max:100'],
            'name_ar' => ['nullable', 'string', 'max:100'],
            'code'    => ['nullable', 'string', 'max:20'],
        ];
    }
}
