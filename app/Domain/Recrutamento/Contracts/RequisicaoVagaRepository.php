<?php

declare(strict_types=1);

namespace App\Domain\Recrutamento\Contracts;

use App\Domain\Recrutamento\Entities\CampoCustomizadoRequisicao;
use App\Domain\Recrutamento\Entities\RequisicaoVagaEstadoAprovacao;
use App\Domain\Recrutamento\Enums\DecisaoRequisicaoVaga;
use App\Domain\Recrutamento\Enums\EtapaAprovacaoRequisicaoVaga;
use App\Domain\Shared\ValueObjects\TenantId;

interface RequisicaoVagaRepository
{
    /**
     * @return list<CampoCustomizadoRequisicao>
     */
    public function listarCamposCustomizadosNoTenant(TenantId $tenantId): array;

    public function buscarEstadoAprovacaoNoTenant(TenantId $tenantId, int $requisicaoId): ?RequisicaoVagaEstadoAprovacao;

    /**
     * @param  array<string, mixed>  $dadosLimpos
     * @param  array<string, string>  $customValues
     */
    public function criarRequisicao(
        TenantId $tenantId,
        int $usuarioId,
        array $dadosLimpos,
        array $customValues,
    ): int;

    /**
     * @param  array<string, mixed>  $dadosLimpos
     * @param  array<string, string>  $customValues
     */
    public function atualizarRequisicao(
        TenantId $tenantId,
        int $requisicaoId,
        array $dadosLimpos,
        array $customValues,
    ): void;

    public function registrarAprovacao(
        TenantId $tenantId,
        int $requisicaoId,
        EtapaAprovacaoRequisicaoVaga $etapa,
        DecisaoRequisicaoVaga $decisao,
        int $usuarioId,
        ?string $observacao,
        string $dataHoraIso,
    ): void;

    public function configuracaoAprovacaoExtraAtiva(TenantId $tenantId): bool;

    public function usuarioPodeAprovarExtra(TenantId $tenantId, int $usuarioId): bool;
}
