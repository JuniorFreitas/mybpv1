<?php

namespace App\Infrastructure\Ferias;

use App\Domain\Ferias\CalculoAvosClt;
use App\Infrastructure\Shared\Errors\MensagemErroSegura;
use App\Models\PeriodoAquisitivo;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use MasterTag\DataHora;

/**
 * Grava em `ferias_calculo_avos` os avos de cada admissão ativa pela regra da CLT (D-019,
 * `CalculoAvosClt`). Usado pelo `JobCalculoAvos` (semanal: período atual e anterior) e pelo
 * `mybp:calculoAvos` (todos os períodos).
 *
 * - Linha que falta: só é gravada com total maior que zero (regra do script, D-018).
 * - Linha existente: o histórico é recalculado pela CLT e só é regravado se mudou; a
 *   `data_atualizacao` de cada mês que já estava no histórico é mantida.
 * - Admissão sem data de admissão: não há de onde contar o período; é pulada e só entra na contagem
 *   `sem_data_admissao` (não é falha, para não encher o log toda semana).
 * - Falha numa admissão não interrompe as outras (log sem dados pessoais).
 */
class AtualizadorAvosFerias
{
    /** @var array<int, PeriodoAquisitivo> */
    private array $periodos = [];

    /**
     * @param  int|null  $ultimosPeriodos  quantos períodos (os mais recentes) recalcular; `null` = todos
     * @param  bool  $simular  só conta o que faria, sem gravar nada
     * @param  Closure(string): void|null  $saida
     * @return array{admissoes: int, inseridas: int, atualizadas: int, sem_data_admissao: int, falhas: int}
     */
    public function atualizar(?int $ultimosPeriodos = 2, bool $simular = false, ?Closure $saida = null, ?string $hoje = null): array
    {
        $hoje ??= date('Y-m-d');
        $saida ??= static function (string $linha): void {};
        $contagem = ['admissoes' => 0, 'inseridas' => 0, 'atualizadas' => 0, 'sem_data_admissao' => 0, 'falhas' => 0];

        DB::table('admissoes as a')
            ->join('feedback_curriculos as fc', 'a.feedback_id', '=', 'fc.id')
            ->whereNull('a.deleted_at')
            ->whereNull('fc.deleted_at')
            ->whereNotIn('a.feedback_id', DB::table('demissaos')->select('feedback_id'))
            ->select(['a.id as admissao_id', 'a.data_admissao', 'fc.empresa_id'])
            ->orderBy('a.id')
            ->lazyById(500, 'a.id', 'admissao_id')
            ->each(function (object $a) use (&$contagem, $ultimosPeriodos, $simular, $hoje) {
                $contagem['admissoes']++;
                if (trim((string) $a->data_admissao) === '') {
                    $contagem['sem_data_admissao']++;

                    return;
                }
                try {
                    foreach ($this->atualizarAdmissao($a, $ultimosPeriodos, $simular, $hoje) as $acao) {
                        $contagem[$acao]++;
                    }
                } catch (\Throwable $e) {
                    $contagem['falhas']++;
                    Log::warning('ferias.calculo_avos.falha_admissao', [
                        'admissao_id' => $a->admissao_id,
                        'codigo_erro' => MensagemErroSegura::paraGravar($e),
                    ]);
                }
            });

        $verbo = $simular ? 'Gravaria' : 'Gravou';
        $saida("{$contagem['admissoes']} admissão(ões) ativas. {$verbo}: {$contagem['inseridas']} linha(s) nova(s), {$contagem['atualizadas']} atualizada(s). Sem data de admissão (puladas): {$contagem['sem_data_admissao']}. Falhas: {$contagem['falhas']}.");

        return $contagem;
    }

