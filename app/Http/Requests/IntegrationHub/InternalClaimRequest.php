<?php

namespace App\Http\Requests\IntegrationHub;

use Illuminate\Foundation\Http\FormRequest;

class InternalClaimRequest extends FormRequest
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
            'worker_id' => ['required', 'string', 'max:120'],
            'tenant_id' => ['required', 'integer', 'min:1'],
            'connection_id' => ['required', 'integer', 'min:1'],
            'config_version' => ['required', 'integer', 'min:1'],
        ];
    }
}
