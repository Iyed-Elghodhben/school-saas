<?php

namespace App\Modules\Library\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBookRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'title'          => ['sometimes', 'string', 'max:255'],
            'author'         => ['nullable', 'string', 'max:191'],
            'isbn'           => ['nullable', 'string', 'max:20'],
            'category'       => ['nullable', 'string', 'max:100'],
            'published_year' => ['nullable', 'integer', 'min:1000', 'max:2100'],
            'language'       => ['nullable', 'string', 'max:10'],
            'total_copies'   => ['sometimes', 'integer', 'min:1'],
            'description'    => ['nullable', 'string'],
        ];
    }
}
