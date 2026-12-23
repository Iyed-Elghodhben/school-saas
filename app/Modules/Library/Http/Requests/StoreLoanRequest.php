<?php

namespace App\Modules\Library\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreLoanRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'book_id'     => ['required', 'integer', 'exists:books,id'],
            'borrower_id' => ['required', 'integer', 'exists:users,id'],
            'loaned_at'   => ['required', 'date_format:Y-m-d'],
            'due_date'    => ['required', 'date_format:Y-m-d', 'after:loaned_at'],
            'notes'       => ['nullable', 'string'],
        ];
    }
}
