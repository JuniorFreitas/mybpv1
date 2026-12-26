<?php

namespace App\Http\Controllers;

use App\Http\Requests\Documentos\StoreTipoDocumentoLegalRequest;
use App\Http\Requests\Documentos\UpdateTipoDocumentoLegalRequest;
use App\Models\TipoDocumento;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TipoDocumentoLegalController extends Controller
{
    public function index(Request $request)
    {
        return view('g.administracao.documentoslegais.tipodocumento.index');

    }

    public function store(StoreTipoDocumentoLegalRequest $request)
    {
        $this->authorize('administracao_documentos_legais_insert');
        $dados = $request->all();

        try {
            DB::beginTransaction();

            TipoDocumento::create($dados);

            DB::commit();
            return response()->json([], 201);
        } catch (\Exception $e) {
            DB::rollback();
            $msg = "error STORE TIPO DOCUMENTO:  {$e->getMessage()} , {$e->getCode()}, {$e->getLine()} | Usuario: " . User::find(auth()->id())->nome;
            \Log::debug($msg);
            return response()->json(['msg' => 'Houve um erro por favor tente novamente!'], 400);
        }
    }

    public function edit(TipoDocumento $tipodocumento)
    {
        return $tipodocumento;
    }

    public function show(TipoDocumento $tipodocumento)
    {
        $this->authorize('administracao_documentos_legais_insert');
        return $tipodocumento;
    }

    public function update(UpdateTipoDocumentoLegalRequest $request, TipoDocumento $tipodocumento)
    {
        $this->authorize('administracao_documentos_legais_insert');
        $dados = $request->all();

        try {
            DB::beginTransaction();

            $tipodocumento->update($dados);

            DB::commit();
            return response()->json([], 201);
        } catch (\Exception $e) {
            DB::rollback();
            $msg = "error STORE TIPO DOCUMENTO:  {$e->getMessage()} , {$e->getCode()}, {$e->getLine()} | Usuario: " . User::find(auth()->id())->nome;
            \Log::debug($msg);
            return response()->json(['msg' => 'Houve um erro por favor tente novamente!'], 400);
        }
    }

    public function atualizar(Request $request)
    {
        $this->authorize('administracao_documentos_legais');
        $porPagina = \App\Support\PaginacaoListagem::porPagina($request->get('porPagina'));
        $resultado = TipoDocumento::orderBy('id');

        if ($request->filled('campoBusca')) {
            $resultado->where(function ($q) use ($request) {
                $q->where('nome', 'like', \App\Support\BuscaLike::contem($request->campoBusca))
                    ->orWhere('tipo', 'like', \App\Support\BuscaLike::contem($request->campoBusca));
            });
        }

        $resultado = $resultado->paginate($porPagina);

        $permissoes = [
            'insert' => auth()->user()->can('administracao_documentos_legais_tipos_documentos_insert'),
            'update' => auth()->user()->can('administracao_documentos_legais_tipos_documentos_update'),
            'delete' => auth()->user()->can('administracao_documentos_legais_tipos_documentos_delete')
        ];

        return response()->json([
            'atual' => $resultado->currentPage(),
            'ultima' => $resultado->lastPage(),
            'total' => $resultado->total(),
            'dados' => [
                'items' => $resultado->items(),
                'tipos_documentos' => TipoDocumento::TIPO_DOCUMENTOS,
                'permissoes' => $permissoes
            ]
        ], 200);
    }

    public function ativaDesativa(Request $request)
    {
        $this->authorize('administracao_documentos_legais_insert');

        $tipodocumento = TipoDocumento::find($request->id);
        $tipodocumento->ativo = !$tipodocumento->ativo;
        $tipodocumento->save();
        $tipodocumento->refresh();
        return response()->json(['ativo' => $tipodocumento->ativo], 201);
    }

}
