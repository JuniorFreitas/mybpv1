<?php

namespace App\Http\Controllers;

use App\Http\Requests\PosAdmissao\StorePosAdmissaoRequest;
use App\Jobs\JobExportaExcel;
use App\Models\Admissao;
use App\Models\Sistema;
use App\Models\Arquivo;
use App\Models\AuditoriaInterna;
use App\Models\CentroCusto;
use App\Models\ClassificacaoRescisao;
use App\Models\DadosAdmissao;
use App\Models\Demissao;
use App\Models\EntrevistaDesligamento;
use App\Models\FeedbackCurriculo;
use App\Models\Formulario;
use App\Models\MotivoRescisao;
use App\Models\TipoAviso;
use App\Models\User;
use App\Services\Demissao\ComunicadoDispensaSemJustaCausaPdfService;
use App\Support\BuscaLike;
use App\Support\PaginacaoListagem;
use App\Support\RuntimePublicId;
use Aws\S3\S3Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use MasterTag\DataHora;
use PDF;

class PosAdmissaoController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View|\Illuminate\Http\Response
     */
    public function index()
    {
        return view('g.posadmissao.index');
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
    public function store(StorePosAdmissaoRequest $request)
    {
        $dados = $request->validated();
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function demitir(\App\Http\Requests\PosAdmissao\DemitirPosAdmissaoRequest $request)
    {
        $dados = $request->input();
        $dadosDemissao = $dados['demissao'];

        try {
            DB::beginTransaction();
            $feedback = FeedbackCurriculo::query()
                ->whereKey($dados['feedback_id'])
                ->where('empresa_id', (int) auth()->user()->empresa_id)
                ->firstOrFail();
            $feedback->Admissao()->update([
                'status' => Admissao::STATUS_DEMITIDO
            ]);
            $feedback->Demissao()->create($dadosDemissao);
            User::where('empresa_id', (int) auth()->user()->empresa_id)
                ->whereKey($feedback->curriculo_id)
                ->update(['ativo' => false]);
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'msg' => 'Erro ao demitir',
                'erros' => $e->getTraceAsString()
            ], 400);
        }
    }

    public function demissaoPdf(string $publicId)
    {
        try {
            $id = RuntimePublicId::decode($publicId);
        } catch (\InvalidArgumentException $e) {
            abort(404);
        }

        $dados = Demissao::query()
            ->select([
                'id',
                'feedback_id',
                'data_desmobilizacao',
                'motivo_rescisao_id',
                'tipo_aviso_id',
                'user_id',
            ])
            ->with([
                'motivoRescisao:id,descricao,nome_pdf',
                'tipoAviso:id,descricao',
                'User:id,empresa_id',
                'User.DadosEmpresa:id,razao_social,cnpj,municipio,uf,logradouro,bairro,cep,numero,complemento',
                'Feedback:id,curriculo_id,empresa_id,vagas_abertas_id',
                'Feedback.Curriculo:id,nome',
                'Feedback.Empresa:id,razao_social,cnpj,municipio,uf,logradouro,bairro,cep,numero,complemento',
                'Feedback.Admissao:id,feedback_id,data_admissao,centro_custo_filial_id',
                'Feedback.AvaliacaoNoventaVencimento:id,feedback_id,prazo_dia_inicial,prazo_dia_final',
                'Feedback.VagaAberta:id,vaga_id',
                'Feedback.VagaAberta.Vaga:id,nome',
            ])
            ->whereKey($id)
            ->whereHas('Feedback', fn ($q) => $q->where('feedback_curriculos.empresa_id', (int) auth()->user()->empresa_id))
            ->firstOrFail();

        $datasVencimento = $dados->Feedback->AvaliacaoNoventaVencimento ?? null;
        if ($datasVencimento !== null) {
            $data = new DataHora();
            $dataInicial = $data->diferencaDias($dados->data_desmobilizacao, $datasVencimento->prazo_dia_inicial);
            $dataFinal = $data->diferencaDias($dados->data_desmobilizacao, $datasVencimento->prazo_dia_final);

            if ($dataInicial > 0) {
                $dados['termino_previsto'] = $datasVencimento->prazo_dia_inicial;
            } elseif ($dataFinal > 0 && $dataInicial < 0) {
                $dados['termino_previsto'] = $datasVencimento->prazo_dia_final;
            } else {
                $dados['termino_previsto'] = '';
            }
        }

        $nomePdf = (string) ($dados->motivoRescisao->nome_pdf ?? '');
        $viewKey = Str::ascii($nomePdf);
        $service = app(ComunicadoDispensaSemJustaCausaPdfService::class);
        $solicitante = (string) (auth()->user()?->nome ?? '');

        if ($viewKey === 'demissao_sem_justa_causa') {
            $pdf = $service->makePdf($service->fromDemissao($dados, $solicitante));
        } else {
            $view = 'pdf.admissao.posadmissao.' . $viewKey;
            if ($viewKey === '' || !view()->exists($view)) {
                abort(404, 'Modelo de PDF não encontrado para este motivo de rescisão.');
            }

            $dados_empresa = $service->dadosEmpresaFromDemissao($dados);
            /** @var \Barryvdh\DomPDF\PDF $pdf */
            $pdf = app('dompdf.wrapper');
            $pdf->loadView($view, compact('dados', 'dados_empresa'));
            $service->aplicarPadraoDocumento($pdf, $solicitante);
        }

        return $pdf->stream(($viewKey !== '' ? $viewKey : 'demissao') . (new DataHora())->nomeUnico() . '.pdf');
    }

    /**
     * Display the specified resource.
     *
     * @param \App\Models\Admissao $admissao
     * @return \Illuminate\Http\Response
     */
    public function show(Admissao $admissao)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param \App\Models\Admissao $admissao
     * @return Admissao|\Illuminate\Http\Response
     */
    public function edit($id)
    {
        $admissao = Admissao::whereFeedbackId($id)
            ->whereHas('Feedback', fn ($q) => $q->where('feedback_curriculos.empresa_id', (int) auth()->user()->empresa_id))
            ->firstOrFail();

        $admissao->load('Feedback.Curriculo', 'Demissao', 'Feedback.Empresa', 'Feedback.VagaSelecionada', 'Feedback.MotivoRescisao', 'Feedback.TipoAviso', 'Feedback.ClassificacaoRescisao', 'Feedback.EntrevistaDesligamento');
        $admissao->motivo = !is_null($admissao->Feedback->MotivoRescisao) ? $admissao->Feedback->MotivoRescisao->motivo_id : "";
        $admissao->outromotivo = null;
        if (!is_null($admissao->Feedback->MotivoRescisao) && $admissao->Feedback->MotivoRescisao->motivo_id == 7) {
            $admissao->outromotivo = $admissao->Feedback->MotivoRescisao->outro;
        };
        $admissao->aviso = !is_null($admissao->Feedback->TipoAviso) ? $admissao->Feedback->TipoAviso->tipo_aviso_id : "";

        $admissao->classificacao = "";
        $admissao->quem_classificou = "";
        $admissao->observacoes = "";
        $admissao->preenchido_por = "";


//        $admissao->deu_baixa_epi = !is_null($admissao->deu_baixa_epi) ? $admissao->deu_baixa_epi : "";
        $admissao->cipa = !is_null($admissao->cipa) ? $admissao->cipa : false;

        if (!is_null($admissao->Feedback->ClassificacaoRescisao)) {
            $admissao->classificacao = $admissao->Feedback->ClassificacaoRescisao->classificacao_id;
            $admissao->quem_classificou = $admissao->Feedback->ClassificacaoRescisao->quem_classificou;
            $admissao->observacoes = $admissao->Feedback->ClassificacaoRescisao->observacoes;
            $admissao->preenchido_por = $admissao->Feedback->ClassificacaoRescisao->preenchido_por;
        }

        return $admissao;
    }

    /**
     * Update the specified resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @param \App\Models\Admissao $admissao
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, Admissao $admissao)
    {
        abort_unless(
            $admissao->Feedback
                && (int) $admissao->Feedback->empresa_id === (int) auth()->user()->empresa_id,
            404
        );
        $dados = $request->input();
        $usuario_avaliando = auth()->id();
        $data_avaliacao = (new DataHora())->dataHoraInsert();

        try {
            DB::beginTransaction();
            $admissao->update([
                'cipa' => $dados['cipa'],
                'data_desmobilizacao' => $dados['data_desmobilizacao'],
                'avaliacao' => $dados['avaliacao'],
                'obs_avaliacao' => $dados['obs_avaliacao'],
                'user_avaliacao' => $usuario_avaliando,
                'responsavel_feedback' => $dados['responsavel_feedback'],
                'data_avaliacao' => $data_avaliacao,
                'data_mob' => (new DataHora())->dataHoraInsert(),
                'usuario_desmob' => auth()->id()
            ]);

            $motivo = [
                'motivo_id' => $dados['motivo'],
                'outro' => $dados['outromotivo']
            ];
            if (is_null($admissao->MotivoRescisao)) {
                $admissao->Feedback->MotivoRescisao()->create($motivo);
            } else {
                $admissao->Feedback->MotivoRescisao->update($motivo);
            }

            $aviso = [
                'tipo_aviso_id' => $dados['aviso']
            ];
            if (is_null($admissao->Feedback->TipoAviso)) {
                $admissao->Feedback->TipoAviso()->create($aviso);
            } else {
                $admissao->Feedback->TipoAviso->update($aviso);
            }

            $classificacao = [
                'classificacao_id' => $dados['classificacao'],
                'quem_classificou' => $dados['quem_classificou'],
                'observacoes' => $dados['observacoes'],
                'preenchido_por' => $dados['preenchido_por'],
            ];

            if (is_null($admissao->Feedback->ClassificacaoRescisao)) {
                $admissao->Feedback->ClassificacaoRescisao()->create($classificacao);
            } else {
                $admissao->Feedback->ClassificacaoRescisao->update($classificacao);
            }

            DB::commit();
            return response()->json([], 201);
        } catch (\Exception $e) {
            DB::rollback();
            $msg = "error POS ADMISSÃO - AVALIAR : {$e->getMessage()} , {$e->getCode()}, {$e->getLine()} | Usuario: " . auth()->user()->nome;
            \Log::debug($msg);
//            return response()->json(['msg' => $msg], 400);
            return response()->json(['msg' => 'Houve um erro por favor tente novamente!'], 400);
        }

    }

    public function desmobilizar(Request $request)
    {
        $dados = $request->input();
        $deubaixa = $dados['deu_baixa_epi'] == 'true' ? true : false;
        // Admissão precisa ser da empresa do usuário (evita alterar admissão de outra empresa).
        $admissao = Admissao::whereKey($request->id)
            ->whereHas('Feedback', fn ($q) => $q->where('feedback_curriculos.empresa_id', auth()->user()->empresa_id))
            ->firstOrFail();

        try {
            DB::beginTransaction();
            $admissao->update([
                'alternativas' => $dados['alternativas'],
                'deu_baixa_epi' => $deubaixa,
                'pendencia' => $dados['pendencia'],
                'pendencias_quais' => $dados['pendencia'] ? isset($dados['pendencias_quais']) ? $dados['pendencias_quais'] : null : null,
                'outros' => isset($dados['outros']) ? $dados['outros'] : null,
                'preenchido_por_rh' => $dados['preenchido_por_rh'],
                'preenchido_por_adm' => $dados['preenchido_por_adm'],
                'preenchido_por_ssma' => $dados['preenchido_por_ssma'],
                'data_desmobilizacao' => (new DataHora($dados['data_desmobilizacao']))->dataInsert(),
                'usuario_desmob' => auth()->id(),
            ]);

            DB::commit();
            return response()->json([], 201);
        } catch (\Exception $e) {
            DB::rollback();
            $msg = "error POS ADMISSÃO - DESMOBILIZAR: {$e->getMessage()} , {$e->getCode()}, {$e->getLine()} | Usuario: " . auth()->user()->nome;
            \Log::debug($msg);
            return response()->json(['msg' => 'Houve um erro por favor tente novamente!'], 400);
        }
        /*
        $dados['user_id'] = auth()->id();
        $dados['data_avaliacao'] = (new DataHora())->dataInsert();

        try {
            DB::beginTransaction();
            $admissao->update($dados);
            $motivo = [
                'motivo_id' => $dados['motivo'],
                'outro' => $dados['outromotivo']
            ];
            if (is_null($admissao->MotivoRescisao)) {
                $admissao->MotivoRescisao()->create($motivo);
            } else {
                $admissao->MotivoRescisao->update($motivo);
            }

            $aviso = [
                'tipo_aviso_id' => $dados['aviso']
            ];
            if (is_null($admissao->Feedback->TipoAviso)) {
                $admissao->Feedback->TipoAviso()->create($aviso);
            } else {
                $admissao->Feedback->TipoAviso->update($aviso);
            }

            $classificacao = [
                'classificacao_id' => $dados['classificacao'],
                'quem_classificou' => $dados['quem_classificou'],
                'observacoes' => $dados['observacoes'],
                'preenchido_por' => $dados['preenchido_por'],
            ];
            if (is_null($admissao->Feedback->ClassificacaoRescisao)) {
                $admissao->Feedback->ClassificacaoRescisao()->create($classificacao);
            } else {
                $admissao->Feedback->ClassificacaoRescisao->update($classificacao);
            }

            DB::commit();
            return response()->json([], 201);
        } catch (\Exception $e) {
            DB::rollback();
            $msg = "error POS ADMISSÃO: {$e->getMessage()} , {$e->getCode()}, {$e->getLine()} | Usuario: " . auth()->user()->nome;
            \Log::debug($msg);
            return response()->json(['msg' => $msg], 400);
            return response()->json(['msg' => 'Houve um erro por favor tente novamente!'], 400);
        }*/

    }

    /**
     * Remove the specified resource from storage.
     *
     * @param \App\Models\Admissao $admissao
     * @return \Illuminate\Http\Response
     */
    public function destroy(Admissao $admissao)
    {
        //
    }

    public function filtro(Request $request)
    {
        $resultado = FeedbackCurriculo::where('empresa_id', (int) auth()->user()->empresa_id)
            ->whereHas('Admissao', function ($q) use ($request) {
            $q->whereIn('status', ['ADMITIDO', 'DEMITIDO']);
            if ($request->filled('campoArea')) {
                $q->whereAreaEtiquetaId($request->campoArea);
            }
            if ($request->filled('campoCargo')) {
                $q->where('cargo', 'like', BuscaLike::contem($request->campoCargo));
            }
        })->with(
            'Admissao:id,feedback_id,area_etiqueta_id,cargo,data_admissao',
            'Admissao.AreaEtiqueta', 'Curriculo:id,nome,cpf,nascimento,rg,orgao_expeditor',
            'Demissao.motivoRescisao',
            'Empresa',
            'VagaSelecionada',
            'EntrevistaDesligamento'
        );

        if ($request->filled('campoBusca')) {
            $resultado->whereHas('Curriculo', function ($query) use ($request) {
                $query->where('nome', 'like', BuscaLike::contem($request->campoBusca));
            });
        }

        if ($request->filled('campoVaga')) {
            $resultado->whereHas('VagaSelecionada', function ($query) use ($request) {
                $query->whereId($request->campoVaga);
            });
        }

        if ($request->filled('campoUf')) {
            $resultado->whereHas('Curriculo', function ($q) use ($request) {
                $q->whereUfVaga($request->campoUf);
            });
        }

        if ($request->filled('campoCPF')) {
            $resultado->whereHas('Curriculo', function ($q) use ($request) {
                $q->whereCpf($request->campoCPF);
            });
        }

        if ($request->filled('campoFeedback')) {
            if ($request->campoFeedback == "nao") {
                $resultado->whereDoesntHave('EntrevistaDesligamento');
            } else {
                $resultado->whereHas('EntrevistaDesligamento');
            }
        }

        if ($request->filled('status')) {
            if ($request->status == 'admitidos') {
                $resultado->whereHas('Admissao', function ($q) {
                    $q->where('status', Admissao::STATUS_ADMISSAO_ADMITIDO);
                })->whereDoesntHave('Demissao');
            }

            if ($request->status == 'demitidos') {
                $resultado->whereHas('Admissao', function ($q) {
                    $q->where('status', Admissao::STATUS_DEMITIDO);
                })->Has('Demissao')->with('Demissao');
            }
        }

        return $resultado->filtrarPorCnpjECentroCusto($request)->orderByDesc('updated_at');
    }

    public function atualizar(Request $request)
    {
        $resultado = $this->filtro($request);

        $motivosRescisoes = MotivoRescisao::whereAtivo(true)->get();
        $tipoRescisoes = TipoAviso::whereAtivo(true)->get();
        $classificacoesRescisoes = ClassificacaoRescisao::whereAtivo(true)->orderBy('classe')->get();
        $formulario = Formulario::whereEmpresaId(auth()->user()->empresa_id)->whereTitulo('Formulario CheckList Pos Admissão')->first();
        $formulario->load('Setores.Alternativas');

        $ids_form = array();
        foreach ($formulario->Setores as $f) {
            foreach ($f->alternativas as $a) {
                $ids_form[$a->id] = false;
            }
        }

        $formulario_vazio = collect($ids_form);

        $resultado = $resultado->paginate(PaginacaoListagem::porPagina($request->pages));

        $cc = (new CentroCusto())->listaCentroCustoPorCnpj(auth()->user()->empresa_id);
        $items = collect($resultado->items())->transform(function ($item) use ($cc) {
            if ($item->admissao) {
                $cc_colaborador = collect($cc['centros_custos'])->collapse()->where('id', $item->admissao->centro_custo_id)->first();
                $item->admissao->emp_cnpj = null;
                $item->admissao->emp_nome_fantasia = null;
                $item->admissao->emp_centro_custo = null;
                $item->admissao->emp_tipo = null;

                if ($cc_colaborador) {
                    $item->admissao->emp_cnpj = $cc_colaborador['cnpj_format'];
                    $item->admissao->emp_nome_fantasia = $cc_colaborador['nome_fantasia'];
                    $item->admissao->emp_centro_custo = $cc_colaborador['label'];
                    $item->admissao->emp_tipo = $cc_colaborador['matriz'] ? 'Matriz' : 'Filial';
                }
            }
            return $item;
        });

        return response()->json([
            'atual' => $resultado->currentPage(),
            'ultima' => $resultado->lastPage(),
            'total' => $resultado->total(),
            'dados' => [
                'items' => $items,
                'cc' => $cc,
                'motivos_rescisoes' => $motivosRescisoes,
                'tipos_rescisoes' => $tipoRescisoes,
                'classificacoes_rescisoes' => $classificacoesRescisoes,
                'formulario' => $formulario,
                'form_limpo' => $formulario_vazio,
                // ToDO ajustar na branch que vai ser feito a modificação de formulario por tabela
                'posadmissao_form_adm' => auth()->user()->can('posadmissao_form_adm'),
                'posadmissao_form_rh' => auth()->user()->can('posadmissao_form_rh'),
                'posadmissao_form_ssma' => auth()->user()->can('posadmissao_form_ssma'),
            ]
        ]);
    }

    public function export(Request $request)
    {
        $filtros = $request->input();

        $query = FeedbackCurriculo::where('empresa_id', (int) auth()->user()->empresa_id)->has('Demissao')
            ->select([
                'id', 'curriculo_id', 'empresa_id', 'vagas_abertas_id', 'vaga_id'
            ])->filtrarPorCnpjECentroCusto($request)
            ->with('Admissao:id,feedback_id,area_etiqueta_id,cargo,data_admissao,salario,centro_custo_id',
                'Admissao.AreaEtiqueta',
                'Admissao.CentroCusto',
                'Curriculo:id,nome,cpf,nascimento,rg,orgao_expeditor',
                'Demissao.motivoRescisao',
                'VagaSelecionada',
                'EntrevistaDesligamento')
            ->whereHas('Admissao', function ($q) {
                $q->where('status', Admissao::STATUS_DEMITIDO);
            }
            )->Has('Demissao')
            ->with('Demissao');


        if (count($filtros['selecionados']) > 0) {
            $resultado = $query->whereIn('id', $filtros['selecionados'])->get();
        } else {

            if ($request->filled('campoFeedback')) {
                if ($request->campoFeedback == "nao") {
                    $query->whereDoesntHave('EntrevistaDesligamento');
                } else {
                    $query->whereHas('EntrevistaDesligamento');
                }
            }

            $resultado = $query->get();
        }


        $cc = (new CentroCusto())->listaCentroCustoPorCnpj(auth()->user()->empresa_id);
        $resultado = collect($resultado)->transform(function ($item) use ($cc) {
            $cc_colaborador = collect($cc['centros_custos'])->collapse()->where('id', $item->admissao->centro_custo_id)->first();
            $item->admissao->emp_cnpj = "";
            $item->admissao->emp_nome_fantasia = "";
            $item->admissao->emp_centro_custo = "";
            $item->admissao->emp_tipo = "";

            if ($cc_colaborador) {
                $item->admissao->emp_cnpj = $cc_colaborador['cnpj_format'];
                $item->admissao->emp_nome_fantasia = $cc_colaborador['nome_fantasia'];
                $item->admissao->emp_centro_custo = $cc_colaborador['label'];
                $item->admissao->emp_tipo = $cc_colaborador['matriz'] ? 'Matriz' : 'Filial';
            }

            return $item;
        });

        $entrevista = [
            "entrevista_superior_imediato",
            "entrevista_motivo",
            "entrevista_trabalharia_novamente",
            "entrevista_contr_melhoria",
            "entrevista_relacao_interpessoal",
            "entrevista_recursos_fisicos",
            "entrevista_valores_normas",
            "entrevista_planejamento",
            "entrevista_sob_superior_imediato",
            "entrevista_direcao_empresa",
            "entrevista_oportunidades",
            "entrevista_salario_beneficio",
            "entrevista_atividade",
            "entrevista_comentarios",
            "entrevista_parecer_entrevistador",
            "entrevista_pode_voltar",
            "entrevista_porque_pode_voltar",
            "entrevista_quem_entrevistou",
            "entrevista_user_entrevista",
            "entrevista_data_entrevista",
            "entrevista_preenchido_por",
        ];

        $head = [
//            'ID',
            'CNPJ',
            'Nome',
            'CPF',
//            'Área',
            'Cargo',
            'Salario',
            'Data Admissão',
            'Data Demissão',
//            'Data Entrevista',
            'Centro de Custo',
        ];

        $head = array_merge($head, $entrevista);

        $rows = [];
        $array_chunks = array_chunk($resultado->toArray(), 100);

        foreach ($array_chunks as $ch) {
            foreach ($ch as $row) {
                $data_admissao = $row['admissao'] ? (new DataHora($row['admissao']['data_admissao']))->dataCompleta() : 'NÃO INFORMADA';
                $data_desmobilizacao = $row['demissao'] ? (new DataHora($row['demissao']['data_desmobilizacao']))->dataCompleta() : 'NÃO INFORMADA';
                $entrevista = [
                    "superior_imediato" => "",
                    "motivo" => "",
                    "trabalharia_novamente" => "",
                    "contr_melhoria" => "",
                    "relacao_interpessoal" => "",
                    "recursos_fisicos" => "",
                    "valores_normas" => "",
                    "planejamento" => "",
                    "sob_superior_imediato" => "",
                    "direcao_empresa" => "",
                    "oportunidades" => "",
                    "salario_beneficio" => "",
                    "atividade" => "",
                    "comentarios" => "",
                    "parecer_entrevistador" => "",
                    "pode_voltar" => "",
                    "porque_pode_voltar" => "",
                    "quem_entrevistou" => "",
                    "user_entrevista" => "",
                    "data_entrevista" => "",
                    "preenchido_por" => "",
                ];

                if (isset($row["entrevista_desligamento"]) && auth()->user()->can('privilegio_gestao_rh')) {
                    $entrevista = [
                        "superior_imediato" => $row['entrevista_desligamento']["superior_imediato"] ?? "",
                        "motivo" => $row['entrevista_desligamento']["motivo"] ?? "",
                        "trabalharia_novamente" => $row['entrevista_desligamento']["trabalharia_novamente"] ?? "",
                        "contr_melhoria" => $row['entrevista_desligamento']["contr_melhoria"] ?? "",
                        "relacao_interpessoal" => $row['entrevista_desligamento']["relacao_interpessoal"] ?? "",
                        "recursos_fisicos" => $row['entrevista_desligamento']["recursos_fisicos"] ?? "",
                        "valores_normas" => $row['entrevista_desligamento']["valores_normas"] ?? "",
                        "planejamento" => $row['entrevista_desligamento']["planejamento"] ?? "",
                        "sob_superior_imediato" => $row['entrevista_desligamento']["sob_superior_imediato"] ?? "",
                        "direcao_empresa" => $row['entrevista_desligamento']["direcao_empresa"] ?? "",
                        "oportunidades" => $row['entrevista_desligamento']["oportunidades"] ?? "",
                        "salario_beneficio" => $row['entrevista_desligamento']["salario_beneficio"] ?? "",
                        "atividade" => $row['entrevista_desligamento']["atividade"] ?? "",
                        "comentarios" => $row['entrevista_desligamento']["comentarios"] ?? "",
                        "parecer_entrevistador" => $row['entrevista_desligamento']["parecer_entrevistador"] ?? "",
                        "pode_voltar" => $row['entrevista_desligamento']["pode_voltar"] ? "Sim" : "Não",
                        "porque_pode_voltar" => $row['entrevista_desligamento']["porque_pode_voltar"] ?? "",
                        "quem_entrevistou" => $row['entrevista_desligamento']["quem_entrevistou"] ?? "",
                        "user_entrevista" => User::select('nome')->find($row['entrevista_desligamento']["user_entrevista"])->nome,
                        "data_entrevista" => $row['entrevista_desligamento']["data_entrevista"] ?? "",
                        "preenchido_por" => $row['entrevista_desligamento']["preenchido_por"] ?? "",
                    ];
                }

                $rows[] = [
                    $row['admissao']['emp_nome_fantasia'],
                    $row['curriculo']['nome'],
                    Sistema::maskCpf($row['curriculo']['cpf'] ?? ''),
                    $row['admissao']['cargo'],
                    $row['admissao']['salario'],
                    $data_admissao,
                    $data_desmobilizacao,
                    $row['admissao']['emp_centro_custo'] ?? 'Não informado',
                    $entrevista['superior_imediato'],
                    $entrevista['motivo'],
                    $entrevista['trabalharia_novamente'],
                    $entrevista['contr_melhoria'],
                    $entrevista['relacao_interpessoal'],
                    $entrevista['recursos_fisicos'],
                    $entrevista['valores_normas'],
                    $entrevista['planejamento'],
                    $entrevista['sob_superior_imediato'],
                    $entrevista['direcao_empresa'],
                    $entrevista['oportunidades'],
                    $entrevista['salario_beneficio'],
                    $entrevista['atividade'],
                    $entrevista['comentarios'],
                    $entrevista['parecer_entrevistador'],
                    $entrevista['pode_voltar'],
                    $entrevista['porque_pode_voltar'],
                    $entrevista['quem_entrevistou'],
                    $entrevista['user_entrevista'],
                    $entrevista['data_entrevista'],
                    $entrevista['preenchido_por'],
                ];

            }
        }

        $nameArquivo = 'pos_admissao_' . \Str::slug('Pos Admissao') . rand(1000, 9999) . '_' . date('YmdHis') . '.xlsx';
        JobExportaExcel::dispatch(auth()->id(), 'Pós-admissão', $head, $rows, $nameArquivo);

        return response()->json([
            'msg' => 'Estamos gerando seu arquivo excel, assim que finalizado você será notificado.',
            'regra_unica' => true,
        ]);
    }

    public function entrevistar(Request $request)
    {
        $this->authorize('posadmissao_avaliar_insert');
        $dados = $request->input();

        $dados['entrevista_desligamento']['feedback_id'] = $dados['feedback_id'];
        $dados['entrevista_desligamento']['user_entrevista'] = auth()->id();
        $dados['entrevista_desligamento']['data_entrevista'] = (new DataHora())->dataHoraInsert();

        FeedbackCurriculo::query()
            ->whereKey($dados['feedback_id'])
            ->where('empresa_id', (int) auth()->user()->empresa_id)
            ->firstOrFail();

        try {
            DB::beginTransaction();
            EntrevistaDesligamento::create($dados['entrevista_desligamento']);
            DB::commit();
            return response()->json(['msg' => 'Entrevista realizada com sucesso!'], 201);
        } catch (\Exception $e) {
            DB::rollback();
            $msg = "error POS ADMISSÃO - ENTREVISTAR : {$e->getMessage()} , {$e->getCode()}, {$e->getLine()} | Usuario: " . auth()->user()->nome;
            \Log::debug($msg);
            return response()->json(['msg' => 'Houve um erro por favor tente novamente!'], 400);
        }
    }

    public function entrevistarUpdate(Request $request, EntrevistaDesligamento $entrevista)
    {
        $this->authorize('posadmissao_avaliar_update');
        FeedbackCurriculo::query()
            ->whereKey($entrevista->feedback_id)
            ->where('empresa_id', (int) auth()->user()->empresa_id)
            ->firstOrFail();
        $dados = $request->input();
        $dados['user_entrevista'] = auth()->id();
        $dados['data_entrevista'] = (new DataHora())->dataHoraInsert();

        try {
            DB::beginTransaction();
            $entrevista->update($dados);
            DB::commit();
            return response()->json([], 201);
        } catch (\Exception $e) {
            DB::rollback();
            $msg = "error POS ADMISSÃO - ENTREVISTAR UPDATE : {$e->getMessage()} , {$e->getCode()}, {$e->getLine()} | Usuario: " . auth()->user()->nome;
            \Log::debug($msg);
            return response()->json(['msg' => 'Houve um erro por favor tente novamente!'], 400);
        }
    }

    public function removerDemissao(Request $request)
    {
        $this->authorize('privilegio_gestao_rh');
        $dados = $request->input();
        try {
            DB::beginTransaction();
            $empresaId = (int) auth()->user()->empresa_id;
            $admissao = Admissao::whereFeedbackId($dados['feedback_id'])
                ->whereHas('Feedback', fn ($q) => $q->where('feedback_curriculos.empresa_id', $empresaId))
                ->whereHas('Demissao')
                ->firstOrFail();
            $admissao->update(['status' => Admissao::STATUS_ADMISSAO_ADMITIDO]);
            $demissao = Demissao::whereFeedbackId($admissao->feedback_id)->firstOrFail();
            $demissao->delete();
            // Só reativa colaborador da própria empresa.
            User::where('empresa_id', $empresaId)->whereKey($dados['colaborador_id'])->firstOrFail()->update([
                'ativo' => true
            ]);
            AuditoriaInterna::create($dados);
            DB::commit();
            return response()->json([], 201);
        } catch (\Exception $e) {
            DB::rollback();
            $msg = "error POS ADMISSÃO - REMOVER DEMISSÃO : {$e->getMessage()} , {$e->getCode()}, {$e->getLine()} | Usuario: " . auth()->user()->nome;
            \Log::debug($msg);
            return response()->json(['msg' => 'Houve um erro por favor tente novamente!'], 400);
        }

    }
}
