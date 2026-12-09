<?php

namespace App\Http\Requests\Avaliacao;

use Illuminate\Foundation\Http\FormRequest;

class ReabrirAvaliacaoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'motivo' => ['required', 'string', 'min:10', 'max:2000'],
            'data_fim_prazo' => ['required', 'string', 'date_format:d/m/Y'],
        ];
    }

    public function messages(): array
    {
        return [
            'motivo.required' => 'Informe o motivo da reabertura/prorrogação.',
            'motivo.min' => 'O motivo deve ter pelo menos 10 caracteres.',
            'data_fim_prazo.required' => 'Informe a nova data fim do prazo.',
        ];
    }
}
