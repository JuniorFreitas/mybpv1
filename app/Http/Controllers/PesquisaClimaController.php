<?php

namespace App\Http\Controllers;

use App\Http\Requests\Avaliacao\StorePesquisaClimaRequest;
use App\Models\PesquisaClimaCliente;
use App\Models\PesquisaClimaPergunta;
use App\Models\PesquisaClimaPerguntaRespostaCandidato;
use App\Models\User;
use DB;
use Illuminate\Contracts\View\Factory;
use Illuminate\Foundation\Application;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class PesquisaClimaController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return Factory|Application|Response|View
     */
    public function index()
    {
        return view('pesquisaclima.index');
    }

    public function autenticar(Request $request)
    {
        $login = mb_strtolower(trim((string) $request->input('login', '')));
        $throttleKey = 'pesquisa-clima-auth:'.sha1($login.'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            return response()->json([
                'msg' => 'Muitas tentativas. Aguarde antes de tentar novamente.',
                'autenticado' => false,
            ], 429);
        }

        // faz a autenticacao
        if (Auth::attempt(['login' => $request->login, 'password' => $request->password, 'tipo' => 'Pessoa', 'ativo' => 1])) {
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();

            $candidato = User::whereKey(auth()->id())
                ->whereHas('Cliente.PesquisaClimaCliente')
                ->with('Cliente.PesquisaClimaCliente.Tipo.PesquisaClimaPergunta.Resposta', 'Feedback')
                ->first();

            if (! $candidato || ! $candidato->Feedback || ! $candidato->Cliente) {
                Auth::logout();

                return response()->json(['msg' => 'Pesquisa de clima não disponível para este usuário.', 'autenticado' => false], 403);
            }

            $feedback_id = $candidato->Feedback->id;
            $cliente_id = $candidato->Cliente->id;

            $candidato->Cliente->PesquisaClimaCliente->Tipo->PesquisaClimaPergunta->transform(function ($item) use ($feedback_id, $cliente_id) {
                $item->respostacandidato = '';
                $item->feedback_id = $feedback_id;
                $item->cliente_id = $cliente_id;

                return $item;
            });

            return response()->json(['curriculo' => $candidato, 'autenticado' => true]);
        } else {
            RateLimiter::hit($throttleKey, 60);

            return response()->json(['msg' => 'Não foi possivel autenticar, CPF e/ou Data de Nascimento inválido. Ou a EMPRESA ainda não autorizou seu acesso.', 'autenticado' => false], 400);
        }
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
     * @return JsonResponse|Response
     */
    public function store(StorePesquisaClimaRequest $request)
    {
        $dados = $request->input();
        $usuario = auth()->user();
        $feedbackId = $usuario?->Feedback?->id;
        $clienteId = $usuario?->empresa_id;

        if (! $feedbackId || ! $clienteId) {
            return response()->json(['msg' => 'Usuário sem vínculo válido para pesquisa de clima.'], 403);
        }

        try {
            DB::beginTransaction();

            foreach ($dados as $d) {
                if (! is_array($d) || ! isset($d['id'])) {
                    continue;
                }

                if (empty($d['resposta'])) {
                    $array2 = [
                        'feedback_id' => $feedbackId,
                        'cliente_id' => $clienteId,
                        'pergunta_id' => $d['id'],
                        'resposta_id' => 143,
                        'respostadigitada' => $d['respostacandidato'] ?? '',
                    ];

                    PesquisaClimaPerguntaRespostaCandidato::create($array2);

                }
                if (! empty($d['resposta'])) {
                    $array = [
                        'feedback_id' => $feedbackId,
                        'cliente_id' => $clienteId,
                        'pergunta_id' => $d['id'],
                        'resposta_id' => $d['respostacandidato'] ?? null,
                    ];

                    PesquisaClimaPerguntaRespostaCandidato::create($array);
                }
            }

            DB::commit();

            return response()->json([], 201);
        } catch (\Exception $e) {
            DB::rollback();
            $msg = "error STORE PESQUISA CLIMA:  {$e->getMessage()} , {$e->getCode()}, {$e->getLine()}";
            \Log::debug($msg);

            return response()->json(['msg' => 'Houve um erro ao salvar a pesquisa de clima.'], 400);
        }
    }

    public function indexAdm()
    {
        return view('g.administracao.pesquisaclima.index');
    }

    public function chart($cliente_id)
    {
        $this->authorize('administracao_pesquisaclima');
        $user = auth()->user();
        $ehMybpAdmin = (int) $user->empresa_id === User::MYBP_EMPRESA_ID && $user->can('administracao_clientes');
        abort_unless($ehMybpAdmin || (int) $cliente_id === (int) $user->empresa_id, 403);

        $tipo = PesquisaClimaCliente::where('cliente_id', $cliente_id)->first();

        abort_unless($tipo !== null, 404, 'Pesquisa não configurada para este cliente.');

        $perguntas = PesquisaClimaPergunta::where('tipo_id', $tipo->tipo_id)
            ->whereHas('PerguntaResposta', function ($q) use ($cliente_id) {
                $q->where('cliente_id', $cliente_id);
            })->with('Resposta.PerguntaResposta');

        if ($perguntas->count() == 0) {
            return response()->json(['msg' => 'Nenhum Questionado respondido'], 400);
        }

        $perguntas = $perguntas->get();

        $respostas = [];

        foreach ($perguntas as $key => $pergunta) {
            $dados = [];
            foreach ($pergunta['Resposta'] as $resposta) {
                $numero = count($resposta['PerguntaResposta']);
                if ($resposta['pergunta_id'] === $perguntas[$key]['id'] && $resposta['id'] != 143) {
                    $dados[] =
                        [
                            'resposta' => $resposta['resposta'],
                            'contagem' => intval($numero),
                        ];
                }
                if ($resposta['id'] == 143) {
                    foreach ($resposta['PerguntaResposta'] as $digitada) {
                        $dados[] =
                            [
                                'respostadigitada' => $digitada['respostadigitada'],
                            ];
                    }
                }
            }
            $respostas[$key] = $dados;
            $respostas[$key] += ['pergunta' => $pergunta['pergunta']];
        }
        $valor = 0;
        foreach ($respostas[0] as $n) {
            if (isset($n['contagem'])) {
                $valor += $n['contagem'];
            }
        }

        return response()->json([
            'respostas' => $respostas,
            'entrevistados' => $valor,
        ], 200);
    }

    public function atualizar()
    {
        $this->authorize('administracao_pesquisaclima');

        $user = auth()->user();
        $query = PesquisaClimaCliente::with('Cliente');
        if ((int) $user->empresa_id !== User::MYBP_EMPRESA_ID || ! $user->can('administracao_clientes')) {
            $query->where('cliente_id', $user->empresa_id);
        }
        $resultado = $query->get();

        return response()->json([
            'items' => $resultado,
        ], 200);

    }

    //    public function contador($cliente_id)
    //    {
    //        $tipo = PesquisaClimaCliente::where('cliente_id', $cliente_id)->first();
    //
    //        $perguntas = PesquisaClimaPergunta::where('tipo_id', $tipo->tipo_id)
    //            ->whereHas('PerguntaResposta', function ($q) use ($cliente_id) {
    //                $q->where('cliente_id', $cliente_id);
    //            })->with('Resposta.PerguntaResposta')->get();
    //
    //        $respostas = [];
    //
    //        //dd($perguntas[0]);
    //
    //        foreach ($perguntas as $key => $pergunta) {
    //            $dados = [];
    //            foreach ($pergunta['Resposta'] as $resposta) {
    //                $numero = count($resposta['PerguntaResposta']);
    //                if ($resposta['pergunta_id'] === $perguntas[$key]['id']) {
    //                    $dados[] =
    //                        [
    //                            'resposta' => $resposta['resposta'],
    //                            'contagem' => intval($numero)
    //                        ];
    //                }
    //            }
    //            $respostas[$key] = $dados;
    //            $respostas[$key] += ['pergunta' => $pergunta['pergunta']];
    //        }
    //
    //        return response()->json(['respostas' => $respostas]);
    //    }

}
