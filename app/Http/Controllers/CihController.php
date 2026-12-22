<?php

namespace App\Http\Controllers;

use App\Application\Cih\DTOs\AprovarCihInput;
use App\Application\Cih\DTOs\SalvarTipoCihInput;
use App\Application\Cih\UseCases\AlternarStatusTipoCihUseCase;
use App\Application\Cih\UseCases\AprovarCihUseCase;
use App\Application\Cih\UseCases\AtualizarTipoCihUseCase;
use App\Application\Cih\UseCases\CriarTipoCihUseCase;
use App\Domain\Cih\Exceptions\AprovacaoCihNaoAutorizadaException;
use App\Domain\Cih\Exceptions\CihNaoEncontradoException;
use App\Domain\Cih\Exceptions\DecisaoCihInvalidaException;
use App\Domain\Cih\Exceptions\LabelTipoCihInvalidoException;
use App\Domain\Cih\Exceptions\TipoCihDuplicadoException;
use App\Domain\Cih\Exceptions\TipoCihNaoEncontradoException;
use App\Domain\Shared\Exceptions\TenantNaoResolvidoException;
use App\Http\Controllers\Concerns\ValidaAcessoAnexoTenant;
use App\Http\Requests\Cih\AprovarCihRequest;
use App\Http\Requests\Cih\StoreCihRequest;
use App\Http\Requests\Cih\StoreTipoCihRequest;
use App\Http\Requests\Cih\UpdateTipoCihRequest;
use App\Infrastructure\Shared\Errors\MensagemErroSegura;
use App\Jobs\Admissao\Apontamento\Cih\JobCihStore;
use App\Jobs\JobExportaCihCsvFinal;
use App\Jobs\JobExportaPdf;
use App\Models\AreaEtiqueta;
use App\Models\Arquivo;
use App\Models\CentroCusto;
use App\Models\Cih;
use App\Models\CihTag;
use App\Models\Cliente;
use App\Models\ClienteConfig;
use App\Models\FeedbackCurriculo;
use App\Models\User;
use App\Services\Cih\CihColaboradorPayloadMapper;
use App\Services\Cih\CihLotacaoResolver;
use App\Services\Cih\CihQueryBuilder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use MasterTag\DataHora;

class CihController extends Controller
{
    use ValidaAcessoAnexoTenant;

