<?php

namespace App\Domain\IntegrationHub\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Evento genérico de domínio que dispara geração de outbox pós-commit (RF08),
 * sem jamais realizar chamadas HTTP externas síncronas.
 */
class IntegrationDomainTriggerEvent
{
    use Dispatchable;

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function __construct(
        public readonly int $tenantId,
        public readonly string $operation,
        public readonly string $direction,
        public readonly string $idempotencyKey,
        public readonly array $metadata = [],
    ) {}
}
