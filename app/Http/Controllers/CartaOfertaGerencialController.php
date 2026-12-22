<?php

namespace App\Http\Controllers;

use App\Application\Admissao\DTOs\ResponderCartaOfertaRhInput;
use App\Application\Admissao\UseCases\EnviarCartaOfertaParaAssinaturaUseCase;
use App\Application\Admissao\UseCases\ResponderCartaOfertaRhUseCase;
use App\Domain\Admissao\Exceptions\CandidatoSemEmailException;
use App\Domain\Admissao\Exceptions\CartaOfertaEstadoInvalidoException;
use App\Domain\Admissao\Exceptions\CartaOfertaExpiradaException;
use App\Domain\Admissao\Exceptions\CartaOfertaNaoEncontradaException;
use App\Domain\Admissao\Exceptions\CotaAssinaturaIndisponivelException;
use App\Domain\Admissao\Exceptions\DecisaoCartaOfertaInvalidaException;
use App\Domain\Shared\Exceptions\TenantNaoResolvidoException;
use App\Http\Requests\CartaOfertaInternaStoreRequest;
use App\Infrastructure\Shared\Errors\MensagemErroSegura;
use App\Models\CartaOferta;
use App\Models\Curriculo;
use App\Models\DocumentoParaAssinatura;
use App\Services\CartaOferta\CartaOfertaInternaService;
use App\Services\CartaOferta\CartaOfertaListagemPresenter;
use GuzzleHttp\Client;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use MasterTag\DataHora;
use RuntimeException;

class CartaOfertaGerencialController extends Controller
{
    public function index()
    {
        return view('g.admissao.documentos.cartaoferta.index');
    }

    public function buscarCurriculos(Request $request)
    {
        $busca = trim((string) $request->query('busca', ''));
        if ($busca === '') {
            return response()->json([], 200);
        }

        $rows = (int) ($request->query('rows') ?: 20);

        return Curriculo::query()
            ->select(['id', 'nome', 'cpf', 'email'])
            ->where(function ($q) use ($busca) {
                $q->where('nome', 'like', '%'.$busca.'%')
                    ->orWhere('cpf', 'like', '%'.$busca.'%');
            })
            ->orderBy('nome')
            ->limit($rows)
            ->get()
            ->map(function ($item) {
                $cpf = $item->cpf ? " — {$item->cpf}" : '';
                $item->label = "{$item->nome}{$cpf}";
                $item->curriculo_id = $item->id;

                return $item;
            });
    }

    public function criar(CartaOfertaInternaStoreRequest $request, CartaOfertaInternaService $service)
    {
        try {
            $carta = $service->criar(
                $request->validated(),
                (int) auth()->user()->empresa_id,
                (int) auth()->id()
            );

            return response()->json([
                'success' => true,
                'message' => 'Carta oferta criada e envio iniciado.',
                'carta' => $carta,
            ], 201);
        } catch (RuntimeException $e) {
            if ($e instanceof QueryException) {
                \Log::error('Erro ao criar carta oferta interna', [
                    'message' => $e->getMessage(),
                    'empresa_id' => auth()->user()->empresa_id ?? null,
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Não foi possível criar a carta oferta.',
                ], 500);
            }

            return response()->json([
                'success' => false,
                'message' => MensagemErroSegura::paraUsuario($e),
            ], 422);
        } catch (\Throwable $e) {
            \Log::error('Erro ao criar carta oferta interna', [
                'message' => $e->getMessage(),
                'empresa_id' => auth()->user()->empresa_id ?? null,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Não foi possível criar a carta oferta.',
            ], 500);
        }
    }

    /**
     * Envia Carta Oferta para assinatura digital (signatário = candidato).
     */
    public function enviarParaAssinatura(Request $request)
    {
        $request->validate([
            'carta_oferta_id' => 'required|integer',
        ]);

        try {
            app(EnviarCartaOfertaParaAssinaturaUseCase::class)->executar(
                (int) $request->input('carta_oferta_id'),
            );

            return response()->json([
                'success' => true,
                'message' => 'Solicitação recebida. A carta oferta será processada e enviada para assinatura em background.',
            ], 202);
        } catch (TenantNaoResolvidoException $e) {
            return response()->json(['success' => false, 'message' => MensagemErroSegura::paraUsuario($e)], 403);
        } catch (CartaOfertaNaoEncontradaException $e) {
            return response()->json(['success' => false, 'message' => MensagemErroSegura::paraUsuario($e)], 404);
        } catch (CartaOfertaEstadoInvalidoException|CandidatoSemEmailException|CotaAssinaturaIndisponivelException $e) {
            return response()->json(['success' => false, 'message' => MensagemErroSegura::paraUsuario($e)], 422);
        }
    }

