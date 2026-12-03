<?php

use App\Jobs\Admissao\Historico\AvaliacaoNoventaVencimento\AvaliacaoNoventaVencimentoJob;
use App\Jobs\controle_ponto\VerificaJornadasJob;
use App\Jobs\Movimentacao\FeriasPrevista\VerificaSaidaFeriasJob;
use App\Jobs\Movimentacao\FeriasPrevista\VerificaVencimentoFeriasJob;
use App\Jobs\Rotinas\JobCalculoAvos;
use App\Jobs\Rotinas\JobConvocacaoIntermitente;
use App\Jobs\Rotinas\JobCorrigePonto;
use App\Jobs\Rotinas\JobFerias;
use App\Jobs\Weekly_report\LembreteTarefaJob;
use Illuminate\Console\Scheduling\Schedule;

/** @var Schedule $schedule */

// Jobs com execução em apenas um servidor
$schedule->call(new VerificaJornadasJob)->daily()->name('VerificaJornadasJob')->onOneServer();
$schedule->call(new VerificaVencimentoFeriasJob)->monthly()->name('VerificaVencimentoFeriasJob')->onOneServer();
$schedule->call(new VerificaSaidaFeriasJob)->monthly()->name('VerificaSaidaFeriasJob')->onOneServer();
$schedule->call(new AvaliacaoNoventaVencimentoJob)->daily()->name('AvaliacaoNoventaVencimentoJob')->onOneServer();
$schedule->command('mybp:limpar-exportacoes')->daily()->name('JobDeletaExportacaoExcel')->onOneServer();
$schedule->command('mybp:aniversariantes')->dailyAt('00:05')->timezone(config('app.timezone'))->name('JobAniversariantesDia')->onOneServer();
$schedule->command('mybp:aniversariantes')->dailyAt('08:00')->timezone(config('app.timezone'))->name('JobAniversariantesDiaRetry')->onOneServer();
$schedule->call(new JobConvocacaoIntermitente())->hourly()->name('JobConvocacaoIntermitente')->onOneServer();
$schedule->call(new JobFerias())->daily()->name('JobFerias')->onOneServer();
$schedule->call(new JobCalculoAvos())->weekly()->name('JobCalculoAvos')->onOneServer();
$schedule->call(new JobCorrigePonto())->daily()->name('JobCorrigePonto')->onOneServer();

// Lembretes de entrega do Weekly Report (janela de 1 minuto no campo tarefas.lembrete)
$schedule->job(new LembreteTarefaJob)
    ->everyMinute()
    ->timezone(config('app.timezone'))
    ->name('LembreteTarefaJob')
    ->onOneServer()
    ->withoutOverlapping(5);

// Comandos Artisan com execução em apenas um servidor
$schedule->command('horizon:snapshot')->everyFiveMinutes()->name('horizon_snapshot')->onOneServer();
$schedule->command('mybp:vencimentoAso')->daily()->name('mybp_vencimentoAso')->onOneServer();
$schedule->command('mybp:ferias')->daily()->name('mybp_ferias')->onOneServer();
$schedule->command('mybp:treinamento-vencimento --chunk-size=2000 --lote-size=100')
    ->fridays()
    ->at('00:00')
    ->name('mybp_treinamento_vencimento')
    ->onOneServer();

$schedule->command('mybp:avaliacao-experiencia')
    ->mondays()
    ->at('00:00')
    ->name('mybp_avaliacao_experiencia')
    ->onOneServer();

$schedule->command('mybp:avaliacao-pendencias')
    ->dailyAt('07:00')
    ->name('mybp_avaliacao_pendencias')
    ->onOneServer();

$schedule->command('mybp:encerrar-avaliacoes-vencidas')
    ->dailyAt('00:10')
    ->name('mybp_encerrar_avaliacoes_vencidas')
    ->onOneServer();

// MyBP Integration Hub: agendamento, publicação de outbox e reconciliação de leases/retenção
$schedule->command('mybp:integrations-schedule')
    ->everyMinute()
    ->name('mybp_integrations_schedule')
    ->onOneServer()
    ->withoutOverlapping(5);

$schedule->command('mybp:integrations-publish-outbox')
    ->everyMinute()
    ->name('mybp_integrations_publish_outbox')
    ->onOneServer()
    ->withoutOverlapping(5);

$schedule->command('mybp:integrations-reconcile')
    ->everyFiveMinutes()
    ->name('mybp_integrations_reconcile')
    ->onOneServer()
    ->withoutOverlapping(10);