    /**
     * Período aquisitivo pelo ano em que começa (`label` "2026/2027"), criado se não existir (D-017).
     * Pela CLT (D-019), o período de cada pessoa vai do aniversário da admissão naquele ano até a véspera
     * do seguinte; a tabela identifica o período pelo ano de início.
     */
    public function periodoDoAno(int $ano, bool $simular = false): PeriodoAquisitivo
    {
        if (isset($this->periodos[$ano])) {
            return $this->periodos[$ano];
        }

        $periodo = PeriodoAquisitivo::where('ano_inicial', $ano)->first();
        if ($periodo === null) {
            $periodo = new PeriodoAquisitivo(['ano_inicial' => $ano, 'ano_final' => $ano + 1, 'label' => $ano.'/'.($ano + 1)]);
            if (! $simular) {
                $periodo->save();
                Log::info('ferias.calculo_avos.periodo_aquisitivo_criado', ['ano' => $ano, 'periodo_id' => $periodo->id]);
            }
        }

        return $this->periodos[$ano] = $periodo;
    }

    /** @return list<'inseridas'|'atualizadas'> */
    private function atualizarAdmissao(object $a, ?int $ultimosPeriodos, bool $simular, string $hoje): array
    {
        $periodos = CalculoAvosClt::periodosIniciados((string) $a->data_admissao, $hoje);
        if ($ultimosPeriodos !== null) {
            $periodos = array_slice($periodos, -$ultimosPeriodos);
        }

        $acoes = [];
        foreach ($periodos as $p) {
            $periodo = $this->periodoDoAno($p['ano_inicial'], $simular);
            $linhas = CalculoAvosClt::avosDoPeriodo((string) $a->data_admissao, $p['numero'], $periodo->label, $hoje);
            $acao = $this->gravar($a, $periodo, $linhas, $simular);
            if ($acao !== null) {
                $acoes[] = $acao;
            }
        }

        return $acoes;
    }

    /**
     * @param  list<array<string, mixed>>  $linhas
     * @return 'inseridas'|'atualizadas'|null
     */
    private function gravar(object $a, PeriodoAquisitivo $periodo, array $linhas, bool $simular): ?string
    {
        // Sem mês que conte ainda: não grava (regra do script) e não mexe numa linha existente.
        if ($linhas === []) {
            return null;
        }

        $existente = $periodo->exists
            ? DB::table('ferias_calculo_avos')
                ->where('admissao_id', $a->admissao_id)
                ->where('periodo_aquisitivo_id', $periodo->id)
                ->orderBy('id')
                ->first(['id', 'historico', 'total_avos'])
            : null;

        $agora = (new DataHora)->dataHoraInsert();
        $anterior = $existente ? (json_decode((string) $existente->historico, true) ?: []) : [];
        $carimbos = [];
        foreach (is_array($anterior) ? $anterior : [] as $item) {
            if (is_array($item) && isset($item['data_mes'], $item['data_atualizacao'])) {
                $carimbos[$item['data_mes']] = $item['data_atualizacao'];
            }
        }
        $historico = array_map(fn (array $l) => $l + ['data_atualizacao' => $carimbos[$l['data_mes']] ?? $agora], $linhas);
        $total = end($linhas)['total_avos'];

        if ($existente === null) {
            if (! $simular) {
                DB::table('ferias_calculo_avos')->insert([
                    'empresa_id' => $a->empresa_id,
                    'admissao_id' => $a->admissao_id,
                    'periodo_aquisitivo_id' => $periodo->id,
                    'total_avos' => $total,
                    'historico' => json_encode($historico, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                    'atualizado_via_script' => true,
                    'ultima_atualizacao' => $agora,
                ]);
            }

            return 'inseridas';
        }

        if ($this->mesmoHistorico($anterior, $historico) && (float) $existente->total_avos === (float) $total) {
            return null;
        }

        if (! $simular) {
            DB::table('ferias_calculo_avos')->where('id', $existente->id)->update([
                'total_avos' => $total,
                'historico' => json_encode($historico, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'ultima_atualizacao' => $agora,
            ]);
        }

        return 'atualizadas';
    }

    /** Mesmos meses, com os mesmos totais e datas (o carimbo de atualização não conta). */
    private function mesmoHistorico(mixed $anterior, array $novo): bool
    {
        if (! is_array($anterior) || count($anterior) !== count($novo)) {
            return false;
        }

        $chave = fn ($l) => is_array($l) ? [$l['data_mes'] ?? null, $l['adquirido_em'] ?? null, (float) ($l['total_avos'] ?? 0)] : null;

        return array_map($chave, array_values($anterior)) === array_map($chave, $novo);
    }
}
