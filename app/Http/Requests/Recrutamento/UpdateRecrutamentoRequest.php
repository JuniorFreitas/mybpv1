<?php

namespace App\Http\Requests\Recrutamento;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class UpdateRecrutamentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'curriculos' => ['required', 'array'],
            'curriculos.id' => ['required', 'integer', 'min:1'],
            'curriculos.nome' => ['required', 'string', 'max:255'],
            'curriculos.email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'curriculos.cpf' => ['sometimes', 'nullable', 'string', 'max:20'],
            'curriculos.telefones' => ['sometimes', 'nullable', 'array'],
            'contato_realizado' => ['sometimes'],
            'interesse' => ['sometimes'],
            'tem_provas' => ['sometimes'],
            // Fora do formato dia/mês/ano a gravação quebrava ou trocava o dia pelo mês.
            'data_entrevista' => Rule::when($this->input('interesse') == 'true', ['nullable', 'date_format:d/m/Y à\s H:i']),
        ];
    }

    public function messages(): array
    {
        return [
            'curriculos.required' => 'Informe os dados do currículo.',
            'curriculos.id.required' => 'Informe o identificador do currículo.',
            'curriculos.nome.required' => 'Informe o nome do candidato.',
            'data_entrevista.date_format' => 'Data da entrevista inválida. Use dia/mês/ano e hora, por exemplo 21/12/2026 às 17:00. Atualize a página e informe novamente.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'msg' => $validator->errors()->first(),
            'erros' => $validator->errors(),
        ], 400));
    }
}
