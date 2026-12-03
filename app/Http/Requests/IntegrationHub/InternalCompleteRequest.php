<?php

namespace App\Http\Requests\IntegrationHub;

use Illuminate\Foundation\Http\FormRequest;

class InternalCompleteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'fencing_token' => ['required', 'uuid'],
            'next_cursor' => ['nullable', 'string', 'max:500'],
            'has_more' => ['sometimes', 'boolean'],
            'summary' => ['sometimes', 'array'],
        ];
    }
}
