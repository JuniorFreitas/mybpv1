<?php

namespace App\Http\Requests\IntegrationHub;

use Illuminate\Foundation\Http\FormRequest;

class InternalFailRequest extends FormRequest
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
            'error_code' => ['required', 'string', 'max:80'],
            'error_category' => ['required', 'string', 'in:transient,auth,mfa_required,rate_limit,permanent,ssrf_blocked,provider_unavailable'],
            'error_message' => ['required', 'string', 'max:500'],
            'retry_eligible' => ['required', 'boolean'],
            'retry_after_seconds' => ['nullable', 'integer', 'min:1', 'max:86400'],
            'checkpoint_cursor' => ['nullable', 'string', 'max:500'],
        ];
    }
}
