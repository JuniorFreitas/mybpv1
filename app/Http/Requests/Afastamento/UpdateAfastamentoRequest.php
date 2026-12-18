<?php

namespace App\Http\Requests\Afastamento;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateAfastamentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'afastamento' => ['required', 'array', 'min:1'],
            'afastamento.*.id' => ['nullable', 'integer'],
            'afastamento.*.motivo' => ['required', 'string'],
            'afastamento.*.observacao' => ['nullable', 'string'],
            // Formato enviado pelo front: "dd/mm/aaaa até dd/mm/aaaa"
            'afastamento.*.periodo' => ['required', 'string', 'regex:/^.+ até .+$/'],
            'afastamento.*.anexos' => ['nullable', 'array'],
            'afastamento.*.anexosDel' => ['nullable', 'array'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'msg' => 'Erro ao Salvar Afastamento',
            'erros' => $validator->errors(),
        ], 400));
    }
}
