<?php

namespace App\Http\Controllers;

use App\Http\Requests\Avaliacao\StoreAvaliadorTipoRequest;
use App\Http\Requests\Avaliacao\UpdateAvaliadorTipoRequest;
use App\Models\AvaliacaoAvaliadoresTipos;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AvaliadorTipoController extends Controller
{
    public function index(Request $request)
    {
        return view('g.cadastros.avaliacoes.avaliadortipo.index');
    }

    public function indexPj(Request $request)
    {
        return view('g.cadastros.avaliacoes-pj.avaliadortipo.index');
    }

    public function store(StoreAvaliadorTipoRequest $request)
    {
        $this->authorize('cadastro_avaliador_tipo_insert');
        $dados = $request->input();

        try {
            DB::beginTransaction();

            AvaliacaoAvaliadoresTipos::create($dados);

            DB::commit();
            return response()->json([], 201);
        } catch (\Exception $e) {
            DB::rollback();
            $msg = "error STORE TIPO DE Avaliador:  {$e->getMessage()} , {$e->getCode()}, {$e->getLine()} | Usuario: " . User::find(auth()->id())->label;
            \Log::debug($msg);
            return response()->json(['msg' => $e->getMessage()], 400);
            return response()->json(['msg' => 'Houve um erro por favor tente novamente!'], 400);
        }
    }

    public function edit(AvaliacaoAvaliadoresTipos $avaliadortipo)
    {
        $this->authorize('cadastro_avaliador_tipo_update');
        return $avaliadortipo;
    }

    public function show(AvaliacaoAvaliadoresTipos $avaliadortipo)
    {
        $this->authorize('cadastro_avaliador_tipo_show');
        return $avaliadortipo;
    }

    public function update(UpdateAvaliadorTipoRequest $request, AvaliacaoAvaliadoresTipos $avaliadortipo)
    {
        $this->authorize('cadastro_avaliador_tipo_update');

        $dados = $request->input();

        try {
            DB::beginTransaction();
            $avaliadortipo->update($dados);
            DB::commit();
            return response()->json([], 201);
        } catch (\Exception $e) {
            DB::rollback();
            $msg = "error UPDATE TIPO DE Avaliador:  {$e->getMessage()} , {$e->getCode()}, {$e->getLine()} | Usuario: " . User::find(auth()->id())->label;
            \Log::debug($msg);
            return response()->json(['msg' => 'Houve um erro por favor tente novamente!'], 400);
        }
    }

    public function atualizar(Request $request)
    {
        $this->authorize('cadastro_avaliador_tipo');
        $porPagina = \App\Support\PaginacaoListagem::porPagina($request->get('porPagina'));
        $resultado = AvaliacaoAvaliadoresTipos::orderBy('id');

        if ($request->filled('campoBusca')) {
            $resultado->where(function ($q) use ($request) {
                $q->where('label', 'like', \App\Support\BuscaLike::contem($request->campoBusca))
                    ->orWhere('descricao', 'like', \App\Support\BuscaLike::contem($request->campoBusca));
            });
        }

        if ($request->filled('tipo_pj')) {
            $resultado->where('tipo_pj', $request->tipo_pj);
        }

        $resultado = $resultado->paginate($porPagina);

        return response()->json([
            'atual' => $resultado->currentPage(),
            'ultima' => $resultado->lastPage(),
            'total' => $resultado->total(),
            'dados' => [
                'items' => $resultado->items(),
            ]
        ], 200);
    }

    public function ativaDesativa(Request $request)
    {
        $this->authorize('cadastro_avaliador_tipo_active');

        $avaliacaoTipo = AvaliacaoAvaliadoresTipos::find($request->id);
        $avaliacaoTipo->ativo = !$avaliacaoTipo->ativo;
        $avaliacaoTipo->save();
        $avaliacaoTipo->refresh();
        return response()->json(['ativo' => $avaliacaoTipo->ativo], 201);
    }

}
