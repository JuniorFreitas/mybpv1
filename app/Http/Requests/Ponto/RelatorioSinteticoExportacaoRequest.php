<?php

namespace App\Http\Requests\Ponto;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class RelatorioSinteticoExportacaoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'mes' => ['required', 'string', 'regex:/^(0?[1-9]|1[0-2])$/'],
            'ano' => ['required', 'integer', 'digits:4', 'between:2000,2100'],
            'campo_cnpj' => ['nullable', 'string', 'regex:/^\d{1,14}$/'],
            'centro_custo_filial_id' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'in:admitidos,demitidos'],
        ];
    }

    public function messages(): array
    {
        return [
            'mes.*' => 'Informe um mês válido (01 a 12).',
            'ano.*' => 'Informe um ano válido.',
            'campo_cnpj.*' => 'Lotação inválida.',
            'centro_custo_filial_id.*' => 'Lotação inválida.',
            'status.*' => 'Status inválido.',
        ];
    }

    /** A exportação abre em nova aba (GET): responde texto simples em vez de redirect. */
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response(
            'Não foi possível gerar o relatório: ' . implode(' ', $validator->errors()->all()),
            422,
            ['Content-Type' => 'text/plain; charset=UTF-8']
        ));
    }
}