    public function filtro(Request $request)
    {
        $filtroIntervalo = filter_var($request->filtroPeriodo, FILTER_VALIDATE_BOOLEAN);

        $query = CartaOferta::query()
            ->select([
                'curriculo_carta_oferta.id',
                'curriculo_carta_oferta.token',
                'curriculo_carta_oferta.public_id',
                'curriculo_carta_oferta.user_id',
                'curriculo_carta_oferta.curriculo_id',
                'curriculo_carta_oferta.vagas_abertas_id',
                'curriculo_carta_oferta.vaga_projeto_id',
                'curriculo_carta_oferta.arquivo_id',
                'curriculo_carta_oferta.status',
                'curriculo_carta_oferta.local',
                'curriculo_carta_oferta.setor',
                'curriculo_carta_oferta.salario',
                'curriculo_carta_oferta.data_inicio',
                'curriculo_carta_oferta.logs',
                'curriculo_carta_oferta.created_at',
                'curriculo_carta_oferta.updated_at',
            ])
            ->with([
                'curriculo:id,nome,cpf,email',
                'curriculo.TelPrincipal:id,numero,curriculo_id,principal',
                'user:id,nome',
                'vagaProjeto:id,projeto_id,vaga_aberta_id',
                'vagaProjeto.Projeto:id,nome',
                'vagaAberta:id,vaga_id,titulo',
                'vagaAberta.Vaga:id,nome',
                'vagaAberta.Projetos:id,vaga_aberta_id,projeto_id',
                'vagaAberta.Projetos.Projeto:id,nome',
                'anexo:id,file,disco,imagem,thumb',
            ])
            ->join('curriculos as c', 'curriculo_carta_oferta.curriculo_id', '=', 'c.id')
            ->whereNull('c.deleted_at');

        if ($request['order'] == 'nome') {
            $query->orderBy('c.nome');
        } else {
            $query->orderBy('curriculo_carta_oferta.updated_at', 'desc');
        }

        if (isset($request['status']) && $request['status'] != '') {
            $query->where('curriculo_carta_oferta.status', $request['status']);
        }

        if ($filtroIntervalo && $request->filled('periodo') && str_contains((string) $request->periodo, ' até ')) {
            $periodo = explode(' até ', $request->periodo);
            $dataInicio = new DataHora(trim($periodo[0]).' 00:00:00');
            $dataFim = new DataHora(trim($periodo[1]).' 23:59:59');
            $query->where('curriculo_carta_oferta.updated_at', '>=', $dataInicio->dataHoraInsert())
                ->where('curriculo_carta_oferta.updated_at', '<=', $dataFim->dataHoraInsert());
        }

        if (isset($request['campoBusca']) && $request['campoBusca'] != '') {
            $busca = $request['campoBusca'];
            $query->where(function ($q) use ($busca) {
                $q->where('c.nome', 'like', '%'.$busca.'%')
                    ->orWhere('c.cpf', 'like', '%'.$busca.'%');
            });
        }

        if (isset($request['projeto_id']) && $request['projeto_id'] != '') {
            $query->whereHas('vagaProjeto.Projeto', function ($q) use ($request) {
                $q->where('projetos.id', $request['projeto_id']);
            });
        }

        if (isset($request['curriculo_id']) && $request['curriculo_id'] != '') {
            $query->where('curriculo_carta_oferta.curriculo_id', $request['curriculo_id']);
        }

        if (isset($request['vaga_projeto_id']) && $request['vaga_projeto_id'] != '') {
            $query->where('curriculo_carta_oferta.vaga_projeto_id', $request['vaga_projeto_id']);
        }

        return $query;
    }

