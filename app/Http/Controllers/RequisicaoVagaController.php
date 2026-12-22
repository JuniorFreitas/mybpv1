<?php

namespace App\Http\Controllers;

use App\Application\Recrutamento\DTOs\AprovarRequisicaoVagaInput;
use App\Application\Recrutamento\DTOs\SalvarRequisicaoVagaInput;
use App\Application\Recrutamento\UseCases\AprovarRequisicaoVagaUseCase;
use App\Application\Recrutamento\UseCases\AtualizarRequisicaoVagaUseCase;
use App\Application\Recrutamento\UseCases\CriarRequisicaoVagaUseCase;
use App\Domain\Recrutamento\Enums\EtapaAprovacaoRequisicaoVaga;
use App\Domain\Recrutamento\Exceptions\AprovacaoExtraRequisicaoNaoAutorizadaException;
use App\Domain\Recrutamento\Exceptions\AprovacaoExtraRequisicaoNaoConfiguradaException;
use App\Domain\Recrutamento\Exceptions\CamposCustomizadosRequisicaoInvalidosException;
use App\Domain\Recrutamento\Exceptions\DecisaoRequisicaoVagaInvalidaException;
use App\Domain\Recrutamento\Exceptions\RequisicaoVagaNaoEncontradaException;
use App\Domain\Recrutamento\Exceptions\SequenciaAprovacaoRequisicaoInvalidaException;
use App\Domain\Shared\Exceptions\TenantNaoResolvidoException;
use App\Http\Controllers\Concerns\ValidaAcessoAnexoTenant;
use App\Http\Requests\Movimentacao\StoreRequisicaoVagaRequest;
use App\Http\Requests\Movimentacao\UpdateRequisicaoVagaRequest;
use App\Infrastructure\Shared\Errors\MensagemErroSegura;
use App\Jobs\JobExportaRequisicaoVaga;
use App\Jobs\RequisicaoVaga\JobNotificacaoRecursiva;
use App\Models\AprovacaoExtraConfig;
use App\Models\Arquivo;
use App\Models\CentroCusto;
use App\Models\Cliente;
use App\Models\RequisicaoVagaMovimentacao;
use App\Models\User;
use App\Models\Vaga;
use App\Services\Cih\CihLotacaoResolver;
use App\Services\Planejamento\Movimentacao\LotacaoLabelResolver;
use App\Services\RequisicaoVaga\RequisicaoVagaFilterApplier;
use App\Support\MovimentacaoPayloadGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use MasterTag\DataHora;

