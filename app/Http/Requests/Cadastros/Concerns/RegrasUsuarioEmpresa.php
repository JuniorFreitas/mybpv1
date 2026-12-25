<?php

namespace App\Http\Requests\Cadastros\Concerns;

use App\Models\User;
use Illuminate\Validation\Rule;

/**
 * Usuários MyBP (empresa 100) gerenciam usuários de qualquer empresa cliente;
 * os demais só da própria empresa e dos tipos comuns.
 */
trait RegrasUsuarioEmpresa
{
    public const CAMPOS_EDITAVEIS = [
        'nome',
        'login',
        'tipo',
        'ativo',
        'empresa_id',
        'grupo_id',
        'grupo_cloud_id',
        'gestor',
        'gestor_superior_id',
        'privilegio_gestor_area',
        'privilegio_gestor_centro_custo',
    ];

    protected function atorEhMybp(): bool
    {
        return (int) $this->user()?->empresa_id === User::MYBP_EMPRESA_ID;
    }

    protected function forcarEmpresaDoAtor(): void
    {
        if (!$this->atorEhMybp()) {
            $this->merge(['empresa_id' => (int) $this->user()?->empresa_id]);
        }
    }

    abstract protected function empresaAlvo(): int;

    /** Valor gravado hoje no usuário editado; null no cadastro. */
    protected function valorAtual(string $campo): mixed
    {
        return null;
    }

    /** Mantém o vínculo já gravado (dados legados) e valida a empresa só quando o vínculo muda. */
    private function regraVinculo(string $campo, $regraExists): array
    {
        $atual = $this->valorAtual($campo);
        $informado = $this->input($campo);

        if ($atual !== null && $informado !== null && (int) $informado === (int) $atual) {
            return ['nullable', 'integer'];
        }

        return ['nullable', 'integer', $regraExists];
    }

    protected function regrasVinculosEmpresa(): array
    {
        $empresaAlvo = $this->empresaAlvo();

        $papel = Rule::exists('papeis', 'id')->where('empresa_id', $empresaAlvo);
        if (!$this->atorEhMybp()) {
            $papel->where('master', 0);
        }

        return [
            'tipo' => $this->atorEhMybp()
                ? ['required']
                : ['required', Rule::in(User::TIPOS_USUARIOS_COMUNS)],
            'empresa_id' => ['required', 'integer'],
            'grupo_id' => $this->regraVinculo('grupo_id', $papel),
            'grupo_cloud_id' => $this->regraVinculo(
                'grupo_cloud_id',
                Rule::exists('grupo_clouds', 'id')->where('empresa_id', $empresaAlvo)
            ),
            'gestor_superior_id' => $this->regraVinculo(
                'gestor_superior_id',
                Rule::exists('users', 'id')->where('empresa_id', $empresaAlvo)->whereNull('deleted_at')
            ),
            'gestor' => ['sometimes', 'nullable'],
            'privilegio_gestor_area' => ['sometimes', 'nullable'],
            'privilegio_gestor_centro_custo' => ['sometimes', 'nullable'],
        ];
    }

    public function dadosUsuario(): array
    {
        return collect($this->validated())->only(self::CAMPOS_EDITAVEIS)->all();
    }
}
