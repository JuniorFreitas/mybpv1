<?php

declare(strict_types=1);

namespace App\Application\Afastamento\DTOs;

use App\Domain\Shared\ValueObjects\TenantId;

final readonly class SincronizarAfastamentosInput
{
    /**
     * @param  list<ItemAfastamentoInput>  $itens
     */
    public function __construct(
        public TenantId $tenantId,
        public int $feedbackId,
        public ?int $usuarioId,
        public array $itens,
    ) {}
}
