<?php

declare(strict_types=1);

namespace App\Application\Identidade\UseCases;

use App\Domain\Identidade\Contracts\PapelRepository;
use App\Domain\Identidade\Services\FiltroHabilidadesPermitidas;
use App\Domain\Shared\ValueObjects\TenantId;

final class ResolverHabilidadesPapelUseCase
{
    public function __construct(private readonly PapelRepository $repository) {}

    /**
     * @param  array<int, mixed>  $listaDeHabilidades
     * @return list<int>
     */
    public function executar(TenantId $tenantId, array $listaDeHabilidades): array
    {
        $idsSolicitados = FiltroHabilidadesPermitidas::extrairIdsMarcados($listaDeHabilidades);
        $idsTetoMaster = $this->repository->listarIdsHabilidadesDoMasterNoTenant($tenantId);
        $idObrigatoria = $this->repository->buscarIdHabilidadePorNome(
            FiltroHabilidadesPermitidas::HABILIDADE_OBRIGATORIA
        );

        return FiltroHabilidadesPermitidas::aplicarTetoMasterEObrigatoria(
            $idsSolicitados,
            $idsTetoMaster,
            $idObrigatoria,
        );
    }
}
