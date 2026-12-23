<?php

declare(strict_types=1);

namespace App\Domain\Avaliacao\Contracts;

use App\Domain\Avaliacao\Entities\AvaliacaoSnapshot;
use App\Domain\Avaliacao\ValueObjects\DataPrazoAvaliacao;
use App\Domain\Avaliacao\ValueObjects\MotivoProrrogacaoAvaliacao;
use App\Domain\Shared\ValueObjects\TenantId;

interface AvaliacaoRepository
{
    public function buscarPorIdNoTenant(TenantId $tenantId, int $avaliacaoId): ?AvaliacaoSnapshot;

    /**
     * @param  array<string, mixed>  $atributosPermitidos
     */
    public function criar(TenantId $tenantId, array $atributosPermitidos): int;

    /**
     * @param  array<string, mixed>  $atributosPermitidos
     */
    public function atualizar(TenantId $tenantId, int $avaliacaoId, array $atributosPermitidos): void;

    /**
     * @return array{prorrogacao_id: int, status_anterior: string, status_novo: string}
     */
    public function reabrirEProrrogar(
        TenantId $tenantId,
        int $avaliacaoId,
        int $usuarioId,
        MotivoProrrogacaoAvaliacao $motivo,
        DataPrazoAvaliacao $novaDataFim,
    ): array;
}
