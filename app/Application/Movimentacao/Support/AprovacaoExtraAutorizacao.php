<?php

declare(strict_types=1);

namespace App\Application\Movimentacao\Support;

use App\Domain\Movimentacao\Contracts\AprovacaoExtraConfigRepository;
use App\Domain\Movimentacao\Entities\ConfiguracaoAprovacaoExtra;
use App\Domain\Shared\ValueObjects\TenantId;

/**
 * Regra única de autorização para etapa de aprovação extra com isolamento estrito por tenant.
 */
final class AprovacaoExtraAutorizacao
{
    public static function usuarioPodeAprovar(
        AprovacaoExtraConfigRepository $configRepository,
        ConfiguracaoAprovacaoExtra $config,
        TenantId $tenantId,
        int $usuarioId,
    ): bool {
        if ($usuarioId <= 0 || ! $config->ativo) {
            return false;
        }

        if (
            $config->usuarioNaListaAutorizada($usuarioId)
            && $configRepository->usuarioPertenceAoTenant($usuarioId, $tenantId)
        ) {
            return true;
        }

        return $configRepository->usuarioPossuiPrivilegioRhNoTenant($usuarioId, $tenantId);
    }
}
