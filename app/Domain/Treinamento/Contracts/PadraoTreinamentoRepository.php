<?php

declare(strict_types=1);

namespace App\Domain\Treinamento\Contracts;

use App\Domain\Shared\ValueObjects\TenantId;
use App\Domain\Treinamento\ValueObjects\DadosPadraoTreinamento;

interface PadraoTreinamentoRepository
{
    public function existeNoTenant(TenantId $tenantId, int $padraoId): bool;

    public function carteiraVisivelNoTenant(TenantId $tenantId, int $carteiraId): bool;

    public function etiquetaVisivelNoTenant(TenantId $tenantId, int $etiquetaId): bool;

    /**
     * @param  list<int>  $filialIds
     * @return list<int>
     */
    public function filtrarFiliaisAtivasDoTenant(TenantId $tenantId, array $filialIds): array;

    /**
     * @param  list<int>  $vencimentoIds
     * @return list<int>
     */
    public function filtrarVencimentosDoTenant(TenantId $tenantId, array $vencimentoIds): array;

    public function slugExisteNoTenant(TenantId $tenantId, string $slug): bool;

    public function criar(TenantId $tenantId, DadosPadraoTreinamento $dados, string $slug): int;

    public function atualizar(TenantId $tenantId, int $padraoId, DadosPadraoTreinamento $dados): void;
}
