<?php

declare(strict_types=1);

namespace App\Domain\Afastamento\Contracts;

use App\Domain\Afastamento\Entities\AfastamentoParaAtualizar;
use App\Domain\Afastamento\Entities\AfastamentoParaCriar;
use App\Domain\Shared\ValueObjects\TenantId;

interface AfastamentoRepository
{
    public function historicoPertenceAoTenant(int $feedbackId, TenantId $tenantId): bool;

    /**
     * @param  list<int>  $ids
     * @return list<int>
     */
    public function buscarIdsExistentesNoHistorico(int $feedbackId, array $ids, TenantId $tenantId): array;

    public function criar(AfastamentoParaCriar $dados, TenantId $tenantId): int;

    public function atualizar(int $feedbackId, AfastamentoParaAtualizar $dados, TenantId $tenantId): bool;

    /**
     * @return array<string, mixed>|null
     */
    public function carregarHistoricoComAfastamentos(int $feedbackId, TenantId $tenantId): ?array;
}
