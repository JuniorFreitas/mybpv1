<?php

namespace App\Jobs\controle_ponto;

use App\Models\EmpresaConfig;
use App\Models\Feriado;
use App\Models\OcorrenciaJornada;
use App\Models\PontoEletronico;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use MasterTag\DataHora;

class VerificaJornadasJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;

    public function __construct()
    {
    }

    //Comentar esse metodo se for usar com Job
    public function __invoke()
    {
        $this->handle();
    }

    public function handle()
    {
        $fim = new DataHora();
        $fim->setSegundo(59);
        $fim->setMinuto(59);
        $fim->setHora(23);
        $fim->subtrairDia(1);

        $inicio = new DataHora($fim->dataHoraInsert());
        $inicio->setSegundo(0);
        $inicio->setMinuto(0);
        $inicio->setHora(0);

        $dataOntemSql = $fim->dataInsert();
        $dataOntemBr = $fim->dataCompleta();
        $inicioSql = $inicio->dataHoraInsert();
        $fimSql = $fim->dataHoraInsert();

        $listaDeEmprasaID = DB::table('users')
            ->where('ativo', 1)
            ->where('temp', 0)
            ->whereNull('deleted_at')
            ->whereNotNull('empresa_id')
            ->distinct()
            ->pluck('empresa_id')
            ->toArray();

        foreach ($listaDeEmprasaID as $empresa_id) {
            try {
                DB::beginTransaction();
                $this->processarEmpresa((int) $empresa_id, $dataOntemSql, $dataOntemBr, $inicioSql, $fimSql);
                DB::commit();
            } catch (\Throwable $e) {
                DB::rollBack();
                \Log::error($e->getFile() . " - " . $e->getMessage() . " - " . $e->getCode() . " - empresa {$empresa_id} Verifica Jornada");
            }
        }

        try {
            //Verificar as jornadas que estão dentro que nao passaram dos limites de horario, ou ocorrencia nao trabalhadas (tudo certo com essas)
            PontoEletronico::withoutGlobalScopes()->where(function ($q) {
                $q->where(function ($q) {
                    $q->whereHas('Periodos', function ($q) {
                        $q->select(DB::raw('sum(minutos) as duracao'))
                            ->whereNotNull('entrada')->whereNotNull('saida');
                        $q->havingRaw('duracao <= ponto_eletronicos.duracao + ponto_eletronicos.limite_tolerancia');
                    })
                        ->whereHas('Periodos', function ($q) {
                            $q->select(DB::raw('sum(minutos) as duracao'))
                                ->whereNotNull('entrada')->whereNotNull('saida');
                            $q->havingRaw('duracao >= ponto_eletronicos.duracao - ponto_eletronicos.limite_tolerancia');
                        });
                })
                    ->orWhereHas('Ocorrencia', function ($q) {
                        $q->whereTrabalhado(false);
                    });
            })
                ->whereBetween('created_at', [$inicioSql, $fimSql])
                ->whereVerificado(false)
                ->update(['verificado' => true]);
        } catch (\Throwable $e) {
            \Log::error($e->getFile() . " - " . $e->getMessage() . " - " . $e->getCode() . ' Verifica Jornada (verificado)');
        }
    }

    private function processarEmpresa(int $empresa_id, string $dataOntemSql, string $dataOntemBr, string $inicioSql, string $fimSql): void
    {
        $config = EmpresaConfig::where('empresa_id', $empresa_id)
            ->first(['tempo_limite_falta', 'tempo_limite_saida', 'limite_tolerancia']);

        if (!$config) {
            return;
        }

        $funcionarioIds = DB::table('empresa_funcionarios as ef')
            ->join('users as u', function ($join) use ($empresa_id) {
                $join->on('u.id', '=', 'ef.funcionario_id')
                    ->where('u.empresa_id', $empresa_id)
                    ->where('u.ativo', 1)
                    ->where('u.temp', 0)
                    ->whereNull('u.deleted_at');
            })
            ->where('ef.empresa_id', $empresa_id)
            ->distinct()
            ->pluck('u.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (empty($funcionarioIds)) {
            return;
        }

        $temFeriado = Feriado::withoutGlobalScopes()
            ->where('empresa_id', $empresa_id)
            ->where('data', $dataOntemSql)
            ->first(['id', 'descricao']);

        $escalasPorFuncionario = DB::table('funcionario_escalas as fe')
            ->join('empresa_escalas as ee', function ($join) use ($empresa_id) {
                $join->on('ee.id', '=', 'fe.escala_id')
                    ->where('ee.empresa_id', $empresa_id)
                    ->whereNull('ee.deleted_at');
            })
            ->whereIn('fe.funcionario_id', $funcionarioIds)
            ->select(['fe.funcionario_id', 'fe.escala_id'])
            ->get()
            ->groupBy('funcionario_id')
            ->map(fn ($itens) => (int) $itens->first()->escala_id);

        if ($escalasPorFuncionario->isEmpty()) {
            return;
        }

        $pontosExistentes = DB::table('ponto_eletronicos')
            ->where('empresa_id', $empresa_id)
            ->whereBetween('created_at', [$inicioSql, $fimSql])
            ->whereIn('funcionario_id', $funcionarioIds)
            ->select(['funcionario_id', 'jornada_id'])
            ->get()
            ->mapWithKeys(fn ($p) => ["{$p->funcionario_id}:{$p->jornada_id}" => true])
            ->all();

        $jornadasPorEscala = [];

        foreach ($funcionarioIds as $funcionarioId) {
            $escalaId = $escalasPorFuncionario->get($funcionarioId);
            if (!$escalaId) {
                continue;
            }

            if (!array_key_exists($escalaId, $jornadasPorEscala)) {
                $jornadasPorEscala[$escalaId] = PontoEletronico::getJornadaAtual($escalaId, $dataOntemBr);
            }

            $jornada = $jornadasPorEscala[$escalaId];
            if (!$jornada) {
                continue;
            }

            $ocorrencia = $jornada->Ocorrencia;
            if (!$ocorrencia) {
                continue;
            }

            if (isset($pontosExistentes["{$funcionarioId}:{$jornada->id}"])) {
                continue;
            }

            if ($ocorrencia->trabalhado) {
                if ($temFeriado) {
                    PontoEletronico::withoutGlobalScopes()->create([
                        'empresa_id' => $empresa_id,
                        'funcionario_id' => $funcionarioId,
                        'jornada_id' => $jornada->id,
                        'ocorrencia_id' => OcorrenciaJornada::FERIADO,
                        'tempo_limite_falta' => $config->tempo_limite_falta,
                        'tempo_limite_saida' => $config->tempo_limite_saida,
                        'limite_tolerancia' => $config->limite_tolerancia,
                        'verificado' => true,
                        'justificativa' => "Feriado: {$temFeriado->descricao}",
                        'duracao' => $jornada->getTotalMinutos(),
                        'created_at' => $fimSql,
                        'updated_at' => $fimSql,
                    ]);
                } else {
                    $ponto = PontoEletronico::withoutGlobalScopes()->create([
                        'empresa_id' => $empresa_id,
                        'funcionario_id' => $funcionarioId,
                        'jornada_id' => $jornada->id,
                        'ocorrencia_id' => OcorrenciaJornada::FALTA,
                        'tempo_limite_falta' => $config->tempo_limite_falta,
                        'tempo_limite_saida' => $config->tempo_limite_saida,
                        'limite_tolerancia' => $config->limite_tolerancia,
                        'verificado' => true,
                        'duracao' => $jornada->getTotalMinutos(),
                        'created_at' => $fimSql,
                        'updated_at' => $fimSql,
                    ]);
                    $ponto->recalcularDuracoes();
                }
            } else {
                PontoEletronico::withoutGlobalScopes()->create([
                    'empresa_id' => $empresa_id,
                    'funcionario_id' => $funcionarioId,
                    'jornada_id' => $jornada->id,
                    'ocorrencia_id' => $ocorrencia->id,
                    'tempo_limite_falta' => $config->tempo_limite_falta,
                    'tempo_limite_saida' => $config->tempo_limite_saida,
                    'limite_tolerancia' => $config->limite_tolerancia,
                    'verificado' => true,
                    'duracao' => $ocorrencia->conta_horas ? $jornada->getTotalMinutos() : 0,
                    'created_at' => $fimSql,
                    'updated_at' => $fimSql,
                ]);
            }
        }
    }
}
