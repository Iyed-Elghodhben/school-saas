<?php

namespace App\Modules\Finance\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BulkPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->user()?->role === 'director';
    }

    public function rules(): array
    {
        return [
            'fee_structure_id' => ['required', 'integer', 'exists:fee_structures,id'],
            'due_date'         => ['required', 'date'],
        ];
    }
}
