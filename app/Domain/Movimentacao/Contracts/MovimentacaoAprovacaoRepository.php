<?php

declare(strict_types=1);

namespace App\Domain\Movimentacao\Contracts;

use App\Domain\Movimentacao\Enums\TipoMovimentacao;
use App\Domain\Movimentacao\ValueObjects\DecisaoAprovacao;
use App\Domain\Movimentacao\ValueObjects\LoteAprovacaoIds;
use App\Domain\Shared\ValueObjects\TenantId;

interface MovimentacaoAprovacaoRepository
{
    /**
     * @param  (callable(int, ?string, object): ?string)|null  $resolverObservacao
     */
    public function atualizarStatusGestorEmLote(
        TipoMovimentacao $tipo,
        LoteAprovacaoIds $lote,
        DecisaoAprovacao $decisao,
        TenantId $tenantId,
        ?callable $resolverObservacao = null,
    ): int;

    /**
     * Gestor escolhido em cada solicitação do lote que pertence à empresa (trava as linhas).
     *
     * @return list<int|null>
     */
    public function gestoresEscolhidos(
        TipoMovimentacao $tipo,
        LoteAprovacaoIds $lote,
        TenantId $tenantId,
    ): array;

    public function registrarAprovacaoExtra(
        TipoMovimentacao $tipo,
        int $solicitacaoId,
        DecisaoAprovacao $decisao,
        TenantId $tenantId,
    ): bool;
}
