<?php

namespace App\Http\Requests\Cadastros;

use App\Http\Requests\Cadastros\Concerns\RegrasUsuarioEmpresa;
use App\Models\User;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateUserRequest extends FormRequest
{
    use RegrasUsuarioEmpresa;

    public function authorize(): bool
    {
        return (bool) $this->user()?->can('usuario_usuarios_update');
    }

    protected function prepareForValidation(): void
    {
        $merge = [
            'ativo' => $this->input('ativo') == 'true',
        ];

        if ($this->filled('login')) {
            $merge['login'] = strtolower(trim((string) $this->input('login')));
        }

        $this->merge($merge);

        if ($this->atorEhMybp() && !$this->filled('empresa_id')) {
            $usuario = $this->route('usuario');
            $this->merge(['empresa_id' => $usuario instanceof User ? (int) $usuario->empresa_id : null]);
        }

        $this->forcarEmpresaDoAtor();
    }

    protected function empresaAlvo(): int
    {
        return (int) $this->input('empresa_id');
    }

    protected function valorAtual(string $campo): mixed
    {
        $usuario = $this->route('usuario');

        return $usuario instanceof User ? $usuario->getAttribute($campo) : null;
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
            'msg' => 'Erro ao atualizar os dados do usuário',
            'erros' => $validator->errors(),
        ], 400));
    }
}
