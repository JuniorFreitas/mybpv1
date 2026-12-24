<?php

namespace App\Jobs\controle_ponto;

use App\Events\Notificacoes\NotificacaoEvent;
use App\Models\Exportacao;
use App\Models\Feriado;
use App\Models\Sistema;
use App\Models\User;
use App\Scopes\ScopeEmpresa;
use App\Support\Pdf\ArmazenamentoExportacaoPdf;
use App\Support\Pdf\GeradorPdfEmPartes;
use Generator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use MasterTag\DataHora;

/**
 * Folha de ponto manual (uma folha por colaborador) gerada na fila.
 *
 * O payload leva só os parâmetros; os colaboradores são carregados e
 * renderizados em blocos (GeradorPdfEmPartes), então a memória não cresce
 * com a quantidade de selecionados.
 */
class JobExportaPontoManualPdf implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public const VIEW = 'pdf.controle-ponto.ponto-manual.manual';
    public const COLABORADORES_POR_PARTE = 10;
    private const LOCAL = 'Folha de Ponto Manual PDF';

    public $tries = 3;
    public $queue;
    public $timeout = 600;

    /**
     * @param array<string, mixed> $request usuario_id, quem_gerou, selecionados, data_inicio, data_fim, dias
     */
    public function __construct($usuario, public array $request)
    {
    }

    public function handle(GeradorPdfEmPartes $gerador, ArmazenamentoExportacaoPdf $armazenamento): void
    {
        $usuario = User::find($this->request['usuario_id'] ?? null);
        if (!$usuario) {
            Log::warning('ponto_manual.pdf.usuario_inexistente', ['user_id' => $this->request['usuario_id'] ?? null]);
            return;
        }

        $empresaId = (int) $usuario->empresa_id;
        $nomeArquivo = "folhadepontomanual_{$empresaId}_" . (new DataHora())->nomeUnico() . '.pdf';

        $arquivo = $gerador->gerar(
            self::VIEW,
            $this->blocosDeColaboradores($empresaId),
            $this->dadosComuns($empresaId),
            [],
            ['chave_linhas' => 'selecionados', 'com_rodape' => false]
        );

        $armazenamento->enviar($arquivo, $nomeArquivo);

        Exportacao::create([
            'user_id' => $usuario->id,
            'arquivo' => $nomeArquivo,
            'local' => self::LOCAL,
            'removido' => false,
        ]);

        Event::dispatch(new NotificacaoEvent([
            'user_id' => $usuario->id,
            'local' => self::LOCAL,
        ], NotificacaoEvent::EXPORTACAO_PDF, NotificacaoEvent::TIPO_PADRAO));
    }

    /**
     * Ordena todos os selecionados por nome com uma consulta leve (só ids) e
     * carrega os detalhes bloco a bloco, preservando a ordem.
     *
     * @return Generator<int, list<array<string, mixed>>>
     */
    private function blocosDeColaboradores(int $empresaId): Generator
    {
        $idsOrdenados = $this->consultaColaboradores($empresaId)
            ->orderBy('c.nome')
            ->orderBy('fc.id')
            ->pluck('fc.id')
            ->unique()
            ->values()
            ->all();

        $empresas = [];

        foreach (array_chunk($idsOrdenados, self::COLABORADORES_POR_PARTE) as $ids) {
            $registros = $this->consultaColaboradores($empresaId)
                ->whereIn('fc.id', $ids)
                ->select(
                    'fc.id',
                    'c.nome',
                    DB::raw("DATE_FORMAT(a.data_admissao, '%d/%m/%Y') AS data_admissao"),
                    'a.cargo',
                    'a.matricula',
                    'a.pis',
                    DB::raw("CONCAT(da2.ctps_numero, '-', da2.ctps_serie) AS ctps"),
                    'a.centro_custo_filial_id'
                )
                ->get()
                ->keyBy('id');

            $bloco = [];
            foreach ($ids as $id) {
                $registro = $registros->get($id);
                if (!$registro) {
                    continue;
                }

                $filialId = $registro->centro_custo_filial_id;
                $chaveEmpresa = $filialId ?? 'matriz';
                $empresas[$chaveEmpresa] ??= Sistema::getEmpresaFilialMatriz($filialId, $empresaId);

                $bloco[] = [
                    'id' => $registro->id,
                    'nome' => $registro->nome,
                    'data_admissao' => $registro->data_admissao,
                    'cargo' => $registro->cargo,
                    'matricula' => $registro->matricula,
                    'pis' => $registro->pis,
                    'ctps' => $registro->ctps,
                    'empresa' => $empresas[$chaveEmpresa],
                ];
            }

            yield $bloco;
        }
    }

    private function consultaColaboradores(int $empresaId): Builder
    {
        return DB::table('feedback_curriculos AS fc')
            ->join('curriculos AS c', 'fc.curriculo_id', '=', 'c.id')
            ->join('admissoes AS a', function ($join) {
                $join->on('fc.id', '=', 'a.feedback_id')
                    ->where('a.status', '=', 'admitido')
                    ->whereNull('a.deleted_at');
            })
            ->join('centro_custos AS cc', 'a.centro_custo_id', '=', 'cc.id')
            ->leftJoin('dados_admissaos AS da2', 'a.id', '=', 'da2.admissao_id')
            ->whereIn('fc.id', $this->request['selecionados'] ?? [])
            ->whereNull('fc.deleted_at')
            ->where('fc.empresa_id', $empresaId);
    }

    /**
     * @return array<string, mixed>
     */
    private function dadosComuns(int $empresaId): array
    {
        $dias = collect($this->request['dias'] ?? []);
        $repouso = $dias->filter(fn ($dia) => $dia['repouso'])->map(fn ($dia) => $dia['label'])->values()->all();
        $diasNormais = $dias->filter(fn ($dia) => !$dia['repouso']);

        $labeldia = $diasNormais
            ->map(fn ($dia) => mb_strtoupper(mb_substr($dia['label'], 0, 3)) . ' - ' . $dia['entrada'] . ' às ' . $dia['saida'])
            ->implode(' | ');

        return [
            'periodo' => DataHora::dataFormatada($this->request['data_inicio']) . ' à ' . DataHora::dataFormatada($this->request['data_fim']),
            'calendario' => $this->calendario($empresaId, $repouso, $diasNormais->all()),
            'repouso' => mb_strtoupper(implode('/', $repouso)),
            'labeldia' => $labeldia,
            'quem_gerou' => $this->request['quem_gerou'] ?? '',
            'data_geracao' => (new DataHora())->dataHoraCompleta(),
        ];
    }

    /**
     * @param list<string> $repouso
     * @param array<string, array<string, mixed>> $diasNormais indexado pelo dia da semana (diaSemanaExtCarac)
     * @return list<array<string, mixed>>
     */
    private function calendario(int $empresaId, array $repouso, array $diasNormais): array
    {
        $inicio = new DataHora($this->request['data_inicio']);
        $fim = new DataHora($this->request['data_fim']);

        // Na fila não há usuário autenticado: o ScopeEmpresa antigo não filtraria a empresa
        $feriados = Feriado::withoutGlobalScope(ScopeEmpresa::class)
            ->where('empresa_id', $empresaId)
            ->where('ativo', true)
            ->whereBetween('data', [$inicio->dataInsert(), $fim->dataInsert()])
            ->pluck('data')
            ->map(fn ($data) => (new DataHora($data))->dataInsert())
            ->flip();

        $quantidadeDias = DataHora::diferencaDias($inicio->dataInsert(), $fim->dataInsert());
        $inicio->subtrairDia(1);

        $calendario = [];
        foreach (range(0, $quantidadeDias) as $ignorado) {
            $dia = new DataHora($inicio->addDia(1));
            $diaSemana = $dia->diaSemanaExtM();
            $horario = $diasNormais[$dia->diaSemanaExtCarac()] ?? null;

            $calendario[] = [
                'feriado' => $feriados->has($dia->dataInsert()),
                'dia' => substr($dia->dataCompleta(), 0, 2),
                'diaExt' => mb_substr($diaSemana, 0, 3),
                'repouso' => in_array($diaSemana, $repouso),
                'entrada' => $horario['entrada'] ?? '',
                'intervalo_almoco' => $horario['intervalo_almoco'] ?? '',
                'fim_intervalo_almoco' => $horario['fim_intervalo_almoco'] ?? '',
                'saida' => $horario['saida'] ?? '',
            ];
        }

        return $calendario;
    }
}
