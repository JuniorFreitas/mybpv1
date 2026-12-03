<?php

namespace App\Http\Requests\IntegrationHub;

use Illuminate\Foundation\Http\FormRequest;

class ConfigureFeatureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'operation' => ['required', 'string', 'max:64', 'regex:/^[a-z0-9._-]+$/'],
            'enabled' => ['required', 'boolean'],
            'direction' => ['sometimes', 'string', 'in:pull,push'],
            'interval_minutes' => ['sometimes', 'integer', 'min:15', 'max:1440'],
        ];
    }
}
