<?php

namespace App\Console\Commands;

use App\Domain\IntegrationHub\Services\IntegrationReconcilerService;
use Illuminate\Console\Command;

class IntegrationHubReconcileCommand extends Command
{
    protected $signature = 'mybp:integrations-reconcile';

    protected $description = 'Recupera leases expiradas de execuções presas e aplica política de retenção LGPD na prévia e histórico.';

    public function handle(IntegrationReconcilerService $reconciler): int
    {
        $stats = $reconciler->reconcile();
        $this->info(sprintf(
            'Integration Hub reconcile: requeued=%d failed=%d purged_preview=%d purged_history=%d.',
            $stats['requeued'],
            $stats['failed'],
            $stats['purged_preview'],
            $stats['purged_history']
        ));

        return self::SUCCESS;
    }
}