class RequisicaoVagaController extends Controller
{
    use ValidaAcessoAnexoTenant;

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        return view('g.planejamento.requisicao-vagas.index');
    }

    /**
     * Tela de configuração dos campos personalizados por empresa.
     *
     * @return View
     */
    public function configurarCampos()
    {
        return view('g.planejamento.requisicao-vagas.campos-custom');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  Request  $request
     * @return JsonResponse
     */
    public function store(StoreRequisicaoVagaRequest $request)
    {
        $dados = $request->all();
        $dados['previsao_inicio'] = ! empty($dados['imediata']) ? null : ($dados['previsao_inicio'] ?? null);
        $dadosMerge = MovimentacaoPayloadGuard::filtrarParaCadastro(
            array_merge($dados, $dados['outras_informacoes'] ?? [])
        );
        $dadosMerge['salario_valor'] = ($dados['outras_informacoes']['salario'] ?? '') == 'exceção'
            ? ($dados['outras_informacoes']['salario_valor_format'] ?? null)
            : null;
        unset($dadosMerge['outras_informacoes']);

        try {
            app(CriarRequisicaoVagaUseCase::class)->executar(new SalvarRequisicaoVagaInput(
                dadosLimpos: $dadosMerge,
                customValues: is_array($dados['custom_values'] ?? null) ? $dados['custom_values'] : [],
                usuarioId: (int) (auth()->id() ?? 0),
            ));

            return response()->json([], 201);
        } catch (CamposCustomizadosRequisicaoInvalidosException $e) {
            return response()->json([
                'msg' => MensagemErroSegura::paraUsuario($e),
                'erros' => $e->erros(),
            ], 400);
        } catch (TenantNaoResolvidoException $e) {
            return response()->json(['msg' => MensagemErroSegura::paraUsuario($e)], 403);
        } catch (\Throwable) {
            \Log::error('Falha ao salvar requisição de vaga', [
                'usuario_id' => (int) (auth()->id() ?? 0),
            ]);

            return response()->json(['msg' => 'Houve um erro por favor tente novamente!'], 400);
        }
    }

    /**
     * Show the form for editing the specified resource.
     * Performático: 3 queries enxutas (apenas colunas necessárias), sem carregar relações completas.
     *
     * @return RequisicaoVagaMovimentacao
     */
    public function edit(RequisicaoVagaMovimentacao $requisicaoVaga)
    {
        $empresaId = $requisicaoVaga->empresa_id;

        // 1) Um único select de usuários: só id e nome (gestor, aprovador, extra, rh)
        $userIds = array_filter([
            $requisicaoVaga->gestor_id,
            $requisicaoVaga->user_aprovacao_id,
            $requisicaoVaga->aprovacao_extra_id,
            $requisicaoVaga->rh_aprovacao_id,
        ]);
        $nomesUsuarios = $userIds
            ? User::where('empresa_id', $empresaId)
                ->whereIn('id', $userIds)
                ->pluck('nome', 'id')
                ->all()
            : [];

        // 2) Cargo: só o nome
        $nomeCargo = $requisicaoVaga->cargo_id
            ? (Vaga::where('id', $requisicaoVaga->cargo_id)->value('nome') ?? '')
            : '';

        // 3) Cliente: só razao_social e cnpj para o label
        $cliente = $requisicaoVaga->cliente_id
            ? Cliente::where('id', $requisicaoVaga->cliente_id)->select('razao_social', 'cnpj')->first()
            : null;
        $labelCliente = $cliente ? $cliente->razao_social.' | '.$cliente->cnpj : '';

        $requisicaoVaga->autocomplete_label_cargo_modal = $nomeCargo;
        $requisicaoVaga->autocomplete_label_cargo_modal_anterior = $nomeCargo;
        $requisicaoVaga->autocomplete_label_cliente_modal = $labelCliente;
        $requisicaoVaga->autocomplete_label_cliente_modal_anterior = $labelCliente;

        $nomeGestor = $nomesUsuarios[$requisicaoVaga->gestor_id] ?? '';
        $requisicaoVaga->autocomplete_label_gestor = $nomeGestor;
        $requisicaoVaga->autocomplete_label_gestor_anterior = $nomeGestor;

        $requisicaoVaga->user_aprovacao = $nomesUsuarios[$requisicaoVaga->user_aprovacao_id] ?? '';
        $requisicaoVaga->aprovacao_extra_nome = $nomesUsuarios[$requisicaoVaga->aprovacao_extra_id] ?? '';
        $requisicaoVaga->rh_aprovacao_nome = $nomesUsuarios[$requisicaoVaga->rh_aprovacao_id] ?? '';
        $requisicaoVaga->status_aprovacao = $requisicaoVaga->status_aprovacao ?: '';
        $requisicaoVaga->status_aprovacao_extra = $requisicaoVaga->status_aprovacao_extra ?: '';
        $requisicaoVaga->status_aprovacao_rh = $requisicaoVaga->status_aprovacao_rh ?: '';

        $outrasInformacoes = [
            'posicao' => $requisicaoVaga->posicao,
            'processo' => $requisicaoVaga->processo,
            'nome_indicacao' => $requisicaoVaga->nome_indicacao,
            'contrato' => $requisicaoVaga->contrato,
            'local_trabalho' => $requisicaoVaga->local_trabalho,
            'horario' => $requisicaoVaga->horario,
            'gestor_id' => $requisicaoVaga->gestor_id,
            'gestor' => $requisicaoVaga->gestor,
            'ppra' => $requisicaoVaga->ppra,
            'salario' => $requisicaoVaga->salario,
            'salario_valor' => $requisicaoVaga->salario_valor,
            'beneficio' => $requisicaoVaga->beneficio,
            'beneficio_excecao' => $requisicaoVaga->beneficio_excecao,
            'treinamento' => $requisicaoVaga->treinamento,
            'treinamento_excecao' => $requisicaoVaga->treinamento_excecao,
            'autocomplete_label_gestor' => $nomeGestor,
            'autocomplete_label_gestor_anterior' => $nomeGestor,
        ];
        $requisicaoVaga->outras_informacoes = $outrasInformacoes;

        return $requisicaoVaga;
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  Request  $request
     * @return JsonResponse
     */
    public function update(UpdateRequisicaoVagaRequest $request, RequisicaoVagaMovimentacao $requisicaoVaga)
    {
        $dados = $request->all();
        $dados['previsao_inicio'] = ! empty($dados['imediata']) ? null : ($dados['previsao_inicio'] ?? null);
        $dadosMerge = MovimentacaoPayloadGuard::filtrarParaCadastro(
            array_merge($dados, $dados['outras_informacoes'] ?? [])
        );
        $dadosMerge['salario_valor'] = ($dados['outras_informacoes']['salario'] ?? '') == 'exceção'
            ? ($dados['outras_informacoes']['salario_valor_format'] ?? null)
            : null;
        unset($dadosMerge['outras_informacoes']);

        try {
            app(AtualizarRequisicaoVagaUseCase::class)->executar(
                (int) $requisicaoVaga->id,
                new SalvarRequisicaoVagaInput(
                    dadosLimpos: $dadosMerge,
                    customValues: is_array($dados['custom_values'] ?? null) ? $dados['custom_values'] : [],
                    usuarioId: (int) (auth()->id() ?? 0),
                )
            );

            return response()->json([], 201);
        } catch (TenantNaoResolvidoException $e) {
            return response()->json(['msg' => MensagemErroSegura::paraUsuario($e)], 403);
        } catch (RequisicaoVagaNaoEncontradaException) {
            return response()->json(['msg' => 'Registro não encontrado'], 404);
        } catch (\Throwable) {
            \Log::error('Falha ao alterar requisição de vaga', [
                'requisicao_vaga_id' => (int) $requisicaoVaga->id,
                'usuario_id' => (int) (auth()->id() ?? 0),
            ]);

            return response()->json(['msg' => 'Houve um erro por favor tente novamente!'], 400);
        }
    }

    public function aprovar(Request $request, RequisicaoVagaMovimentacao $requisicaoVaga)
    {
        $this->authorize('privilegio_aprovar_por_gestor');

        return $this->executarAprovacaoEtapa(
            $requisicaoVaga,
            EtapaAprovacaoRequisicaoVaga::GESTOR,
            $request->input('status_aprovacao'),
            $request->input('obs_aprovacao'),
        );
    }

    public function aprovarExtra(Request $request, RequisicaoVagaMovimentacao $requisicaoVaga)
    {
        return $this->executarAprovacaoEtapa(
            $requisicaoVaga,
            EtapaAprovacaoRequisicaoVaga::EXTRA,
            $request->input('status_aprovacao_extra'),
            $request->input('obs_aprovacao_extra'),
        );
    }

    public function aprovarRh(Request $request, RequisicaoVagaMovimentacao $requisicaoVaga)
    {
        $this->authorize('privilegio_aprovar_por_rh');

        return $this->executarAprovacaoEtapa(
            $requisicaoVaga,
            EtapaAprovacaoRequisicaoVaga::RH,
            $request->input('status_aprovacao_rh'),
            $request->input('obs_rh'),
        );
    }

    private function executarAprovacaoEtapa(
        RequisicaoVagaMovimentacao $requisicaoVaga,
        EtapaAprovacaoRequisicaoVaga $etapa,
        mixed $decisao,
        mixed $observacao,
    ): JsonResponse {
        try {
            app(AprovarRequisicaoVagaUseCase::class)->executar(new AprovarRequisicaoVagaInput(
                requisicaoId: (int) $requisicaoVaga->id,
                etapa: $etapa,
                decisao: $decisao !== null ? (string) $decisao : null,
                observacao: $observacao !== null ? (string) $observacao : null,
                usuarioId: (int) (auth()->id() ?? 0),
                dataHoraIso: (new DataHora)->dataHoraInsert(),
            ));

            return response()->json([], 201);
        } catch (TenantNaoResolvidoException|AprovacaoExtraRequisicaoNaoAutorizadaException $e) {
            return response()->json(['msg' => MensagemErroSegura::paraUsuario($e)], 403);
        } catch (RequisicaoVagaNaoEncontradaException) {
            return response()->json(['msg' => 'Registro não encontrado'], 404);
        } catch (DecisaoRequisicaoVagaInvalidaException|SequenciaAprovacaoRequisicaoInvalidaException|AprovacaoExtraRequisicaoNaoConfiguradaException $e) {
            return response()->json(['msg' => MensagemErroSegura::paraUsuario($e)], 400);
        } catch (\Throwable) {
            \Log::error('Falha ao aprovar requisição de vaga', [
                'requisicao_vaga_id' => (int) $requisicaoVaga->id,
                'etapa' => $etapa->value,
                'usuario_id' => (int) (auth()->id() ?? 0),
            ]);

            return response()->json(['msg' => 'Houve um erro por favor tente novamente!'], 400);
        }
    }

    public function atualizar(Request $request)
    {
        $resultado = $this->filtro($request)->paginate($request->input('porPagina', $request->pages) ?? 50);

        // Busca configuração de aprovação extra ativa
        $config = AprovacaoExtraConfig::getConfigAtiva(auth()->user()->empresa_id, 'requisicao_vaga');
        $podeAprovarExtra = false;
        $nomeAprovacaoExtra = '';

        if ($config) {
            $podeAprovarExtra = $config->podeAprovar(auth()->id());
            $nomeAprovacaoExtra = $config->nome_aprovacao;
        }

        $empresaId = (int) auth()->user()->empresa_id;
        $empresa = Cliente::query()
            ->select(['id', 'nome_fantasia', 'razao_social', 'cnpj'])
            ->find($empresaId);
        $lotacaoResolver = new CihLotacaoResolver($empresaId);

        // Mapear items para incluir nomes de aprovadores, datas formatadas e área (frontend usa item.area.label)
        $itens = collect($resultado->items())->map(function ($item) use ($empresaId, $empresa, $lotacaoResolver) {
            $item->rh_aprovacao_nome = $item->AprovacaoRh ? $item->AprovacaoRh->nome : '';
            $item->aprovacao_extra_nome = $item->AprovacaoExtra ? $item->AprovacaoExtra->nome : '';
            $item->user_aprovacao_nome = $item->UserAprovacao ? $item->UserAprovacao->nome : '';
            $item->gestor_nome = $item->GestorContratacao
                ? $item->GestorContratacao->nome
                : ($item->gestor ?? '');
            $item->lotacao = LotacaoLabelResolver::fromCentroCustoId(
                $empresaId,
                $item->centro_custo_id ? (int) $item->centro_custo_id : null,
                $empresa,
                $item->CentroCusto?->label,
                $lotacaoResolver
            );
            // Data da aprovação (Gestor)
            $item->data_aprovacao_br = $item->data_aprovacao ? (new DataHora($item->data_aprovacao))->dataCompleta().' '.substr((new DataHora($item->data_aprovacao))->horaCompleta(), 0, 5) : '';
            // Data da aprovação RH (para exibição no fluxo)
            $item->data_aprovacao_rh_br = $item->data_aprovacao_rh ? (new DataHora($item->data_aprovacao_rh))->dataCompleta().' '.substr((new DataHora($item->data_aprovacao_rh))->horaCompleta(), 0, 5) : '';
            // Data da solicitação
            $item->created_at_br = $item->created_at ? (new DataHora($item->created_at))->dataCompleta().' '.substr((new DataHora($item->created_at))->horaCompleta(), 0, 5) : '';
            // Expor relações em chave minúscula para o frontend
            $item->area = $item->Area;
            $item->cargo = $item->Cargo;
            $item->centro_custo = $item->CentroCusto;

            return $item;
        })->toArray();

        return response()->json([
            'atual' => $resultado->currentPage(),
            'ultima' => $resultado->lastPage(),
            'total' => $resultado->total(),
            'dados' => [
                'itens' => $itens,
                'aprovar_por_gestor' => auth()->user()->can('privilegio_aprovar_por_gestor'),
                'pode_aprovar_extra' => $podeAprovarExtra,
                'aprovar_por_rh' => auth()->user()->can('privilegio_aprovar_por_rh'),
                'tem_aprovacao_extra' => $config ? true : false,
                'nome_aprovacao_extra' => $nomeAprovacaoExtra,
                'cc' => (new CentroCusto)->listaCentroCustoPorCnpj(auth()->user()->empresa_id),
            ],
        ]);
    }

    /**
     * Filtro inteiro (mesmo da exportação). Usa RequisicaoVagaFilterApplier = padrão CIH.
     */
    public function filtro(Request $request)
    {
        $user = auth()->user();
        $resultado = RequisicaoVagaMovimentacao::with(
            'CentroCusto',
            'Cargo',
            'Area',
            'UserCadastrou:id,nome',
            'UserAprovacao:id,nome',
            'AprovacaoExtra:id,nome',
            'AprovacaoRh:id,nome',
            'GestorContratacao:id,nome'
        )->where('empresa_id', $user->empresa_id);

        $filterApplier = new RequisicaoVagaFilterApplier($request->all(), $user);
        $filterApplier->apply($resultado);

        return $resultado;
    }

    /**
     * Exportação no mesmo padrão do CIH: enfileira o job e responde na hora.
     * Query e chunks rodam no worker (JobExportaCihCsvFinal faz o mesmo).
     */
    public function export(Request $request)
    {
        $filtros = $request->all();
        $filtros['_full_export_access'] = auth()->user()->can('privilegio_gestao_rh')
            || auth()->user()->can('privilegio_aprovar_por_rh')
            || auth()->user()->can('privilegio_aprovar_rh');

        $nameArquivo = 'requisicao_vaga_'.rand(1000, 9999).'_'.date('YmdHis').'.csv';
        JobExportaRequisicaoVaga::dispatch(auth()->id(), 'Requisição - Vaga', $nameArquivo, $filtros);

        return response()->json(['msg' => 'Estamos gerando seu arquivo, assim que finalizado você será notificado.']);
    }

    // Anexos-------------------------------------------------
    public function uploadAnexos(Request $request)
    {
        return Arquivo::uploadAnexos($request, array_merge(Arquivo::MIMEAPENASIMAGENSPDF, Arquivo::MIMEAPENASDOCUMENTOS), Arquivo::DISCO_REQUISICAO_VAGA);
    }

    public function anexoShow(Request $request, $arquivo)
    {
        $arquivo = $this->garantirAcessoAnexoDisco(Arquivo::DISCO_REQUISICAO_VAGA, $arquivo);

        return Arquivo::anexoShow(Arquivo::DISCO_REQUISICAO_VAGA, $arquivo);
    }

    public function anexoDelete(Request $request, $arquivo)
    {
        $arquivo = $this->garantirAcessoAnexoDisco(Arquivo::DISCO_REQUISICAO_VAGA, $arquivo);

        return Arquivo::anexoDelete(Arquivo::DISCO_REQUISICAO_VAGA, $arquivo);
    }

    // anexo ou foto
    public function download(Request $request, $arquivo)
    {
        $arquivo = $this->garantirAcessoAnexoDisco(Arquivo::DISCO_REQUISICAO_VAGA, $arquivo);

        return Arquivo::anexoDownload(Arquivo::DISCO_REQUISICAO_VAGA, $arquivo);
    }

    // Notificações agora são gerenciadas pelo JobNotificacaoRecursiva
    // Não há mais necessidade de métodos separados de notificação
}
