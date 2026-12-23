<?php

declare(strict_types=1);

namespace App\Domain\Identidade\Contracts;

use App\Domain\Identidade\Entities\PapelSnapshot;
use App\Domain\Identidade\ValueObjects\DadosPapel;
use App\Domain\Shared\ValueObjects\TenantId;

interface PapelRepository
{
    public function buscarPorIdNoTenant(TenantId $tenantId, int $papelId): ?PapelSnapshot;

    /**
     * @return list<int>
     */
    public function listarIdsHabilidadesDoMasterNoTenant(TenantId $tenantId): array;

    public function buscarIdHabilidadePorNome(string $nome): ?int;

    /**
     * @param  list<int>  $habilidadeIds
     */
    public function criarComHabilidades(TenantId $tenantId, DadosPapel $dados, array $habilidadeIds): int;

    /**
     * @param  list<int>  $habilidadeIds
     */
    public function atualizarComHabilidades(TenantId $tenantId, int $papelId, DadosPapel $dados, array $habilidadeIds): void;

    public function alternarAtivo(TenantId $tenantId, int $papelId): bool;

    public function excluir(TenantId $tenantId, int $papelId): void;

    /**
     * @param  list<int>  $papelIds
     * @return array<int, int>
     */
    public function contarUsuariosVinculadosPorPapel(TenantId $tenantId, array $papelIds): array;
}
