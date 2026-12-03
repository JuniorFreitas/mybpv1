<?php

namespace App\Http\Requests\IntegrationHub;

use Illuminate\Foundation\Http\FormRequest;

class InternalBatchRequest extends FormRequest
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
        $maxItems = (int) config('integration_hub.execution.max_batch_items', 200);

        return [
            'fencing_token' => ['required', 'uuid'],
            'batch_id' => ['required', 'string', 'max:128'],
            'checkpoint_cursor' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'max:'.$maxItems],
            'items.*.resource_type' => ['required', 'string', 'in:employee,attendance'],
            'items.*.external_id' => ['required', 'string', 'max:191'],
            'items.*.source_origin' => ['required', 'string', 'max:64'],
            'items.*.display_name' => ['nullable', 'string', 'max:191'],
            'items.*.document_masked' => ['nullable', 'string', 'max:32'],
            'items.*.payload' => ['sometimes', 'array'],
        ];
    }
}
