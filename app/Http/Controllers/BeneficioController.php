<?php

namespace App\Http\Controllers;

use App\Http\Requests\Cadastros\StoreBeneficioFeedbackRequest;
use App\Http\Requests\Cadastros\StoreBeneficioRequest;
use App\Http\Requests\Cadastros\StoreTipoBeneficioRequest;
use App\Http\Requests\Cadastros\UpdateBeneficioRequest;
use App\Http\Requests\Cadastros\UpdateTipoBeneficioRequest;
use App\Infrastructure\Shared\Errors\MensagemErroSegura;
use App\Models\Beneficio;
use App\Models\BeneficioFeedback;
use App\Models\TipoBeneficio;
use DB;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class BeneficioController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return Application|Factory|View|Response
     */
    public function index()
    {
        // $this->authorize('cadastro_beneficio');
        return view('g.cadastros.beneficio.index');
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
    public function store(StoreBeneficioRequest $request)
    {
        $dados = $request->all();

        try {
            DB::beginTransaction();

            Beneficio::create($dados);

            DB::commit();

            return response()->json([], 201);
        } catch (\Exception $e) {
            DB::rollback();
            $msg = "error STORE BENEFICIO:  {$e->getMessage()} , {$e->getCode()}, {$e->getLine()} | Usuario: ".\auth()->user()->nome;
            \Log::debug($msg);

            // return response()->json(['msg' => $msg], 400);
            return response()->json(['msg' => 'Houve um erro por favor tente novamente!'], 400);
        }
    }

    public function cadastroTipo(StoreTipoBeneficioRequest $request)
    {
        TipoBeneficio::create($request->validated());

        return response()->json([], 201);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return Beneficio
     */
    public function edit(Beneficio $beneficio)
    {
        return $beneficio->load('TipoBeneficio');
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  Request  $request
     * @param  int  $id
     * @return JsonResponse|Response
     */
    public function update(UpdateBeneficioRequest $request, Beneficio $beneficio)
    {
        $dados = $request->all();

        try {
            DB::beginTransaction();

            $beneficio->update($dados);

            DB::commit();

            return response()->json([], 201);
        } catch (\Exception $e) {
            DB::rollback();
            $msg = "error UPDATE BENEFICIO:  {$e->getMessage()} , {$e->getCode()}, {$e->getLine()} | Usuario: ".auth()->user()->nome;
            \Log::debug($msg);

            // return response()->json(['msg' => $msg], 400);
            return response()->json(['msg' => 'Houve um erro por favor tente novamente!'], 400);
        }
    }

    public function atualizar(Request $request)
    {
        $this->authorize('cadastro_beneficio');
        $porPagina = $request->get('porPagina');
        $resultado = Beneficio::with('TipoBeneficio');
        $tipos = TipoBeneficio::whereHas('Empresa')->get();
        $tiposAtivos = TipoBeneficio::where('ativo', true)->get();

        // se tiver busca
        if ($request->filled('campoBusca')) {
            $termo = $request->campoBusca;
            $resultado->where(function ($query) use ($termo) {
                $query->where('nome', 'like', '%'.$termo.'%')
                    ->orWhereHas('TipoBeneficio', function ($q) use ($termo) {
                        $q->where('nome', 'like', '%'.$termo.'%');
                    });
            });
        }

        if ($request->filled('campoTipoBeneficio')) {
            $resultado->where('tipobeneficio_id', (int) $request->campoTipoBeneficio);
        }

        // legado — ignorar campoTipo antigo se enviado sem uso na tela
        if ($request->filled('campoTipo')) {
            $resultado->where('tipobeneficio_id', (int) $request->campoTipo);
        }

        $permissoes = auth()->user()->listaDeHabilidades();

        $resultado = $resultado->orderByDesc('updated_at')->paginate($porPagina);

        return response()->json([
            'atual' => $resultado->currentPage(),
            'ultima' => $resultado->lastPage(),
            'total' => $resultado->total(),
            'dados' => [
                'items' => $resultado->items(),
                'tipos' => $tipos,
                'tiposAtivos' => $tiposAtivos,
                'permissoes' => $permissoes,
            ],
        ], 200);

    }

    public function showBeneficio($feedback)
    {
        $this->authorize('cadastro_beneficio');

        $beneficio = Beneficio::get();

        $listaBeneficios = BeneficioFeedback::where('feedback_id', $feedback)
            ->with('Beneficio', 'Feedback.Curriculo')->get();

        return response()->json([
            'beneficio' => $beneficio,
            'listaBeneficio' => $listaBeneficios,
            'feedback_id' => $feedback,
        ], 200);

    }

    public function storeBeneficio(StoreBeneficioFeedbackRequest $request, $feedback)
    {
        try {
            DB::beginTransaction();

            BeneficioFeedback::create($request->validated());

            DB::commit();

            return response()->json([], 201);
        } catch (\Exception $e) {
            DB::rollback();
            $msg = "error STORE AVALIACAO NOVENTA FEEDBACK:  {$e->getMessage()} , {$e->getCode()}, {$e->getLine()} | Usuario: ".auth()->user()->nome;
            \Log::debug($msg);

            return response()->json(['msg' => MensagemErroSegura::paraUsuario($e)], 400);
        }
    }

    public function ativaDesativa($beneficio)
    {
        $this->authorize('cadastro_beneficio');

        $beneficio = TipoBeneficio::where('id', $beneficio)->firstOrFail();

        $beneficio->ativo = ! $beneficio->ativo;
        $beneficio->save();
        $beneficio->refresh();

        return response()->json(['ativo' => $beneficio->ativo], 201);
    }

    public function editarTipo(TipoBeneficio $tipobeneficio)
    {
        $this->authorize('cadastro_beneficio_update');

        return $tipobeneficio;
    }

    public function updateTipo(UpdateTipoBeneficioRequest $request, TipoBeneficio $tipobeneficio)
    {
        try {
            DB::beginTransaction();
            $tipobeneficio->update($request->validated());
            DB::commit();

            return response()->json([], 201);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'msg' => MensagemErroSegura::paraUsuario($e),
            ], 400);
        }
    }
}
