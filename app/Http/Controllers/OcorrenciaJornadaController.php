<?php

namespace App\Http\Controllers;

use App\Http\Requests\Operacional\StoreOcorrenciaJornadaRequest;
use App\Http\Requests\Operacional\UpdateOcorrenciaJornadaRequest;
use App\Models\OcorrenciaJornada;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class OcorrenciaJornadaController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        return view('g.controle-ponto..ocorrencias_jornadas.index');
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
     * @return Response
     */
    public function store(StoreOcorrenciaJornadaRequest $request)
    {
        $this->authorize('controle_ponto_ocorrencias_jornadas_insert');
        $dados = $request->validated();

        OcorrenciaJornada::create($dados);

        return response()->json([], 201);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  OcorrenciaJornada  $categoriaPlanoConta
     * @return Response
     */
    public function edit(OcorrenciaJornada $ocorrencia_jornada)
    {
        return $ocorrencia_jornada;
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  Request  $request
     * @return Response
     */
    public function update(UpdateOcorrenciaJornadaRequest $request, OcorrenciaJornada $ocorrencia_jornada)
    {
        $this->authorize('controle_ponto_ocorrencias_jornadas_update');
        $dados = $request->validated();

        $ocorrencia_jornada->update($dados);

        return response()->json([], 201);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @return Response
     */
    public function destroy(OcorrenciaJornada $ocorrencia_jornada)
    {
        $this->authorize('controle_ponto_ocorrencias_jornadas_delete');
        $ocorrencia_jornada->delete();

        return response()->json([], 200);
    }

    // campo de busca
    public function atualizar(Request $request)
    {
        $this->authorize('controle_ponto_ocorrencias_jornadas');
        $porPagina = $request->get('porPagina');
        $busca = false;
        if ($request->has('campoBusca')) {
            $busca = $request->get('campoBusca');
            if (intval($busca) > 0) { // se encontrar um numero
                $resultado = OcorrenciaJornada::where('id', '=', intval($busca))->orderBy('descricao');
            } else {
                $resultado = OcorrenciaJornada::where('descricao', 'like', '%'.$busca.'%')->orderBy('descricao');
            }
        } else {
            $resultado = OcorrenciaJornada::orderBy('descricao'); // senao busca tudo
        }
        $resultado = $resultado->paginate($porPagina);

        return response()->json([
            'atual' => $resultado->currentPage(),
            'ultima' => $resultado->lastPage(),
            'total' => $resultado->total(),
            'dados' => $resultado->items(),
        ]);
    }
}
