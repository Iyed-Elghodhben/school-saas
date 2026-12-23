<?php

namespace App\Modules\Finance\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array(auth()->user()?->role, ['director', 'teacher']);
    }

    public function rules(): array
    {
        return [
            'student_id'       => ['required', 'integer', 'exists:students,id'],
            'enrollment_id'    => ['nullable', 'integer', 'exists:enrollments,id'],
            'fee_structure_id' => ['nullable', 'integer', 'exists:fee_structures,id'],
            'label'            => ['required', 'string', 'max:191'],
            'amount_due'       => ['required', 'numeric', 'min:0'],
            'amount_paid'      => ['nullable', 'numeric', 'min:0'],
            'due_date'         => ['required', 'date'],
            'payment_method'   => ['nullable', 'in:cash,bank_transfer,cheque,online'],
            'reference'        => ['nullable', 'string', 'max:100'],
            'notes'            => ['nullable', 'string'],
        ];
    }
}
