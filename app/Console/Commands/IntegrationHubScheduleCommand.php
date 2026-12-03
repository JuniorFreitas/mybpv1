<?php

namespace App\Console\Commands;

use App\Domain\IntegrationHub\Services\ExecutionOrchestratorService;
use Illuminate\Console\Command;

class IntegrationHubScheduleCommand extends Command
{
    protected $signature = 'mybp:integrations-schedule';

    protected $description = 'Consulta conexões ativas com capacidades vencidas e enfileira execuções via outbox transacional.';

    public function handle(ExecutionOrchestratorService $orchestrator): int
    {
        $count = $orchestrator->scheduleDueFeatures();
        $this->info(sprintf('Integration Hub scheduler: %d execução(ões) agendada(s).', $count));

        return self::SUCCESS;
    }
}
