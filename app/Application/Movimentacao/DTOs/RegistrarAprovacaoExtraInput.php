<?php

declare(strict_types=1);

namespace App\Application\Movimentacao\DTOs;

use App\Domain\Movimentacao\Enums\TipoMovimentacao;
use App\Domain\Shared\ValueObjects\TenantId;

final readonly class RegistrarAprovacaoExtraInput
{
    public function __construct(
        public TenantId $tenantId,
        public TipoMovimentacao $tipo,
        public int $solicitacaoId,
        public int $aprovadorId,
        public ?string $status,
        public ?string $observacao,
    ) {}
}
