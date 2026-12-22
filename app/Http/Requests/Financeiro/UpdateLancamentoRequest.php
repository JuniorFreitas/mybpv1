<?php

namespace App\Http\Requests\Financeiro;

use App\Http\Requests\Concerns\ValidatesTenantOwned;
use App\Models\Lancamento;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateLancamentoRequest extends FormRequest
{
    use ValidatesTenantOwned;

    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'data_hora' => ['required', 'min:19', 'date_format:d/m/Y à\s H:i'],
            'plano_id' => ['required', 'integer', $this->existsNaEmpresa('plano_contas')],
            'operacao' => ['required', 'in:C,D,T'],
            // id = linha de LancamentoForma (0 = nova); forma_pagamento_id = FK tenant
            'formas.*.id' => [
                'bail',
                'required',
                'integer',
                'min:0',
                function ($attribute, $value, $fail) {
                    if ((int) $value === 0) {
                        return;
                    }

                    $lancamento = $this->route('lancamento');
                    if (
                        ! ($lancamento instanceof Lancamento)
                        || ! $lancamento->Formas()->whereKey($value)->exists()
                    ) {
                        $fail('A forma informada não pertence a este lançamento.');
                    }
                },
            ],
            'formas.*.forma_pagamento_id' => ['required', 'integer', $this->existsNaEmpresa('formas_pagamento')],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'msg' => 'Erro ao alterar o lançamento',
            'erros' => $validator->errors(),
        ], 400));
    }
}
