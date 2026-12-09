<?php

namespace App\Services\Avaliacoes;

use App\Models\Avaliacao;
use App\Models\AvaliacaoProrrogacao;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use MasterTag\DataHora;

class AvaliacaoProrrogacaoService
{
    /**
     * Reabre avaliação Encerrada (ou vencida) para Aberta, prorroga o prazo e grava histórico.
     *
     * @param  array{motivo: string, data_fim_prazo: string}  $dados
     */
    public function reabrirProrrogar(Avaliacao $avaliacao, User $usuario, array $dados): AvaliacaoProrrogacao
    {
        $motivo = trim((string) ($dados['motivo'] ?? ''));
        $novaDataFim = trim((string) ($dados['data_fim_prazo'] ?? ''));

        if ($motivo === '') {
            throw new InvalidArgumentException('Informe o motivo da reabertura/prorrogação.');
        }

        if (mb_strlen($motivo) < 10) {
            throw new InvalidArgumentException('O motivo deve ter pelo menos 10 caracteres.');
        }

        if ($novaDataFim === '') {
            throw new InvalidArgumentException('Informe a nova data fim do prazo.');
        }

        if (! in_array($avaliacao->status, [Avaliacao::STATUS_ENCERRADA, Avaliacao::STATUS_AGUARDANDO_INICIO], true)) {
            throw new InvalidArgumentException('Só é possível reabrir avaliações Encerrada ou Aguardando Início.');
        }

        $novaDataFimInsert = (new DataHora($novaDataFim . ' 23:59:59'))->dataHoraInsert();
        $novaDataFimCarbon = \Carbon\Carbon::parse($novaDataFimInsert)->endOfDay();

        if ($novaDataFimCarbon->lt(now()->startOfDay())) {
            throw new InvalidArgumentException('A nova data fim deve ser hoje ou uma data futura.');
        }

        $inicioPrazo = $avaliacao->getRawOriginal('data_inicio_prazo');
        if ($inicioPrazo && $novaDataFimCarbon->lt(\Carbon\Carbon::parse($inicioPrazo)->startOfDay())) {
            throw new InvalidArgumentException('A nova data fim não pode ser anterior à data início.');
        }

        return DB::transaction(function () use ($avaliacao, $usuario, $motivo, $novaDataFim, $novaDataFimInsert) {
            $atual = Avaliacao::query()->whereKey($avaliacao->id)->lockForUpdate()->firstOrFail();
            $avaliacao->setRawAttributes($atual->getAttributes(), true);

            if (! in_array($avaliacao->status, [Avaliacao::STATUS_ENCERRADA, Avaliacao::STATUS_AGUARDANDO_INICIO], true)) {
                throw new InvalidArgumentException('Só é possível reabrir avaliações Encerrada ou Aguardando Início.');
            }

            $statusAnterior = $avaliacao->status;
            $prazoAnterior = $avaliacao->getRawOriginal('data_fim_prazo');

            $avaliacao->update([
                'status' => Avaliacao::STATUS_ABERTA,
                'data_fim_prazo' => $novaDataFim,
            ]);

            $historico = AvaliacaoProrrogacao::create([
                'empresa_id' => $avaliacao->empresa_id,
                'avaliacao_id' => $avaliacao->id,
                'user_id' => $usuario->id,
                'status_anterior' => $statusAnterior,
                'status_novo' => Avaliacao::STATUS_ABERTA,
                'data_fim_prazo_anterior' => $prazoAnterior,
                'data_fim_prazo_nova' => $novaDataFimInsert,
                'motivo' => $motivo,
            ]);

            Cache::forget('lista_av_grp_ano_' . $avaliacao->empresa_id);

            return $historico->load('User:id,nome,login');
        });
    }
}
