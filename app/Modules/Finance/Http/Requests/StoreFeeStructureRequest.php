<?php

namespace App\Modules\Finance\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreFeeStructureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->user()?->role === 'director';
    }

    public function rules(): array
    {
        return [
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'name'             => ['required', 'string', 'max:191'],
            'name_ar'          => ['nullable', 'string', 'max:191'],
            'amount'           => ['required', 'numeric', 'min:0'],
            'frequency'        => ['required', 'in:monthly,quarterly,yearly,one_time'],
            'due_day'          => ['nullable', 'integer', 'min:1', 'max:28'],
            'description'      => ['nullable', 'string'],
            'is_active'        => ['nullable', 'boolean'],
        ];
    }
}
