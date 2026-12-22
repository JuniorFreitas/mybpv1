<?php

namespace App\Jobs\Rotinas;

use App\Infrastructure\Ferias\AtualizadorAvosFerias;
use App\Infrastructure\Shared\Errors\MensagemErroSegura;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class JobCalculoAvos implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public $tries = 3;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct() {}

    public function __invoke()
    {
        $this->handle();
    }

    /**
     * Recalcula pela CLT (D-019) os avos do período atual e do anterior de cada admissão ativa; abre a
     * linha que falta (D-018) e cria o período aquisitivo do ano se não existir (D-017). A regra está em
     * `App\Domain\Ferias\CalculoAvosClt` e a gravação em `AtualizadorAvosFerias`.
     *
     * O período anterior entra porque o último mês dele pode ter contado depois da última execução.
     */
    public function handle()
    {
        try {
            $contagem = app(AtualizadorAvosFerias::class)->atualizar(ultimosPeriodos: 2);
            if ($contagem['sem_data_admissao'] > 0) {
                \Log::info('ferias.calculo_avos.sem_data_admissao', ['quantidade' => $contagem['sem_data_admissao']]);
            }
            if ($contagem['falhas'] > 0) {
                \Log::warning('ferias.calculo_avos.concluido_com_falhas', ['falhas' => $contagem['falhas'], 'total' => $contagem['admissoes']]);
            }

            // NAO FAZER AGORA - AGUARDANDO DEFINICAO DE REGRAS DE NEGOCIO (DANY)
        } catch (\Exception $e) {
            \Log::error('ferias.calculo_avos.falhou', ['codigo_erro' => MensagemErroSegura::paraGravar($e)]);
        }

    }
}
