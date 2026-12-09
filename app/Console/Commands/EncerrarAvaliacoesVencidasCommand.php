<?php

namespace App\Console\Commands;

use App\Models\Avaliacao;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class EncerrarAvaliacoesVencidasCommand extends Command
{
    protected $signature = 'mybp:encerrar-avaliacoes-vencidas';

    protected $description = 'Encerra avaliações Aberta ou Aguardando Início cujo vencimento já passou';

    public function handle(): int
    {
        $statusElegiveis = [
            Avaliacao::STATUS_ABERTA,
            Avaliacao::STATUS_AGUARDANDO_INICIO,
        ];

        // Comparação sargável (sem DATE()): data_fim_prazo já grava 23:59:59 no dia do prazo.
        $inicioHoje = now()->startOfDay()->format('Y-m-d H:i:s');
        $placeholders = implode(',', array_fill(0, count($statusElegiveis), '?'));

        $empresaIds = collect(DB::select(
            "select distinct empresa_id from avaliacoes
             where ativo = 1
               and status in ({$placeholders})
               and data_fim_prazo < ?",
            array_merge($statusElegiveis, [$inicioHoje])
        ))->pluck('empresa_id')->filter()->values();

        if ($empresaIds->isEmpty()) {
            $this->info('Nenhuma avaliação vencida encontrada para encerramento.');

            return self::SUCCESS;
        }

        $totalAtualizado = 0;

        foreach ($empresaIds as $empresaId) {
            $bindings = array_merge(
                [Avaliacao::STATUS_ENCERRADA, $empresaId],
                $statusElegiveis,
                [$inicioHoje]
            );

            $atualizados = DB::update(
                "update avaliacoes
                 set status = ?
                 where empresa_id = ?
                   and ativo = 1
                   and status in ({$placeholders})
                   and data_fim_prazo < ?",
                $bindings
            );

            if ($atualizados > 0) {
                Cache::forget("lista_av_grp_ano_{$empresaId}");
                $this->info("Empresa {$empresaId}: {$atualizados} avaliação(ões) encerrada(s).");
                $totalAtualizado += $atualizados;
            }
        }

        $this->info("Total de avaliações encerradas: {$totalAtualizado}.");

        return self::SUCCESS;
    }
}
