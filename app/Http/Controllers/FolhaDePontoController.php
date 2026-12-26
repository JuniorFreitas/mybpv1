<?php

namespace App\Http\Controllers;

use App\Http\Requests\Ponto\RelatorioSinteticoExportacaoRequest;
use App\Models\Admissao;
use App\Models\CentroCusto;
use App\Models\EmpresaConfig;
use App\Models\EmpresaEscala;
use App\Models\FeedbackCurriculo;
use App\Models\Feriado;
use App\Models\OcorrenciaJornada;
use App\Models\PontoEletronico;
use App\Models\Sistema;
use App\Models\User;
use Carbon\CarbonInterval;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use MasterTag\DataHora;
use PDF;

class FolhaDePontoController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        /*$lista = PontoEletronico::get();
        foreach ($lista as $ponto){
            $ponto->duracao_extra = $ponto->horas_extra;
            $ponto->duracao_normal = $ponto->horas_normal;
            $ponto->duracao_noturna = $ponto->horas_noturna;
            $ponto->save();
        }*/
        return view('g.controle-ponto.folha-ponto.index');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function show(User $user)
    {

    }

    /**
     * @param User $user
     * @return \Illuminate\Http\JsonResponse
     */
    public function edit(User $user)
    {
        $funcionario = User::select(['id', 'nome', 'empresa_id', 'login as email'])
            ->whereEmpresaId(auth()->user()->empresa_id)
            ->whereId($user->id)
            ->first();

        if (!$funcionario) {
            return response()->json(['msg' => 'Funcionário não encontrado'], 400);
        }

        $feedbackCurriculo = FeedbackCurriculo::whereCurriculoId($funcionario->id)
            ->whereEmpresaId($funcionario->empresa_id)
            ->first();

        $dadosDoFuncionario = [
            'nome' => $funcionario->nome,
            'matricula' => 'NÃO INFORMADO',
            'data_admissao' => 'NÃO INFORMADO',
            'cargo' => 'NÃO INFORMADO',
            'centro_custo' => 'NÃO INFORMADO',
            'area' => 'NÃO INFORMADO',
            'u_token' => ''
        ];

        if ($feedbackCurriculo) {
            $admissao = $feedbackCurriculo->Admissao;
            $dadosDoFuncionario = [
                'nome' => $funcionario->nome,
                'matricula' => $admissao->matricula ?: "NÃO INFORMADO",
                'data_admissao' => $admissao->data_admissao,
                'cargo' => $admissao->cargo,
                'centro_custo' => $admissao->CentroCusto ? $admissao->CentroCusto->label : "NÃO INFORMADO",
                'area' => $admissao->AreaEtiqueta ? $admissao->AreaEtiqueta->label : "NÃO INFORMADO",
                'u_token' => \Crypt::encrypt($funcionario->id)
            ];
        }

        return $funcionario->dados_funcionario = $dadosDoFuncionario;

    }

    /**
     * Update the specified resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }

    public function buscarFrequencia(Request $request, User $user)
    {
        $funcionario = User::whereEmpresaId(auth()->user()->empresa_id)->whereId($user->id)->first();

        if (!$funcionario) {
            return response()->json(['msg' => 'Funcionário não encontrado'], 400);
        }

        $intervalo = explode(" até ", $request->intervalo);
        $inicio = new DataHora($intervalo[0] . " 00:00:00");
        $fim = new DataHora($intervalo[1] . " 23:59:59");

        $lista = PontoEletronico::whereBetween('created_at', [$inicio->dataHoraInsert(), $fim->dataHoraInsert()])
            //$lista = PontoEletronico::whereBetween('created_at',[$inicio->dataHoraInsert(),$fim->dataHoraInsert()])
            ->whereFuncionarioId($funcionario->id)
            ->with([
                'Ocorrencia:id,descricao,trabalhado,conta_horas',
                'Periodos' => function ($q) {
                    $q->select(['id', 'arquivo_id_entrada', 'arquivo_id_saida', 'ponto_id', 'entrada', 'saida'])
                        ->with(['FotoEntrada', 'FotoSaida'])
                        ->withTrashed()->orderBy('created_at');
                },
                'PeriodosEmAberto' => function ($q) {
                    $q->select(['id', 'ponto_id'])->with(['FotoEntrada', 'FotoSaida'])->withTrashed();
                },
                'Jornada' => function ($q) {
                    $q->withTrashed()
                        ->with([
                            'Ocorrencia:id,descricao,trabalhado,conta_horas',
                            'Escala' => function ($q) {
                                $q->withTrashed();
                            },
                        ]);
                },
            ])
//            ->with([
//                'PeriodosEmAberto:id,ponto_id',
//                'Jornada.Ocorrencia:id,descricao,trabalhado,conta_horas',
//                'Jornada.Escala',
//                'Ocorrencia:id,descricao,trabalhado,conta_horas',
//                'Periodos' => function ($q) {
//                    $q->orderBy('created_at')->select(['id', 'ponto_id', 'entrada', 'saida']);
//                },
//            ])
            ->orderBy('created_at')
            ->get();

        $dias = [];

        $feriadosPorData = Feriado::where('empresa_id', auth()->user()->empresa_id)
            ->whereBetween('data', [$inicio->dataInsert(), $fim->dataInsert()])
            ->whereAtivo(true)
            ->get(['descricao', 'id', 'data'])
            ->keyBy(fn ($f) => is_string($f->data) ? substr($f->data, 0, 10) : $f->data?->format('Y-m-d'));

        $qnt_dias = DataHora::diferencaDias($inicio->dataHoraInsert(), $fim->dataHoraInsert());
        foreach (range(0, $qnt_dias) as $d) {
            $dataD = new DataHora($inicio->dataHoraInsert());
            $dh = $dataD->addDia($d, true);
            $feriado = $feriadosPorData->get($dataD->dataInsert());
            $ponto = $lista->where('dia', '=', $dh)->first();

            $dias[] = [
                'dia' => $dh,
                'diaSem' => $dataD->diaSemanaExtM(),
                'diaSemana' => substr($dataD->diaSemanaExtM(), 0, 3),
                'feriado' => $feriado,
                'ponto' => $ponto
            ];
        }

        return response()->json([
            'pontos' => $lista,
            'ocorrencia_falta' => OcorrenciaJornada::FALTA,
            'calendario' => $dias,
        ], 200);
    }

    // Função para formatar valores menores que 10 com zero à esquerda
    public function formataTempo($value)
    {
        return str_pad($value, 2, '0', STR_PAD_LEFT);
    }

// Função para formatar uma quantidade de minutos em horas e minutos
    function formataHoras($quantidade_minutos)
    {
        // Retorna "00h:00m" se a quantidade de minutos for zero
        if ($quantidade_minutos === 0) {
            return "00h:00m";
        }

        // Cria o intervalo de tempo com base na quantidade de minutos
        $intervalo = CarbonInterval::minutes(abs($quantidade_minutos));

        // Calcula as horas totais e minutos restantes
        $horas = floor($intervalo->totalHours); // Total de horas (inclui dias convertidos para horas)
        $minutos = $intervalo->minutes % 60;    // Minutos restantes entre 0 e 59

        // Retorna o resultado no formato "Xh:Ym" com zero à esquerda quando necessário
        return sprintf("%02dh:%02dm", $horas, $minutos);
    }

    public function imprimir(Request $request, $user)
    {
        $u_token = \Crypt::decrypt($user);
        $funcionario = User::whereEmpresaId(auth()->user()->empresa_id)->whereId($u_token)->first();

        if (!$funcionario) {
            return response()->json(['msg' => 'Funcionário não encontrado'], 400);
        }

        $intervaloText = $request->intervalo;
        $intervalo = explode(" até ", $request->intervalo);
        $inicio = new DataHora($intervalo[0] . " 00:00:00");
        $fim = new DataHora($intervalo[1] . " 23:59:59");

        $lista = PontoEletronico::whereBetween('created_at', [$inicio->dataHoraInsert(), $fim->dataHoraInsert()])
            ->whereFuncionarioId($funcionario->id)
            ->with([
                'Ocorrencia:id,descricao,trabalhado,conta_horas',
                'Periodos' => function ($q) {
                    $q->select(['id', 'arquivo_id_entrada', 'arquivo_id_saida', 'ponto_id', 'entrada', 'saida'])
                        ->withTrashed()->orderBy('created_at');
                },
                'PeriodosEmAberto' => function ($q) {
                    $q->select(['id', 'ponto_id'])->with(['FotoEntrada', 'FotoSaida'])->withTrashed();
                },
                'Jornada' => function ($q) {
                    $q->withTrashed()
                        ->with([
                            'Ocorrencia:id,descricao,trabalhado,conta_horas',
                            'Escala' => function ($q) {
                                $q->withTrashed();
                            },
                        ]);
                },
            ])
            ->orderBy('created_at')
            ->get();

        $dias = [];
        $feriadosPorData = Feriado::where('empresa_id', auth()->user()->empresa_id)
            ->whereBetween('data', [$inicio->dataInsert(), $fim->dataInsert()])
            ->whereAtivo(true)
            ->get(['descricao', 'id', 'data'])
            ->keyBy(fn ($f) => is_string($f->data) ? substr($f->data, 0, 10) : $f->data?->format('Y-m-d'));
        $qnt_dias = DataHora::diferencaDias($inicio->dataHoraInsert(), $fim->dataHoraInsert());

        foreach (range(0, $qnt_dias) as $d) {
            $dataD = new DataHora($inicio->dataHoraInsert());
            $dh = $dataD->addDia($d, true);
            $feriado = $feriadosPorData->get($dataD->dataInsert());
            $ponto = $lista->where('dia', '=', $dh)->first();

            $dias[] = [
                'dia' => $dh,
                'diaSem' => $dataD->diaSemanaExtM(),
                'diaSemana' => substr($dataD->diaSemanaExtM(), 0, 3),
                'feriado' => $feriado,
                'ponto' => $ponto
            ];
        }

        $quantidadeFaltas = $lista->filter(function ($ponto) {
            return $ponto->ocorrencia_id === OcorrenciaJornada::FALTA;
        })->count();

        $totalHorasNormais = $lista->filter(function ($ponto) {
            return empty($ponto->periodos_em_aberto);
        })->sum('duracao_normal');

        $totalHorasNoturnas = $lista->filter(function ($ponto) {
            return empty($ponto->periodos_em_aberto);
        })->sum('duracao_noturna');

        $totalHorasExtra = $lista->filter(function ($ponto) {
            return empty($ponto->periodos_em_aberto);
        })->sum(function ($ponto) {
            return $ponto->duracao_extra > 0 ? $ponto->duracao_extra : 0;
        });

        $totalHorasNegativas = $lista->filter(function ($ponto) {
            return empty($ponto->periodos_em_aberto);
        })->sum(function ($ponto) {
            return $ponto->duracao_extra < 0 ? abs($ponto->duracao_extra) : 0;
        });

        $saldoHoras = ($totalHorasExtra + $totalHorasNoturnas) - $totalHorasNegativas;

        $escalasUnicas = collect($lista)
            ->pluck('jornada.escala')              // Pega todas as escalas dos registros
            ->unique('id')                         // Filtra por ID para remover duplicatas
            ->filter()                             // Remove quaisquer valores nulos
            ->values();                            // Reorganiza os índices

        $curriculo = \DB::table('curriculos')->select(['id', 'cpf'])->where('id', $funcionario->id)->first();
        $cpf = $curriculo && $curriculo->cpf ? $curriculo->cpf : "";

        $arrayDados = [
            'dados' => $funcionario,
            'lista' => $lista,
            'ocorrencia_falta' => OcorrenciaJornada::FALTA,
            'calendario' => $dias,
            'quantidade_faltas' => $quantidadeFaltas,
            'totalHorasNormais' => $this->formataHoras($totalHorasNormais),
            'totalHorasNoturnas' => $this->formataHoras($totalHorasNoturnas),
            'totalHorasExtra' => $this->formataHoras($totalHorasExtra),
            'totalHorasNegativas' => $this->formataHoras($totalHorasNegativas),
            'saldoValor' => ($totalHorasExtra + $totalHorasNoturnas) - $totalHorasNegativas,
            'saldoDeHoras' => $this->formataHoras($saldoHoras),
            'razao_social' => auth()->user()->DadosEmpresa->razao_social,
            'intervaloText' => $intervaloText,
            'escala' => $escalasUnicas,
            'multi_escalas' => $escalasUnicas->count() > 1,
            'cpf' => $cpf
        ];

        $pdf = PDF::loadView('pdf.controle-ponto.folha-ponto.pdf2', $arrayDados);
        $pdf->setPaper('A4', 'portrait');
        return $pdf->stream("Folha de ponto" . Str::slug($funcionario->nome) . ".pdf");

    }

    public function atualizarLista(Request $request)
    {
        $hoje = new DataHora();
        $porPagina = $request->get('porPagina');

        //Lista de funcionarios da empresa
//        $resultado = auth()->user()->Empresa->EmpresaFuncionarios()->whereAtivo(true)->whereTemp(false)->has('EscalasFuncionario');

//        $resultado = auth()->user()->Empresa->EmpresaFuncionarios()->whereAtivo(true)->whereTemp(false)
//            ->has('EscalasFuncionario')
//            ->whereHas('Feedback', function ($q) use ($request) {
//                if ($request->status == 'admitidos'){
//                    $q->admitidos();
//                }else{
//                    $q->demitidos();
//                }
//            });

        if (auth()->user()->can('controle_ponto_folha-ponto_adm')) {
            $user = auth()->user()->Empresa->EmpresaFuncionarios()->whereAtivo(true)->whereTemp(false);
        } else {
            $user = User::whereId(auth()->id())->whereAtivo(true)->whereTemp(false);
        }

        $resultado = $user->has('EscalasFuncionario')
            ->whereHas('Feedback', function ($q) use ($request) {
                if ($request->status == 'admitidos') {
                    $q->admitidos();
                } else {
                    $q->demitidos();
                }
            });

        if ($request->filled('funcionario_id')) {
            $resultado->whereId($request->funcionario_id);
        }

        if ($request->filled('escala_id')) {
            $resultado->whereHas('EscalasFuncionario', function ($q) use ($request) {
                $q->whereEscalaId($request->escala_id);
            });
        }

        if ($request->filled('funcionarioNome')) {
            $resultado = $resultado->where('nome', 'like', '%' . $request->funcionarioNome . '%');
        }

        $resultado->orderBy('nome'); // senao busca tudo


        $resultado->with([
            'EscalasFuncionario',
        ]);

        $resultado = $resultado->paginate($porPagina);

        return response()->json([
            'atual' => $resultado->currentPage(),
            'ultima' => $resultado->lastPage(),
            'total' => $resultado->total(),
            'dados' => [
                'itens' => $resultado->items(),
                'todas_escalas' => EmpresaEscala::select(['id', 'empresa_id', 'descricao'])->get(),
                'controle_ponto_adm' => (auth()->user()->can('controle_ponto_folha-ponto_adm'))
            ],
        ]);
    }

    public function relatoriosintetico(Request $request)
    {
        $empresaId = auth()->user()->empresa_id;
        $listaCcs = (new CentroCusto())->listaCentroCustoPorCnpj($empresaId);
        $listaCnpjs = $listaCcs instanceof \Illuminate\Support\Collection
            ? $listaCcs->get('cnpjs', collect())
            : [];

        return view('g.controle-ponto.relatorio-sintetico.index', compact('listaCnpjs'));
    }

    public function relatoriosinteticoexportacao(RelatorioSinteticoExportacaoRequest $request)
    {
        $empresa_id = auth()->user()->empresa_id;
        $usuario_id = auth()->id();
        $status = $request->input('status', 'admitidos');
        $admitido = $status === 'admitidos';
        $statusAdmissao = $admitido ? Admissao::STATUS_ADMISSAO_ADMITIDO : Admissao::STATUS_DEMITIDO;

        $dia_inicial_frequencia = str_pad(
            (string) max(1, (int) (EmpresaConfig::whereEmpresaId($empresa_id)->value('dia_nova_frequencia') ?: 1)),
            2,
            '0',
            STR_PAD_LEFT
        );

        $campoCnpj = trim((string) $request->input('campo_cnpj', ''));
        $centroCustoFilialId = $request->filled('centro_custo_filial_id') ? (int) $request->input('centro_custo_filial_id') : null;
        $chaveLotacao = $campoCnpj !== '' ? $campoCnpj : ($centroCustoFilialId ?? 'matriz');

        $correlation_id = "{$empresa_id}_{$usuario_id}_{$dia_inicial_frequencia}_" . date('m_Y') . "_{$status}_{$chaveLotacao}";

        $mes = str_pad((string) (int) $request->input('mes'), 2, '0', STR_PAD_LEFT);
        $ano = (int) $request->input('ano');
        $dataInicialMes = new DataHora("{$dia_inicial_frequencia}/{$mes}/{$ano} 00:00:00");
        $dataFimMes = clone $dataInicialMes;
        $dataFimMes->addDia(30);

        $request->intervalo = "{$dataInicialMes->dataCompleta()} até {$dataFimMes->dataCompleta()}";
        $intervalo = explode(" até ", $request->intervalo);
        $inicio = new DataHora($intervalo[0] . " 00:00:00");
        $fim = new DataHora($intervalo[1] . " 23:59:59");

        $filialIdsFiltro = null;
        $filtrarApenasMatriz = false;
        $dadosDaEmpresa = Sistema::getEmpresa($empresa_id);

        if ($campoCnpj !== '') {
            $centroCustoModel = new CentroCusto();
            $listaCcs = $centroCustoModel->listaCentroCustoPorCnpj($empresa_id);
            $cnpjsMapa = $listaCcs instanceof \Illuminate\Support\Collection ? collect($listaCcs->get('cnpjs', [])) : collect();
            $cnpjKey = preg_replace('/[^0-9]/', '', $campoCnpj) ?? '';
            $lotacaoInfo = $cnpjsMapa->get($campoCnpj) ?? ($cnpjKey !== '' ? $cnpjsMapa->get($cnpjKey) : null);

            if (!$lotacaoInfo) {
                abort(403, 'A lotação informada não pertence à empresa autenticada.');
            }

            if (!empty($lotacaoInfo['matriz'])) {
                $filtrarApenasMatriz = true;
            } else {
                $centrosDoCnpj = $centroCustoModel->centrosDoCnpj($listaCcs, $campoCnpj);
                $filialIdsFiltro = $centrosDoCnpj
                    ? $centrosDoCnpj->pluck('filial_id')->filter()->map(fn ($id) => (int) $id)->values()->all()
                    : [];

                if (!empty($filialIdsFiltro)) {
                    $dadosDaEmpresa = Sistema::getFilial($empresa_id, $filialIdsFiltro[0]);
                } elseif ($lotacaoInfo) {
                    $dadosDaEmpresa = array_merge($dadosDaEmpresa, [
                        'razao_social' => $lotacaoInfo['razao_social'] ?? ($dadosDaEmpresa['razao_social'] ?? ''),
                        'nome_fantasia' => $lotacaoInfo['nome_fantasia'] ?? ($dadosDaEmpresa['nome_fantasia'] ?? ''),
                        'cnpj' => $lotacaoInfo['cnpj'] ?? ($dadosDaEmpresa['cnpj'] ?? ''),
                    ]);
                }
            }
        } elseif (!is_null($centroCustoFilialId)) {
            $filialPertenceEmpresa = DB::table('centro_custo_filials')
                ->where('id', $centroCustoFilialId)
                ->where('empresa_id', $empresa_id)
                ->whereNull('deleted_at')
                ->exists();

            if (!$filialPertenceEmpresa) {
                abort(403, 'A lotação informada não pertence à empresa autenticada.');
            }

            $filialIdsFiltro = [$centroCustoFilialId];
            $dadosDaEmpresa = Sistema::getFilial($empresa_id, $centroCustoFilialId);
        } else {
            $filtrarApenasMatriz = true;
        }

        $inicioSql = $inicio->dataHoraInsert();
        $fimSql = $fim->dataHoraInsert();

        $funcionarios = PontoEletronico::selectRaw('funcionario_id, COUNT(funcionario_id) as funcionario_count')
            ->whereBetween('created_at', [$inicioSql, $fimSql])
            ->where('empresa_id', $empresa_id)
            ->whereHas('Funcionario.Feedback', function ($q) use ($empresa_id, $admitido, $statusAdmissao, $filtrarApenasMatriz, $filialIdsFiltro) {
                $q->where('empresa_id', $empresa_id)
                    ->when($admitido, function ($query) {
                        $query->admitidos();
                    }, function ($query) {
                        $query->demitidos();
                    })
                    ->whereHas('Admissao', function ($q) use ($statusAdmissao, $filtrarApenasMatriz, $filialIdsFiltro) {
                        $q->where('status', $statusAdmissao)
                            ->when($filtrarApenasMatriz, function ($query) {
                                $query->whereNull('centro_custo_filial_id');
                            })
                            ->when(is_array($filialIdsFiltro), function ($query) use ($filialIdsFiltro) {
                                if (empty($filialIdsFiltro)) {
                                    $query->whereRaw('1 = 0');
                                } else {
                                    $query->whereIn('centro_custo_filial_id', $filialIdsFiltro);
                                }
                            });
                    });
            })
            ->groupBy('funcionario_id')
            ->havingRaw('funcionario_count > 1')
            ->orderBy('funcionario_id')
            ->pluck('funcionario_id');

        $ll = [];

        if ($funcionarios->isNotEmpty()) {
            $semPeriodoAbertoSql = 'NOT EXISTS (SELECT 1 FROM periodo_ponto_eletronicos ppe WHERE ppe.ponto_id = ponto_eletronicos.id AND ppe.saida IS NULL AND ppe.deleted_at IS NULL)';
            $ocorrenciaFalta = (int) OcorrenciaJornada::FALTA;
            $ocorrenciaDiaTrabalhado = (int) OcorrenciaJornada::DIA_TRABALHADO;

            $totaisPorFuncionario = DB::table('ponto_eletronicos')
                ->selectRaw("
                    funcionario_id,
                    SUM(CASE WHEN ocorrencia_id = {$ocorrenciaFalta} THEN 1 ELSE 0 END) as total_faltas,
                    SUM(CASE WHEN ocorrencia_id = {$ocorrenciaDiaTrabalhado} THEN 1 ELSE 0 END) as total_dias_trabalhados,
                    SUM(CASE WHEN {$semPeriodoAbertoSql} THEN COALESCE(duracao_normal, 0) ELSE 0 END) as total_horas_normais,
                    SUM(CASE WHEN {$semPeriodoAbertoSql} THEN COALESCE(duracao_noturna, 0) ELSE 0 END) as total_horas_noturnas,
                    SUM(CASE WHEN {$semPeriodoAbertoSql} AND duracao_extra > 0 THEN duracao_extra ELSE 0 END) as total_horas_extra,
                    SUM(CASE WHEN {$semPeriodoAbertoSql} AND duracao_extra < 0 THEN ABS(duracao_extra) ELSE 0 END) as total_horas_negativas
                ")
                ->where('empresa_id', $empresa_id)
                ->whereBetween('created_at', [$inicioSql, $fimSql])
                ->whereIn('funcionario_id', $funcionarios->all())
                ->groupBy('funcionario_id')
                ->get()
                ->keyBy('funcionario_id');

            foreach ($funcionarios as $funcionario_id) {
                $totais = $totaisPorFuncionario->get($funcionario_id);
                $totalHorasNormais = (float) ($totais->total_horas_normais ?? 0);
                $totalHorasNoturnas = (float) ($totais->total_horas_noturnas ?? 0);
                $totalHorasExtra = (float) ($totais->total_horas_extra ?? 0);
                $totalHorasNegativas = (float) ($totais->total_horas_negativas ?? 0);

                $dadosDoFuncionario = Sistema::getColaboradorDados($funcionario_id, $empresa_id, $admitido);

                $ll[] = [
                    'funcionario_id' => (int)$funcionario_id,
                    'empresa_id' => (int)$empresa_id,
                    'funcionario' => $dadosDoFuncionario,
                    'total_faltas' => (int) ($totais->total_faltas ?? 0),
                    'total_dias_trabalhados' => (int) ($totais->total_dias_trabalhados ?? 0),
                    'total_horas_normais' => PontoEletronico::formataTempo($totalHorasNormais),
                    'total_horas_noturnas' => PontoEletronico::formataTempo($totalHorasNoturnas),
                    'total_horas_extra' => PontoEletronico::formataTempo($totalHorasExtra),
                    'total_horas_negativas' => PontoEletronico::formataTempo($totalHorasNegativas),
                    'saldo_horas' => PontoEletronico::formataTempo(($totalHorasExtra + $totalHorasNoturnas) - $totalHorasNegativas),
                ];
            }
        }

        $linhas = collect($ll)->sortBy('funcionario.nome')->values()->all();
        unset($ll);

        $solicitante = User::select('nome')->find(auth()->id())?->nome ?? '';
        $dados = [
            'periodo' => $inicio->dataCompleta() . " até " . $fim->dataCompleta(),
            'dados_empresa' => $dadosDaEmpresa,
            'total_funcionarios' => count($linhas),
            'correlation_id' => $correlation_id,
            'solicitante' => $solicitante,
        ];

        $usuario = [
            'nome' => $solicitante,
            'razao_social' => $dadosDaEmpresa['razao_social'] ?? '',
            'cnpj' => $dadosDaEmpresa['cnpj'] ?? '',
            'endereco' => $dadosDaEmpresa['endereco_completo'] ?? '',
        ];

        $arquivo = app(\App\Support\Pdf\GeradorPdfEmPartes::class)->gerar(
            'pdf.controle-ponto.folha-ponto.relatoriosintetico',
            array_chunk($linhas, 80),
            $dados,
            $usuario,
            ['chave_linhas' => 'dados_ponto', 'com_rodape' => true]
        );
        unset($linhas);

        return response()
            ->file($arquivo, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="relatorio_sintetico.pdf"',
            ])
            ->deleteFileAfterSend(true);

//        return view('pdf.controle-ponto.folha-ponto.relatoriosintetico', compact('dados'));
    }
}
