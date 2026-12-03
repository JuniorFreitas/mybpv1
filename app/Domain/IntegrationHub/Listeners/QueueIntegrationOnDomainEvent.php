<?php

namespace App\Domain\IntegrationHub\Listeners;

use App\Domain\IntegrationHub\Events\IntegrationDomainTriggerEvent;
use App\Domain\IntegrationHub\Services\ExecutionOrchestratorService;
use Illuminate\Support\Facades\DB;

final class QueueIntegrationOnDomainEvent
{
    public function __construct(
        private readonly ExecutionOrchestratorService $orchestrator,
    ) {}

    public function handle(IntegrationDomainTriggerEvent $event): void
    {
        DB::afterCommit(function () use ($event): void {
            $this->orchestrator->scheduleFromDomainEvent(
                tenantId: $event->tenantId,
                operation: $event->operation,
                direction: $event->direction,
                eventIdempotencyKey: $event->idempotencyKey,
                metadata: $event->metadata,
            );
        });
    }
}