    public function responder(Request $request)
    {
        $usuario = auth()->user();

        try {
            app(ResponderCartaOfertaRhUseCase::class)->executar(new ResponderCartaOfertaRhInput(
                token: (string) ($request->input('token') ?? ''),
                resposta: $request->input('resposta') !== null ? (string) $request->input('resposta') : null,
                usuarioId: (int) ($usuario?->id ?? 0),
                nomeUsuarioLog: (string) ($usuario?->nome ?? ('user:'.($usuario?->id ?? 0))),
                dataHoraIso: (new DataHora)->dataHoraInsert(),
                integraSgiPayload: $request->input('integraMybp'),
            ));

            return response()->json(['message' => 'Resposta computada com successo!'], 201);
        } catch (TenantNaoResolvidoException $e) {
            return response()->json(['message' => MensagemErroSegura::paraUsuario($e)], 403);
        } catch (CartaOfertaNaoEncontradaException $e) {
            return response()->json(['message' => MensagemErroSegura::paraUsuario($e)], 404);
        } catch (CartaOfertaExpiradaException|DecisaoCartaOfertaInvalidaException $e) {
            return response()->json(['message' => MensagemErroSegura::paraUsuario($e)], 422);
        } catch (CartaOfertaEstadoInvalidoException) {
            return response()->json(['message' => 'Nao encontrado'], 404);
        } catch (\Throwable) {
            \Log::error('Erro ao responder carta oferta', [
                'usuario_id' => (int) ($usuario?->id ?? 0),
            ]);

            return response()->json(['message' => 'Erro ao processar resposta da carta oferta.'], 400);
        }
    }

    public function atualizar(Request $request)
    {
        $resultado = $this->filtro($request)->paginate($request['pages']);
        $itens = $resultado->getCollection();
        $cartaIds = $itens->pluck('id')->filter()->values()->all();
        $docsByCartaId = [];
        if (! empty($cartaIds)) {
            $docs = DocumentoParaAssinatura::withoutGlobalScopes()
                ->select(['id', 'token', 'status', 'arquivo_assinado_id', 'tipo_documento', 'documentable_id'])
                ->where('empresa_id', auth()->user()->empresa_id)
                ->where('documentable_type', CartaOferta::class)
                ->whereIn('documentable_id', $cartaIds)
                ->orderBy('id', 'desc')
                ->get();

            foreach ($docs as $doc) {
                if (! isset($docsByCartaId[$doc->documentable_id])) {
                    $docsByCartaId[$doc->documentable_id] = [
                        'id' => $doc->id,
                        'token' => $doc->token,
                        'status' => $doc->status,
                        'arquivo_assinado_id' => $doc->arquivo_assinado_id,
                        'tipo_documento' => $doc->tipo_documento,
                    ];
                }
            }
        }

        $apelido = optional(auth()->user()->Empresa)->apelido ?? '';
        $baseUrl = rtrim((string) config('app.url'), '/');
        $presenter = app(CartaOfertaListagemPresenter::class);

        $itens = $itens->map(function (CartaOferta $item) use ($presenter, $docsByCartaId, $apelido, $baseUrl) {
            return $presenter->apresentar($item, $docsByCartaId, $apelido, $baseUrl);
        })->values();

        return response()->json([
            'atual' => $resultado->currentPage(),
            'ultima' => $resultado->lastPage(),
            'total' => $resultado->total(),
            'dados' => [
                'itens' => $itens,
                'lista_status' => CartaOferta::STATUS,
                'lista_projetos' => [],
            ],
        ]);
    }

    public function requestSgi($token)
    {
        $token = (string) $token;
        if (! preg_match('/^[A-Za-z0-9_-]{6,128}$/', $token)) {
            return response()->json(['msg' => 'Token inválido.'], 422);
        }

        switch ((string) config('app.url')) {
            case 'https://sistema.mybp.com.br':
                $url = 'https://sgi.bpse.com.br';
                break;
            case 'https://qa.mybp.com.br':
                $url = 'https://qasgi.bpse.com.br';
                break;
            default:
                $url = 'http://192.168.1.10:8884';
                break;
        }

        $endpoint = "$url/api/carta-oferta/".rawurlencode($token).'/integramybp';

        $client = new Client(['timeout' => 15, 'connect_timeout' => 5]);
        $headers = [
            'X-API-TOKEN' => (string) config('services.sgi.x_api_token', ''),
            'Content-Type' => 'application/json',
            'User-Agent' => 'MyBPIN',
        ];

        $response = $client->post($endpoint, [
            'headers' => $headers,
        ]);

        return $response->getBody()->getContents();
    }
}
