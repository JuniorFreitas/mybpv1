<?php

namespace App\Http\Requests\Cadastros;

use App\Http\Requests\Cadastros\Concerns\RegrasUsuarioEmpresa;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreUserRequest extends FormRequest
{
    use RegrasUsuarioEmpresa;

    public function authorize(): bool
    {
        return (bool) $this->user()?->can('usuario_usuarios_insert');
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('login')) {
            $this->merge([
                'login' => strtolower(trim((string) $this->input('login'))),
            ]);
        }

        $this->forcarEmpresaDoAtor();
    }

    protected function empresaAlvo(): int
    {
        return (int) $this->input('empresa_id');
    }

    public function rules(): array
    {
        return array_merge([
            'nome' => 'required|min:3',
            'login' => 'required|email:rfc,dns',
            'ativo' => 'required|boolean',
        ], $this->regrasVinculosEmpresa());
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'msg' => 'Erro ao cadastrar usuário',
            'erros' => $validator->errors(),
        ], 400));
    }
}
