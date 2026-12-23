<?php

namespace App\Modules\Finance\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateFeeStructureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->user()?->role === 'director';
    }

    public function rules(): array
    {
        return [
            'name'        => ['sometimes', 'string', 'max:191'],
            'name_ar'     => ['nullable', 'string', 'max:191'],
            'amount'      => ['sometimes', 'numeric', 'min:0'],
            'frequency'   => ['sometimes', 'in:monthly,quarterly,yearly,one_time'],
            'due_day'     => ['nullable', 'integer', 'min:1', 'max:28'],
            'description' => ['nullable', 'string'],
            'is_active'   => ['sometimes', 'boolean'],
        ];
    }
}
