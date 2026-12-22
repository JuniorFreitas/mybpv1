<?php

namespace App\Http\Controllers;

use App\Http\Requests\Cadastros\StoreMunicipioRequest;
use App\Http\Requests\Cadastros\UpdateMunicipioRequest;
use App\Models\Municipio;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class MunicipioController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        return view('g.configuracoes.municipios.index');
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
    public function store(StoreMunicipioRequest $request)
    {
        $dados = $request->all();
        Municipio::create($dados);

        return response()->json([], 201);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @return Response
     */
    public function edit(Municipio $municipio)
    {
        $this->authorize('municipios_update');

        return $municipio;
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  Request  $request
     * @return Response
     */
    public function update(UpdateMunicipioRequest $request, Municipio $municipio)
    {
        $dados = $request->all();
        $municipio->update($dados);

        return response()->json([], 201);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @return Response
     */
    public function destroy(Municipio $municipio)
    {
        //
        $this->authorize('municipios_delete');
        $municipio->delete();
    }

    public function atualizar(Request $request)
    {
        $this->authorize('municipios');
        $porPagina = $request->get('porPagina');
        $busca = false;
        if ($request->has('campoBusca')) {
            $busca = $request->get('campoBusca');
            if (intval($busca) > 0) { // se encontrar um numero
                $resultado = Municipio::where('id', '=', intval($busca))->orderBy('uf');
            } else {
                $resultado = Municipio::where('nome', 'like', '%'.$busca.'%')->orderBy('uf');
            }
        } else {
            $resultado = Municipio::orderBy('uf'); // senao busca tudo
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