    /**
     * Display a listing of the resource.
     *
     * @return Application|Factory|View
     */
    public function index()
    {
        return view('g.admissao.apontamento.cih.index');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  Request  $request
     */
    public function store(StoreCihRequest $request): Response|JsonResponse
    {
        $this->authorize('admissao_cih_lancar');
        $dados = $request->input();
        $dados['user_lancamento_id'] = auth()->id();
        $dados['data_lancamento'] = (new DataHora($dados['data_lancamento'].' '.date('H:m:s')))->dataHoraInsert();
        $dados['outra_tag'] = $dados['tag_id'] == 0 ? $dados['outra_tag'] : 0;
        $dados['outra_area'] = $dados['area_id'] == 0 ? $dados['outra_area'] : null;
        $dados['varios_colaboradores'] = count($dados['colaboradores']) > 1;

        try {
            $usuario = auth()->user();
            $modelo_cih_config = $usuario->EmpresaConfiguracoes?->modelo_cih;

            DB::beginTransaction();
            $dados['tag_id'] = $dados['tag_id'] > 0 ? $dados['tag_id'] : null;
            $dados['area_id'] = $dados['area_id'] > 0 ? $dados['area_id'] : null;
            $dados['centro_custo_id'] = $dados['centro_custo_id'] > 0 ? $dados['centro_custo_id'] : null;
            $dados['empresa_id'] = auth()->user()->empresa_id;

            if ($modelo_cih_config == Cih::CONFIG_CENTRO_DE_CUSTO) {
                $centroDeCusto = CentroCusto::find($dados['centro_custo_id']);
                $dados['gestor_id'] = $centroDeCusto->Gestor ? $centroDeCusto->Gestor->id : null;
            }

            $cih = Cih::create($dados);

            foreach ($dados['colaboradores'] as $colaborador) {
                $cih->Colaboradores()->attach($colaborador['id']);
            }

            if (isset($dados['anexosDel'])) {
                foreach ($dados['anexosDel'] as $id_anexo) {
                    $arquivo = Arquivo::findOrFail($id_anexo);
                    $arquivo->excluir();
                }
            }

            // inseri uma nova foto de anexo
            if (isset($dados['anexos'])) {
                foreach ($dados['anexos'] as $index => $anexo) {
                    $arquivo = Arquivo::whereChave($anexo['chave'])->whereId($anexo['id'])->first();
                    if ($arquivo) {
                        $arquivo->temporario = false;
                        $arquivo->chave = '';
                        $arquivo->save();
                        $cih->Anexos()->attach($arquivo->id);
                    }
                }
            }

            if ($dados['gestor_id']) {
                $jobDados = [
                    'empresa_id' => auth()->user()->empresa_id,
                    'empresa' => Cliente::whereId(auth()->user()->empresa_id)->select(['id', 'razao_social', 'apelido'])->first(),
                    'nome_de' => auth()->user()->nome,
                    'email_de' => auth()->user()->login,
                    'varios_colaboradores' => count($dados['colaboradores']) > 1 ? 'Sim' : 'Não',
                    'tipo' => $dados['tag_id'] != 0 ? CihTag::findOrFail($dados['tag_id'])->label : $dados['outra_tag'],
                    'data_lancamento' => (new DataHora($dados['data_lancamento']))->dataCompleta(),
                    'cih_id' => $cih->id,
                ];

                if ($modelo_cih_config == Cih::CONFIG_CENTRO_DE_CUSTO) {
                    $gestor = $centroDeCusto->Gestor;
                    $jobDados['centro_de_custo'] = $centroDeCusto->label;
                } else {
                    $gestor = User::whereEmpresaId(auth()->user()->empresa_id)->whereId($dados['gestor_id'])->first();
                    $jobDados['area'] = $dados['area_id'] == 0 ? $dados['outra_area'] : AreaEtiqueta::findOrFail($dados['area_id'])->label;
                }

                $jobDados['nome_para'] = $gestor->nome;
                $jobDados['email_para'] = $gestor->login;

                JobCihStore::dispatch($jobDados);
            }
            DB::commit();

            return response()->json([$cih->load('Anexos')], 201);
        } catch (\Exception $e) {
            DB::rollback();
            $msg = "error STORE CIH:  {$e->getMessage()} , {$e->getCode()}, {$e->getLine()} | Usuario: ".User::findOrFail(auth()->id())->nome;
            \Log::debug($msg);

            //                return response()->json(['msg' => $msg], 400);
            return response()->json(['msg' => 'Houve um erro por favor tente novamente!'], 400);
        }
    }

    /**
     * @return Cih
     */
    public function edit(Cih $cih)
    {

        $cih->tag_id = is_null($cih->tag_id) ? 0 : $cih->tag_id;
        $cih->area_id = is_null($cih->area_id) ? 0 : $cih->area_id;
        $cih->status_aprovacao = $cih->status;

        $cih->autocomplete_label_gestor_modal = $cih->GestorAprovacao ? $cih->GestorAprovacao->nome : '';
        $cih->autocomplete_label_gestor_modal_anterior = $cih->GestorAprovacao ? $cih->GestorAprovacao->nome : '';

        $modelo_cih_config = auth()->user()->EmpresaConfiguracoes?->modelo_cih;

        $cih->load([
            'Colaboradores' => function ($query) {
                $query->select(['feedback_curriculos.id', 'feedback_curriculos.curriculo_id']);
            },
            'Colaboradores.Curriculo:id,nome',
            'Colaboradores.Admissao:id,feedback_id,cargo,centro_custo_id',
            'Colaboradores.Admissao.CentroCusto:id,label',
            'Colaboradores.Demissao:id,feedback_id',
            'Anexos',
            'Tag:id,label,anexo_obrigatorio',
            'GestorAprovacao:id,nome',
            'ResponsavelLancamento:id,nome',
            'ResponsavelAprovacao:id,nome',
            'RhAprovacao:id,nome',
        ]);

        if ($modelo_cih_config == Cih::CONFIG_CENTRO_DE_CUSTO) {
            $cih->load('CentroDeCusto:id,label');
        } else {
            $cih->load('Area:id,label');
        }

        $cih->setAttribute(
            'colaboradores',
            (new CihColaboradorPayloadMapper)->mapForModal($cih->Colaboradores)
        );
        $cih->unsetRelation('Colaboradores');

        return $cih;
    }

    /**
     * @param  Request  $request
     * @return JsonResponse
     *
     * @throws AuthorizationException
     * @throws \Throwable
     */
    public function aprovar(AprovarCihRequest $request, Cih $cih)
    {
        $this->authorize('admissao_cih_aprovar');
        $usuario = auth()->user();

        $input = new AprovarCihInput(
            cihId: (int) $cih->id,
            usuarioId: (int) ($usuario?->id ?? 0),
            cihGestorId: $cih->gestor_id !== null ? (int) $cih->gestor_id : null,
            podeAprovarComoAdmin: (bool) $usuario?->can('admissao_cih_privilegio_adm'),
            podeAprovarComoRh: (bool) ($usuario?->can('privilegio_aprovar_por_rh') || $usuario?->can('privilegio_gestao_rh')),
            status: $request->input('status') !== null ? (string) $request->input('status') : null,
            obsAprovacao: $request->input('obs_aprovacao') !== null ? (string) $request->input('obs_aprovacao') : null,
            respostaRh: $request->input('resposta_rh') !== null ? (string) $request->input('resposta_rh') : null,
            obsRh: $request->input('obs_rh') !== null ? (string) $request->input('obs_rh') : null,
            dataHoraIso: (new DataHora)->dataHoraInsert(),
            modeloCihConfig: $usuario?->EmpresaConfiguracoes?->modelo_cih,
        );

        try {
            app(AprovarCihUseCase::class)->executar($input);
            $cih->refresh();

            return response()->json([$cih], 201);
        } catch (TenantNaoResolvidoException|AprovacaoCihNaoAutorizadaException $e) {
            return response()->json(['msg' => MensagemErroSegura::paraUsuario($e)], 403);
        } catch (DecisaoCihInvalidaException $e) {
            return response()->json(['msg' => MensagemErroSegura::paraUsuario($e)], 400);
        } catch (CihNaoEncontradoException) {
            return response()->json(['msg' => 'Registro não encontrado'], 404);
        } catch (\Throwable) {
            \Log::error('Falha ao aprovar CIH', [
                'cih_id' => (int) $cih->id,
                'usuario_id' => (int) ($usuario?->id ?? 0),
            ]);

            return response()->json(['msg' => 'Houve um erro por favor tente novamente!'], 400);
        }
    }

    /**
     * @return JsonResponse
     */
    public function atualizarHistorico($feedback)
    {
        try {
            $feedbackId = (int) \Crypt::decrypt($feedback);
        } catch (\Throwable $e) {
            return response()->json(['msg' => 'Registro não encontrado'], 404);
        }

        $usuario = auth()->user();
        $empresaId = (int) $usuario->empresa_id;

        $feedbackExiste = FeedbackCurriculo::query()
            ->where('id', $feedbackId)
            ->where('empresa_id', $empresaId)
            ->whereNull('deleted_at')
            ->exists();

        if (! $feedbackExiste) {
            return response()->json(['msg' => 'Registro não encontrado'], 404);
        }

        $cihs = Cih::query()
            ->where('empresa_id', $empresaId)
            ->whereNull('deleted_at')
            ->whereHas('Colaboradores', function ($q) use ($feedbackId) {
                $q->where('feedback_curriculos.id', $feedbackId);
            })
            ->with([
                'Colaboradores' => function ($query) {
                    $query->select(['feedback_curriculos.id', 'feedback_curriculos.curriculo_id']);
                },
                'Colaboradores.Curriculo:id,nome',
                'Colaboradores.Demissao:id,feedback_id',
                'Colaboradores.Admissao:id,feedback_id,cargo,centro_custo_id',
                'Colaboradores.Admissao.CentroCusto:id,label',
                'Tag:id,label',
                'Area:id,label',
                'CentroDeCusto:id,label',
                'GestorAprovacao:id,nome',
                'ResponsavelLancamento:id,nome',
                'ResponsavelAprovacao:id,nome',
                'RhAprovacao:id,nome',
            ])
            ->orderByDesc('created_at')
            ->get([
                'id',
                'tag_id',
                'outra_tag',
                'area_id',
                'outra_area',
                'centro_custo_id',
                'gestor_id',
                'status',
                'resposta_rh',
                'user_aprovacao_id',
                'user_rh_id',
                'user_lancamento_id',
                'data_lancamento',
                'data_aprovacao',
                'data_aprovacao_rh',
                'acao',
                'varios_colaboradores',
                'created_at',
                'empresa_id',
            ]);

        $mapper = new CihColaboradorPayloadMapper;
        $lotacaoResolver = new CihLotacaoResolver($empresaId);

        $itens = $cihs->map(function (Cih $item) use ($mapper, $lotacaoResolver) {
            $colaboradores = collect($mapper->mapForModal($item->Colaboradores))
                ->map(function (array $colaborador) use ($lotacaoResolver) {
                    $colaborador['lotacao'] = $lotacaoResolver->format(
                        isset($colaborador['centro_custo_id']) ? (int) $colaborador['centro_custo_id'] : null
                    );

                    return $colaborador;
                })
                ->values()
                ->all();

            $item->setAttribute('colaboradores', $colaboradores);
            $item->unsetRelation('Colaboradores');

            return $item;
        })->values();

        return response()->json([
            'cih' => $itens,
            'config_modelo_cih' => $usuario->EmpresaConfiguracoes?->modelo_cih,
            'cc' => (new CentroCusto)->listaCentroCustoPorCnpj($empresaId),
        ]);
    }

    /**
     * @return JsonResponse
     */
    public function atualizar(Request $request)
    {
        $resultado = $this->filtro($request)->paginate($request->pages ?? 100);
        $usuario = auth()->user();

        $tags = CihTag::query()
            ->select(['id', 'label', 'anexo_obrigatorio'])
            ->orderBy('label')
            ->whereAtivo(true)
            ->get();

        $areas = AreaEtiqueta::query()
            ->select(['id', 'label'])
            ->orderBy('label')
            ->whereAtivo(true)
            ->get();

        $centros_de_custo = [];
        if ($usuario->EmpresaConfiguracoes?->modelo_cih == ClienteConfig::CENTRO_DE_CUSTO) {
            $centros_de_custo = CentroCusto::query()
                ->select(['id', 'label', 'gestor_id'])
                ->with('Gestor:id,nome')
                ->orderBy('label')
                ->whereAtivo(true)
                ->get();
        }

        $gestores = Cih::query()
            ->select('gestor_id')
            ->with('GestorAprovacao:id,nome')
            ->whereNotNull('gestor_id')
            ->distinct()
            ->get();

        $data = new DataHora;
        $intervalo = $data->dataCompleta().' até '.$data->addDia(7);

        $mapper = new CihColaboradorPayloadMapper;
        $items = collect($resultado->items())->transform(function ($item) use ($mapper) {
            $item->setAttribute('colaboradores', $mapper->mapForModal($item->Colaboradores));
            $item->unsetRelation('Colaboradores');

            return $item;
        });

        return response()->json([
            'atual' => $resultado->currentPage(),
            'ultima' => $resultado->lastPage(),
            'total' => $resultado->total(),
            'dados' => [
                'itens' => $items,
                'tags' => $tags,
                'intervalo' => $intervalo,
                'config_modelo_cih' => $usuario->EmpresaConfiguracoes?->modelo_cih,
                'usuario_logado_id' => auth()->id(),
                'permissoes' => [
                    'admissao_cih_lancar' => auth()->user()->can('admissao_cih_lancar'),
                    'admissao_cih_aprovar' => auth()->user()->can('admissao_cih_aprovar'),
                    'admissao_cih_privilegio_adm' => auth()->user()->can('admissao_cih_privilegio_adm'),
                    'admissao_cih_ver_todas' => auth()->user()->can('admissao_cih_ver_todas'),
                    'aprovar_por_gestor' => auth()->user()->can('privilegio_aprovar_por_gestor'),
                    'aprovar_por_rh' => auth()->user()->can('privilegio_aprovar_por_rh'),
                ],
                'areas' => $areas,
                'gestores' => $gestores,
                'centros_de_custo' => $centros_de_custo,
                'cc' => (new CentroCusto)->listaCentroCustoPorCnpj($usuario->empresa_id),
                'hoje' => (new DataHora)->dataCompleta(),
            ],
        ]);
    }

    public function ativaDesativa(Request $request)
    {
        $tipoCihId = (int) ($request->input('id') ?? $request->route('tipocih') ?? 0);

        try {
            $registro = app(AlternarStatusTipoCihUseCase::class)->executar($tipoCihId);

            return response()->json(['ativo' => $registro->ativo()], 201);
        } catch (TenantNaoResolvidoException $e) {
            return response()->json(['msg' => MensagemErroSegura::paraUsuario($e)], 403);
        } catch (TipoCihNaoEncontradoException) {
            return response()->json(['msg' => 'Registro não encontrado'], 404);
        } catch (\Throwable) {
            \Log::error('Falha ao alternar status do tipo CIH', [
                'tipo_cih_id' => $tipoCihId,
                'usuario_id' => (int) (auth()->id() ?? 0),
            ]);

            return response()->json(['msg' => 'Houve um erro por favor tente novamente!'], 400);
        }
    }

    /**
     * @return Builder
     */
    public function filtro(Request $request)
    {
        return CihQueryBuilder::forListing(auth()->user(), $request->all());
    }

    /**
     * @return JsonResponse
     */
    public function export(Request $request)
    {
        $modelo_cih_config = auth()->user()->EmpresaConfiguracoes?->modelo_cih;
        $nameArquivo = 'admissao_cih'.rand(1000, 9999).'_'.date('YmdHis').'.csv';
        $filtros = $request->all();
        \Log::info('Filtros: '.json_encode($filtros));
        JobExportaCihCsvFinal::dispatch(
            auth()->id(),
            'Admissão - CIH',
            $nameArquivo,
            $filtros,
            $modelo_cih_config
        );

        return response()->json(['msg' => 'Estamos gerando seu arquivo CSV, assim que finalizado você será notificado.']);
    }

    /**
     * @return Application|Factory|View
     */
    public function tipoCihIndex(Request $request)
    {
        return view('g.cadastros.tipocih.index');
    }

    /**
     * @param  Request  $request
     * @return JsonResponse
     *
     * @throws \Throwable
     */
    public function tipoCihStore(StoreTipoCihRequest $request)
    {
        $dados = $request->validated();

        try {
            app(CriarTipoCihUseCase::class)->executar(
                new SalvarTipoCihInput((string) $dados['label'])
            );

            return response()->json([], 201);
        } catch (TenantNaoResolvidoException $e) {
            return response()->json(['msg' => MensagemErroSegura::paraUsuario($e)], 403);
        } catch (LabelTipoCihInvalidoException|TipoCihDuplicadoException $e) {
            return response()->json(['msg' => MensagemErroSegura::paraUsuario($e)], 400);
        } catch (\Throwable) {
            \Log::error('Falha ao cadastrar tipo CIH', [
                'usuario_id' => (int) (auth()->id() ?? 0),
            ]);

            return response()->json(['msg' => 'Houve um erro por favor tente novamente!'], 400);
        }
    }

    /**
     * @return CihTag
     */
    public function tipoCihEdit(CihTag $tipocih)
    {
        return $tipocih;
    }

    /**
     * @param  Request  $request
     * @return JsonResponse
     *
     * @throws \Throwable
     */
    public function tipoCihUpdate(UpdateTipoCihRequest $request, CihTag $tipocih)
    {
        $dados = $request->validated();

        try {
            app(AtualizarTipoCihUseCase::class)->executar(
                (int) $tipocih->id,
                new SalvarTipoCihInput((string) $dados['label'])
            );

            return response()->json([], 201);
        } catch (TenantNaoResolvidoException $e) {
            return response()->json(['msg' => MensagemErroSegura::paraUsuario($e)], 403);
        } catch (TipoCihNaoEncontradoException) {
            return response()->json(['msg' => 'Registro não encontrado'], 404);
        } catch (LabelTipoCihInvalidoException|TipoCihDuplicadoException $e) {
            return response()->json(['msg' => MensagemErroSegura::paraUsuario($e)], 400);
        } catch (\Throwable) {
            \Log::error('Falha ao atualizar tipo CIH', [
                'tipo_cih_id' => (int) $tipocih->id,
                'usuario_id' => (int) (auth()->id() ?? 0),
            ]);

            return response()->json(['msg' => 'Houve um erro por favor tente novamente!'], 400);
        }
    }

    /**
     * @return JsonResponse
     *
     * @throws AuthorizationException
     */
    public function tipoCihAtualizar(Request $request)
    {
        $this->authorize('cadastro_tipos_cih');
        $porPagina = $request->get('porPagina');
        $resultado = CihTag::orderBy('id');

        if ($request->filled('campoBusca')) {
            $resultado->where('label', 'like', '%'.$request->campoBusca.'%');
        }

        $resultado = $resultado->paginate($porPagina);

        return response()->json([
            'atual' => $resultado->currentPage(),
            'ultima' => $resultado->lastPage(),
            'total' => $resultado->total(),
            'dados' => [
                'items' => $resultado->items(),
            ],
        ], 200);
    }

    /**
     * @return JsonResponse
     */
    public function relatorioPdf(Request $request)
    {
        $filtroPeriodo = $request->filtroPeriodo == 'true';
        $dataInicio = '';
        $dataFim = '';
        if ($filtroPeriodo) {
            $intervalo = explode(' até ', $request->periodo);
            $dataInicio = (new DataHora($intervalo[0].' 00:00:00'))->dataHoraInsert();
            $dataFim = (new DataHora($intervalo[1].' 23:59:59'))->dataHoraInsert();
        }

        $resultado = $this->filtro($request)->orderBy('data_aprovacao')->get();

        $rows = [];

        foreach ($resultado as $key => $row) {
            foreach ($row->colaboradores as $colaborador) {
                $rows[$key] = [
                    'colaborador' => $colaborador->Curriculo->nome,
                    'cargo' => $colaborador->VagaAberta->Vaga->nome,
                    'data_ocorrencia' => $row->data_lancamento ?: '',
                    'tag' => $row->Tag ? $row->Tag->label : $row->outra_tag,
                    'responsavel_lancamento' => $row->ResponsavelLancamento ? $row->ResponsavelLancamento->nome : '',
                    'acao' => $row->acao,
                    'status' => $row->status ?: 'aguardando',
                    'data_aprovacao' => $row->data_aprovacao ?: '',
                    'responsavel_aprovacao' => $row->ResponsavelAprovacao ? $row->ResponsavelAprovacao->nome : '',
                    'resposta_rh' => $row->resposta_rh ?: '',
                    'data_aprovacao_rh' => $row->data_aprovacao_rh ?: '',
                    'rh_aprovacao' => $row->RhAprovacao ? $row->RhAprovacao->nome : '',
                ];

                $modelo_cih_config = auth()->user()->EmpresaConfiguracoes?->modelo_cih;
                if ($modelo_cih_config == Cih::CONFIG_CENTRO_DE_CUSTO) {
                    $rows[$key]['centro_de_custo'] = $row->CentroDeCusto ? $row->CentroDeCusto->label : '';
                } else {
                    $rows[$key]['area'] = $row->area_id && $row->Area ? $row->Area->label : $row->outra_area;
                }
            }
        }

        // Definido aqui também para o relatório sem nenhum lançamento.
        $modelo_cih_config = auth()->user()->EmpresaConfiguracoes?->modelo_cih;

        $dados = [
            'data_inicio' => $dataInicio,
            'data_fim' => $dataFim,
            'filtro_periodo' => $filtroPeriodo,
            'modelo_cih_config' => $modelo_cih_config,
            'rows' => $rows];

        $view = 'pdf.admissao.apontamento.cih';
        $nameArquivo = 'relatorio_cih_'.(new DataHora)->nomeUnico().'.pdf';

        $usuario['empresa_id'] = auth()->user()->empresa_id;
        $usuario['id'] = auth()->user()->id;
        $usuario['nome'] = auth()->user()->nome;
        $usuario['logo'] = null;
        $usuario['razao_social'] = auth()->user()->DadosEmpresa->razao_social;
        $usuario['endereco'] = auth()->user()->Empresa->endereco_completo;
        $usuario['cnpj'] = auth()->user()->DadosEmpresa->cnpj;
        if (count(auth()->user()->ClientesLogo) > 0) {
            $usuario['logo'] = auth()->user()->ClientesLogo[0]->urlThumb;
        }

        JobExportaPdf::dispatch($usuario, 'Relatório - CIH (PDF)', $dados, $nameArquivo, $view);

        return response()->json(['msg' => 'Estamos gerando seu arquivo pdf, assim que finalizado você será notificado.']);
    }

    // Anexos-------------------------------------------------
    public function uploadAnexos(Request $request)
    {
        return Arquivo::uploadAnexos($request, Arquivo::MIMEAPENASIMAGENSPDF, Arquivo::DISCO_CIH);
    }

    public function anexoShow(Request $request, $arquivo)
    {
        $arquivo = $this->garantirAcessoAnexoDisco(Arquivo::DISCO_CIH, $arquivo);

        return Arquivo::anexoShow(Arquivo::DISCO_CIH, $arquivo);
    }

    public function anexoDelete(Request $request, $arquivo)
    {
        $arquivo = $this->garantirAcessoAnexoDisco(Arquivo::DISCO_CIH, $arquivo);

        return Arquivo::anexoDelete(Arquivo::DISCO_CIH, $arquivo);
    }

    // anexo ou foto
    public function download(Request $request, $arquivo)
    {
        $arquivo = $this->garantirAcessoAnexoDisco(Arquivo::DISCO_CIH, $arquivo);

        return Arquivo::anexoDownload(Arquivo::DISCO_CIH, $arquivo);
    }
}
