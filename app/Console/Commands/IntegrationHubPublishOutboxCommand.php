<?php

namespace App\Console\Commands;

use App\Domain\IntegrationHub\Services\ExecutionOrchestratorService;
use Illuminate\Console\Command;

class IntegrationHubPublishOutboxCommand extends Command
{
    protected $signature = 'mybp:integrations-publish-outbox {--limit=50 : Máximo de mensagens por rodada}';

    protected $description = 'Publica mensagens pendentes da tabela integration_outbox na fila AWS SQS (ou driver local).';

    public function handle(ExecutionOrchestratorService $orchestrator): int
    {
        $result = $orchestrator->publishPendingOutbox((int) $this->option('limit'));
        $this->info(sprintf(
            'Integration Hub outbox: published=%d failed=%d.',
            $result['published'],
            $result['failed']
        ));

        return self::SUCCESS;
    }
}
