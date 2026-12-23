<?php

declare(strict_types=1);

namespace App\Infrastructure\Recrutamento;

use App\Domain\Recrutamento\Contracts\RequisicaoVagaRepository;
use App\Domain\Recrutamento\Entities\CampoCustomizadoRequisicao;
use App\Domain\Recrutamento\Entities\RequisicaoVagaEstadoAprovacao;
use App\Domain\Recrutamento\Enums\DecisaoRequisicaoVaga;
use App\Domain\Recrutamento\Enums\EtapaAprovacaoRequisicaoVaga;
use App\Domain\Recrutamento\Exceptions\RequisicaoVagaNaoEncontradaException;
use App\Domain\Shared\ValueObjects\TenantId;
use App\Models\AprovacaoExtraConfig;
use App\Models\RequisicaoVagaCustomCampo;
use App\Models\RequisicaoVagaMovimentacao;

final class EloquentRequisicaoVagaRepository implements RequisicaoVagaRepository
{
    private const MODULO_APROVACAO_EXTRA = 'requisicao_vaga';

    /**
     * @return list<CampoCustomizadoRequisicao>
     */
    public function listarCamposCustomizadosNoTenant(TenantId $tenantId): array
    {
        return RequisicaoVagaCustomCampo::withoutGlobalScopes()
            ->where('empresa_id', $tenantId->valor())
            ->orderBy('ordem')
            ->orderBy('id')
            ->get(['id', 'label', 'obrigatorio'])
            ->map(static fn (RequisicaoVagaCustomCampo $campo): CampoCustomizadoRequisicao => new CampoCustomizadoRequisicao(
                (int) $campo->id,
                (string) $campo->label,
                (bool) $campo->obrigatorio,
            ))
            ->values()
            ->all();
    }

    public function buscarEstadoAprovacaoNoTenant(TenantId $tenantId, int $requisicaoId): ?RequisicaoVagaEstadoAprovacao
    {
        $modelo = RequisicaoVagaMovimentacao::withoutGlobalScopes()
            ->where('empresa_id', $tenantId->valor())
            ->where('id', $requisicaoId)
            ->whereNull('deleted_at')
            ->first(['id', 'empresa_id', 'status_aprovacao', 'status_aprovacao_extra', 'status_aprovacao_rh']);

        if (! $modelo instanceof RequisicaoVagaMovimentacao) {
            return null;
        }

        return new RequisicaoVagaEstadoAprovacao(
            (int) $modelo->id,
            TenantId::fromInt((int) $modelo->empresa_id),
            $modelo->status_aprovacao,
            $modelo->status_aprovacao_extra,
            $modelo->status_aprovacao_rh,
        );
    }

    /**
     * @param  array<string, mixed>  $dadosLimpos
     * @param  array<string, string>  $customValues
     */
    public function criarRequisicao(
        TenantId $tenantId,
        int $usuarioId,
        array $dadosLimpos,
        array $customValues,
    ): int {
        $payload = array_merge($dadosLimpos, [
            'empresa_id' => $tenantId->valor(),
            'user_id' => $usuarioId,
            'custom_values' => $customValues,
        ]);

        $modelo = RequisicaoVagaMovimentacao::create($payload);

        return (int) $modelo->id;
    }

    /**
     * @param  array<string, mixed>  $dadosLimpos
     * @param  array<string, string>  $customValues
     */
    public function atualizarRequisicao(
        TenantId $tenantId,
        int $requisicaoId,
        array $dadosLimpos,
        array $customValues,
    ): void {
        $modelo = RequisicaoVagaMovimentacao::withoutGlobalScopes()
            ->where('empresa_id', $tenantId->valor())
            ->where('id', $requisicaoId)
            ->whereNull('deleted_at')
            ->lockForUpdate()
            ->first();

        if (! $modelo instanceof RequisicaoVagaMovimentacao) {
            throw new RequisicaoVagaNaoEncontradaException('Requisição de vaga não encontrada.');
        }

        $payload = array_merge($dadosLimpos, [
            'custom_values' => $customValues,
        ]);
        $modelo->update($payload);
    }

    public function registrarAprovacao(
        TenantId $tenantId,
        int $requisicaoId,
        EtapaAprovacaoRequisicaoVaga $etapa,
        DecisaoRequisicaoVaga $decisao,
        int $usuarioId,
        ?string $observacao,
        string $dataHoraIso,
    ): void {
        $modelo = RequisicaoVagaMovimentacao::withoutGlobalScopes()
            ->where('empresa_id', $tenantId->valor())
            ->where('id', $requisicaoId)
            ->whereNull('deleted_at')
            ->lockForUpdate()
            ->first();

        if (! $modelo instanceof RequisicaoVagaMovimentacao) {
            throw new RequisicaoVagaNaoEncontradaException('Requisição de vaga não encontrada.');
        }

        $campos = match ($etapa) {
            EtapaAprovacaoRequisicaoVaga::GESTOR => [
                'user_aprovacao_id' => $usuarioId,
                'data_aprovacao' => $dataHoraIso,
                'obs_aprovacao' => $observacao,
                'status_aprovacao' => $decisao->value,
            ],
            EtapaAprovacaoRequisicaoVaga::EXTRA => [
                'aprovacao_extra_id' => $usuarioId,
                'data_aprovacao_extra' => $dataHoraIso,
                'obs_aprovacao_extra' => $observacao,
                'status_aprovacao_extra' => $decisao->value,
            ],
            EtapaAprovacaoRequisicaoVaga::RH => [
                'rh_aprovacao_id' => $usuarioId,
                'data_aprovacao_rh' => $dataHoraIso,
                'obs_rh' => $observacao,
                'status_aprovacao_rh' => $decisao->value,
            ],
        };

        $modelo->update($campos);
    }

    public function configuracaoAprovacaoExtraAtiva(TenantId $tenantId): bool
    {
        return AprovacaoExtraConfig::getConfigAtiva($tenantId->valor(), self::MODULO_APROVACAO_EXTRA) !== null;
    }

    public function usuarioPodeAprovarExtra(TenantId $tenantId, int $usuarioId): bool
    {
        $config = AprovacaoExtraConfig::getConfigAtiva($tenantId->valor(), self::MODULO_APROVACAO_EXTRA);

        return $config !== null && $config->podeAprovar($usuarioId);
    }
}
