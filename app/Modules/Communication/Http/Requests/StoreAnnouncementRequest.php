<?php

namespace App\Modules\Communication\Http\Requests;

use App\Modules\Communication\Services\AudienceResolver;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAnnouncementRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'title'         => ['required', 'string', 'max:191'],
            'body'          => ['required', 'string'],
            'audience_type' => ['required', Rule::in(AudienceResolver::TYPES)],
            // Required for every targeted audience; only "all" needs no reference.
            'audience_ref'  => ['nullable', 'string', 'max:255', 'required_unless:audience_type,all'],
        ];
    }
}
