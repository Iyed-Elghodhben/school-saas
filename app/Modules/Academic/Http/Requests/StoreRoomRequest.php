<?php

namespace App\Modules\Academic\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoomRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name'         => ['required', 'string', 'max:100',
                Rule::unique('rooms')->where('school_id', app('current_school_id'))->whereNull('deleted_at'),
            ],
            'type'         => ['required', Rule::in(['classroom', 'lab', 'gym', 'library', 'other'])],
            'capacity'     => ['nullable', 'integer', 'min:1', 'max:500'],
            'equipment'    => ['nullable', 'string', 'max:500'],
            'is_available' => ['sometimes', 'boolean'],
        ];
    }
}
