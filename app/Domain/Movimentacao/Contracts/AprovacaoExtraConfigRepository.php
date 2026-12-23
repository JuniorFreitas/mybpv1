<?php

declare(strict_types=1);

namespace App\Domain\Movimentacao\Contracts;

use App\Domain\Movimentacao\Entities\ConfiguracaoAprovacaoExtra;
use App\Domain\Movimentacao\Enums\TipoMovimentacao;
use App\Domain\Shared\ValueObjects\TenantId;

interface AprovacaoExtraConfigRepository
{
    public function buscarAtiva(TenantId $tenantId, TipoMovimentacao $tipo): ?ConfiguracaoAprovacaoExtra;

    public function usuarioPertenceAoTenant(int $usuarioId, TenantId $tenantId): bool;

    public function usuarioPossuiPrivilegioRhNoTenant(int $usuarioId, TenantId $tenantId): bool;
}
