<?php

declare(strict_types=1);

namespace App\Application\Afastamento\DTOs;

use App\Domain\Shared\ValueObjects\TenantId;

final readonly class CadastrarAfastamentosInput
{
    /**
     * @param  list<ItemAfastamentoInput>  $itens
     */
    public function __construct(
        public TenantId $tenantId,
        public ?int $feedbackIdRota,
        public ?int $usuarioId,
        public array $itens,
    ) {}
}
