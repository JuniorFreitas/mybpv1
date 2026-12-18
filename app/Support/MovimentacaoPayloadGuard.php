<?php

namespace App\Support;

use Illuminate\Support\Arr;

/**
 * Remove campos de aprovação, auditoria, status e tenant de payloads de cadastro/edição
 * nas solicitações de Movimentação e Requisição de Vaga, prevenindo autoaprovação por
 * Mass Assignment (CWE-915) e manipulação de fluxo de aprovação.
 */
final class MovimentacaoPayloadGuard
{
    public const CAMPOS_PROTEGIDOS = [
        'empresa_id',
        'status',
        'status_aprovacao',
        'user_aprovacao_id',
        'obs_aprovacao',
        'data_aprovacao',
        'status_aprovacao_gestor',
        'gestor_aprovacao_id',
        'obs_gestor',
        'data_aprovacao_gestor',
        'status_aprovacao_gestor_destino',
        'user_aprovacao_gestor_destino_id',
        'obs_aprovacao_gestor_destino',
        'data_aprovacao_gestor_destino',
        'status_aprovacao_gestor_unico',
        'user_aprovacao_gestor_unico_id',
        'obs_aprovacao_gestor_unico',
        'data_aprovacao_gestor_unico',
        'status_aprovacao_extra',
        'aprovacao_extra_id',
        'obs_aprovacao_extra',
        'data_aprovacao_extra',
        'status_aprovacao_rh',
        'rh_aprovacao_id',
        'user_rh_id',
        'obs_rh',
        'resposta_rh',
        'data_aprovacao_rh',
        'aprovado_via_script',
        'quem_deletou_id',
    ];

    /**
     * @param array<string, mixed> $dados
     * @return array<string, mixed>
     */
    public static function filtrarParaCadastro(array $dados): array
    {
        return Arr::except($dados, self::CAMPOS_PROTEGIDOS);
    }

    public static function statusAprovacaoValido(?string $status): ?string
    {
        if ($status === null) {
            return null;
        }
        $normalizado = mb_strtolower(trim($status));

        return in_array($normalizado, ['aprovado', 'reprovado'], true) ? $normalizado : null;
    }
}
