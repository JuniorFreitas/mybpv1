<?php

namespace App\Http\Controllers;

use App\Exports\ClientesExport;
use App\Http\Controllers\Concerns\ValidaAcessoAnexoTenant;
use App\Http\Requests\Documentos\StoreDocumentoContratoRequest;
use App\Http\Requests\Documentos\UpdateDocumentoContratoRequest;
use App\Infrastructure\Shared\Errors\MensagemErroSegura;
use App\Jobs\AssinaturaDigital\JobProcessarEnvioAssinatura;
use App\Jobs\JobStoreMaatwebsiteExport;
use App\Models\Area;
use App\Models\Arquivo;
use App\Models\Cliente;
use App\Models\ClienteConfig;
use App\Models\DocumentoContratos;
use App\Models\DocumentoParaAssinatura;
use App\Models\FormaContrato;
use App\Models\Servico;
use App\Models\Sistema;
use App\Models\TipoDocumento;
use App\Models\User;
use App\Services\AssinaturaDigital\AssinaturaCotaService;
use DB;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Mail;
use MasterTag\DataHora;
use PDF;

class DocumentosLegaisContratoController extends Controller
{
    use ValidaAcessoAnexoTenant;

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        return view('g.administracao.documentoslegais.contrato.index');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  Request  $request
     * @return JsonResponse
     */
    public function store(StoreDocumentoContratoRequest $request)
    {
        $this->authorize('administracao_documentos_legais_insert');
        $dados = $request->all();

        try {
            DB::beginTransaction();
            DocumentoContratos::create($dados);

            //                // Se tem Documento legais
            //                if (isset($dados['servicos_cliente'])) {
            //                    foreach ($dados['servicos_cliente'] as $linha) {
            //                        $linha['ativo'] = $linha['ativo'] == 'true' ? true : false;
            //                        if (isset($linha['anexos'])) {
            //                            foreach ($linha['anexos'] as $index => $anexo) {
            //                                //Se nao tem chave, entao é uma anexo que já estava cadastrada no banco
            //                                if ($anexo['chave'] == null) {
            //                                    Arquivo::whereId($anexo['id'])->update([
            //                                        'nome' => $anexo['nome'],
            //                                    ]);
            //                                } else {
            //                                    $arquivo = Arquivo::whereChave($anexo['chave'])->whereId($anexo['id'])->first();
            //                                    if ($arquivo) {
            //                                        $arquivo->temporario = false;
            //                                        $arquivo->chave = '';
            //                                        $arquivo->save();
            //                                    }
            //                                }
            //
            //                            }
            //                        }
            //                    }
            //                }
            //
            //                if (isset($linha['logo'])) {
            //                    foreach ($linha['logo'] as $index => $anexo) {
            //                        //Se nao tem chave, entao é uma anexo que já estava cadastrada no banco
            //                        if ($anexo['chave'] == null) {
            //                            Arquivo::whereId($anexo['id'])->update([
            //                                'nome' => $anexo['nome'],
            //                            ]);
            //                        } else {
            //                            $arquivo = Arquivo::whereChave($anexo['chave'])->whereId($anexo['id'])->first();
            //                            if ($arquivo) {
            //                                $arquivo->temporario = false;
            //                                $arquivo->chave = '';
            //                                $arquivo->save();
            //                                $cliente->Logo()->attach($arquivo->id);
            //                            }
            //                        }
            //                    }
            //                }
            //                if (isset($dados['cliente_config'])) {
            //                    $dados['cliente_config']['envia_whatsapp'] = $dados['cliente_config']['envia_whatsapp'] == 'true' ? true : false;
            //                    $dadosClienteConfig = [
            //                        'verifica_mes_vencimento' => $dados['cliente_config']['verifica_mes_vencimento'],
            //                        'envia_whatsapp' => $dados['cliente_config']['envia_whatsapp'],
            //                        'vencimento_aso' => $dados['cliente_config']['vencimento_aso'],
            //                        'cliente_id' => $cliente->id
            //                    ];
            //                    ClienteConfig::create($dadosClienteConfig);
            //
            //                }
            //

            DB::commit();

            return response()->json([], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            $msg = "error STORE DOCUMENTOS LEGAIS:  {$e->getMessage()} , {$e->getCode()}, {$e->getLine()} | Usuario: ".User::findOrFail(auth()->id())->nome;
            \Log::debug($msg);

            return response()->json([
                'msg' => MensagemErroSegura::paraUsuario($e),
            ], 400);
        }
    }

    /**
     * @return DocumentoContratos
     */
    public function edit(DocumentoContratos $contrato)
    {
        $contrato = $contrato->load('Anexo');
        $contrato->Anexo->transform(function ($item) {
            $item->anexosDel = [];

            return $item;
        });

        return $contrato;

    }

    /**
     * @param  Request  $request
     * @return JsonResponse
     *
     * @throws AuthorizationException
     * @throws \Throwable
     */
    public function update(UpdateDocumentoContratoRequest $request, DocumentoContratos $contrato)
    {
        $this->authorize('administracao_documentos_legais_insert');
        $dados = $request->all();

        try {
            DB::beginTransaction();

            $contrato->update($dados);

            DB::commit();

            return response()->json([], 201);

        } catch (\Exception $e) {

            DB::rollBack();
            $msg = "error UPDATE DOCUMENTOS EMPRESA:  {$e->getMessage()} , {$e->getCode()}, {$e->getLine()} | Usuario: ".User::findOrFail(auth()->id())->nome;
            \Log::debug($msg);

            return response()->json([
                'msg' => MensagemErroSegura::paraUsuario($e),
            ], 400);
        }
    }

    public function atualizar(Request $request)
    {
        $resultado = $this->filtro($request)->paginate($request->porPag ?: 20);
        $itens = $resultado->getCollection();
        $contratoIds = $itens->pluck('id')->filter()->values()->all();
        $docsByContratoId = [];
        if (! empty($contratoIds)) {
            $docs = DocumentoParaAssinatura::withoutGlobalScopes()
                ->select(['id', 'token', 'status', 'arquivo_assinado_id', 'tipo_documento', 'documentable_id'])
                ->where('empresa_id', auth()->user()->empresa_id)
                ->where('documentable_type', DocumentoContratos::class)
                ->whereIn('documentable_id', $contratoIds)
                ->orderBy('id', 'desc')
                ->get();

            foreach ($docs as $doc) {
                if (! isset($docsByContratoId[$doc->documentable_id])) {
                    $docsByContratoId[$doc->documentable_id] = [
                        'id' => $doc->id,
                        'token' => $doc->token,
                        'status' => $doc->status,
                        'arquivo_assinado_id' => $doc->arquivo_assinado_id,
                        'tipo_documento' => $doc->tipo_documento,
                    ];
                }
            }
        }

        $itens = $itens->map(function ($item) use ($docsByContratoId) {
            $item->documento_para_assinatura = $docsByContratoId[$item->id] ?? null;

            return $item;
        })->values();
        $areas = Area::get();
        $tiposDocumentos = TipoDocumento::whereTipo('empresa')->orderBy('nome')->get();
        $tiposServicos = Servico::orderBy('titulo')->get();
        $formasContrato = FormaContrato::orderBy('titulo')->get();
        $permissoes = [
            'insert' => auth()->user()->can('administracao_documentos_legais_contrato_insert'),
            'update' => auth()->user()->can('administracao_documentos_legais_contrato_update'),
            'delete' => auth()->user()->can('administracao_documentos_legais_contrato_delete'),
            'show' => auth()->user()->can('administracao_documentos_legais_contrato_show'),
            'pdf' => auth()->user()->can('administracao_documentos_legais_contrato_pdf'),
        ];

        return response()->json([
            'atual' => $resultado->currentPage(),
            'ultima' => $resultado->lastPage(),
            'total' => $resultado->total(),
            'dados' => [
                'itens' => $itens,
                'tipos_documentos' => $tiposDocumentos,
                'tipos_servicos' => $tiposServicos,
                'formas_contrato' => $formasContrato,
                'areas' => $areas,
                'permissoes' => $permissoes,
            ],
        ]);
    }

    public function filtro(Request $request)
    {
        $resultado = DocumentoContratos::orderByDesc('id');

        if ($request->filled('campoBusca')) {
            // Razão social, nome, CNPJ e CPF ficam no JSON `dados_cadastrais`; não existem como colunas.
            $termo = '%'.mb_strtolower((string) $request->campoBusca).'%';
            $resultado->where(fn ($q) => $q->whereRaw('LOWER(CAST(dados_cadastrais AS CHAR)) LIKE ?', [$termo])
                ->orWhere('id', $request->campoBusca));
        }

        if ($request->filled('campoTipo')) {
            $resultado->whereTipoCliente($request->campoTipo);
        }

        if ($request->filled('campoStatus')) {
            $status = $request->campoStatus == 'true' ? true : false;
            $resultado->whereAtivo($status);
        }

        return $resultado;
    }

    public function ativaDesativa(DocumentoContratos $contrato)
    {
        $contrato->ativo = ! $contrato->ativo;
        $contrato->save();
        $contrato->refresh();

        return response()->json(['ativo' => $contrato->ativo], 201);
    }

    public function buscaCNPJ(Request $request)
    {
        return Sistema::verificaCnpjCadastrado(Cliente::class, $request->cnpj);
    }

    public function buscaCPF(Request $request)
    {
        return Sistema::verificaCpfCadastrado(Cliente::class, $request->cpf);
    }

    // Logo-------------------------------------------------
    public function uploadLogo(Request $request)
    {
        return Arquivo::uploadAnexos($request, Arquivo::MIMEAPENASIMAGENS, Arquivo::DISCO_DOCUMENTO_CONTRATO);
    }

    public function logoShow(Request $request, $arquivo)
    {
        $arquivo = $this->garantirAcessoAnexoDisco(Arquivo::DISCO_DOCUMENTO_CONTRATO, $arquivo);

        return Arquivo::anexoShow(Arquivo::DISCO_DOCUMENTO_CONTRATO, $arquivo);
    }

    public function logoDelete(Request $request, $arquivo)
    {
        $arquivo = $this->garantirAcessoAnexoDisco(Arquivo::DISCO_DOCUMENTO_CONTRATO, $arquivo);

        return Arquivo::anexoDelete(Arquivo::DISCO_DOCUMENTO_CONTRATO, $arquivo);
    }

    public function uploadAnexos(Request $request)
    {
        return Arquivo::uploadAnexos($request, Arquivo::MIMEAPENASIMAGENSPDF, Arquivo::DISCO_DOCUMENTO_CONTRATO);
    }

    public function anexoShow(Request $request, $arquivo)
    {
        $arquivo = $this->garantirAcessoAnexoDisco(Arquivo::DISCO_DOCUMENTO_CONTRATO, $arquivo);

        return Arquivo::anexoShow(Arquivo::DISCO_DOCUMENTO_CONTRATO, $arquivo);
    }

    public function anexoDelete(Request $request, $arquivo)
    {
        $arquivo = $this->garantirAcessoAnexoDisco(Arquivo::DISCO_DOCUMENTO_CONTRATO, $arquivo);

        return Arquivo::anexoDelete(Arquivo::DISCO_DOCUMENTO_CONTRATO, $arquivo);
    }

    // foto
    public function logoDownload(Request $request, $arquivo)
    {
        $arquivo = $this->garantirAcessoAnexoDisco(Arquivo::DISCO_DOCUMENTO_CONTRATO, $arquivo);

        return Arquivo::anexoDownload(Arquivo::DISCO_DOCUMENTO_CONTRATO, $arquivo);
    }

    // PDF
    public function getContratoPdf(DocumentoContratos $contrato)
    {
        $dados = $contrato;
        $pdf = PDF::loadView('pdf/administracao/documentoslegais/contrato/contratopdf', compact('dados'));
        $pdf->setPaper('A4', 'portrait');

        return $pdf->stream('contrato'.Str::slug($dados->dados_cadastrais->tipo == 'Pessoa Jurídica' ? $dados->dados_cadastrais->razao_social : $dados->dados_cadastrais->nome).'.pdf');
    }

    /**
     * Envia contrato para assinatura digital. Gera PDF, persiste e cria fluxo de signatários.
     */
    public function enviarParaAssinatura(Request $request)
    {
        try {
            $this->authorize('administracao_documentos_legais');
            \Log::info('AssinaturaDigital [contrato]: requisição recebida', ['contrato_id' => $request->contrato_id]);

            $request->validate([
                'contrato_id' => 'required|exists:documento_contratos,id',
                'signatarios' => 'required|array|min:1',
                'signatarios.*.email' => 'required|email',
                'signatarios.*.nome' => 'required|string|max:255',
                'signatarios.*.cpf' => 'nullable|string|max:14',
                'signatarios.*.user_id' => 'nullable|exists:users,id',
                'ordem_assinatura' => 'nullable|in:sequencial,paralelo',
            ]);

            $empresaId = auth()->user()->empresa_id;
            DocumentoContratos::where('empresa_id', $empresaId)->findOrFail($request->contrato_id);
            app(AssinaturaCotaService::class)->validarDisponibilidadeOrFail($empresaId);

            JobProcessarEnvioAssinatura::dispatch(
                JobProcessarEnvioAssinatura::TIPO_CONTRATO,
                $empresaId,
                auth()->id(),
                ['contrato_id' => (int) $request->contrato_id],
                $request->signatarios
            );

            \Log::info('AssinaturaDigital [contrato]: envio enfileirado', ['contrato_id' => $request->contrato_id]);

            return response()->json([
                'success' => true,
                'message' => 'Solicitação recebida. O documento será processado e enviado para assinatura.',
            ], 202);
        } catch (AuthorizationException $e) {
            \Log::warning('AssinaturaDigital [contrato]: não autorizado');

            return response()->json(['success' => false, 'message' => 'Sem permissão para esta ação.'], 403);
        } catch (ValidationException $e) {
            \Log::warning('AssinaturaDigital [contrato]: validação falhou', ['errors' => $e->errors()]);
            throw $e;
        } catch (\RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => MensagemErroSegura::paraUsuario($e),
            ], 422);
        } catch (\Throwable $e) {
            \Log::error('AssinaturaDigital [contrato]: erro ao enviar', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro ao enviar para assinatura: '.MensagemErroSegura::paraUsuario($e),
            ], 500);
        }
    }

    public function export()
    {
        $dataUnica = new DataHora(null);
        $nomeArquivo = 'cliente_'.$dataUnica->nomeUnico().'.xlsx';
        JobStoreMaatwebsiteExport::dispatch(
            auth()->id(),
            'Administração - Documentos Contrato',
            $nomeArquivo,
            ClientesExport::class
        );

        return response()->json([
            'msg' => 'Estamos gerando seu arquivo excel, assim que finalizado você será notificado.',
            'regra_unica' => true,
        ]);
    }

    // Verifica Servicos Clientes Vencidos
    public function clientesProximoVencimento()
    {
        $hoje = new DataHora;
        $trintaDias = new DataHora($hoje->addDia(30));

        $clientes = Cliente::whereAtivo(true)->whereHas('ServicosCliente', function ($query) use ($trintaDias) {
            $query->whereAtivo(true)->whereAtivo(true)->where('data_encerramento', '<=', $trintaDias->dataInsert());
        })->with(['ServicosCliente' => function ($query) use ($trintaDias) {
            $query->with('Servico')->whereAtivo(true)
                ->where('data_encerramento', '<=', $trintaDias->dataInsert());
        }]);

        if ($clientes->count() >= 1) {
            $dados = ['dados' => $clientes->get(['id', 'razao_social', 'nome_fantasia', 'nome'])];
            try {
                Mail::send('email.clientes.vencendo', $dados, function ($m) {
                    $m->from('naoresponda@mybp.com.br', 'SGIBPSE - E-mail Automatico');
                    $m->subject('Serviços de Clientes Vencidos ou próximo ao vencimento');
                    $m->to('adm.sede@bpse.com.br');
                });
                \Log::info("E-mail enviado com sucesso para clientes vencidos total de {$clientes->count()}");

                return response()->json(['enviado' => true], 200);
            } catch (\Exception $e) {
                \Log::debug("Error ao enviar e-maill de Vencimento de Servicos: {$e->getMessage()}, {$e->getFile()}, {$e->getLine()}, {$e->getCode()}, {$e->getTrace()} ");

                return response()->json(['enviado' => false], 400);
            }
        }

    }
}
