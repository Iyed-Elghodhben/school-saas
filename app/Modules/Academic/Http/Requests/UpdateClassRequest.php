<?php

namespace App\Modules\Academic\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateClassRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array(auth()->user()?->role, ['director', 'secretary']);
    }

    public function rules(): array
    {
        return [
            'level'        => ['sometimes', 'in:1P,2P,3P,4P,5P,6P,7,8,9,1S,2S,3S,4S'],
            'section'      => ['sometimes', 'string', 'max:50'],
            'name'         => ['sometimes', 'string', 'max:100'],
            'name_ar'      => ['nullable', 'string', 'max:100'],
            'max_capacity' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }
}
