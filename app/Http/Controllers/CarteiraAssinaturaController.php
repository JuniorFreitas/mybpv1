<?php

namespace App\Http\Controllers;

use App\Http\Requests\Documentos\StoreCarteiraAssinaturaRequest;
use App\Http\Requests\Documentos\UpdateCarteiraAssinaturaRequest;
use App\Infrastructure\Shared\Errors\MensagemErroSegura;
use App\Models\Arquivo;
use App\Models\CarteiraAssinatura;
use App\Models\User;
use DB;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CarteiraAssinaturaController extends Controller
{
    /**
     * Store a newly created resource in storage.
     *
     * @return JsonResponse|Response
     */
    public function store(StoreCarteiraAssinaturaRequest $request)
    {
        $this->authorize('cadastro_carteira_assinatura');
        $dados = $request->all();
        $dados['padrao_treinamento_id'] = $dados['padrao_treinamento_id'] ?? null;

        try {
            DB::beginTransaction();
            $resposta = CarteiraAssinatura::create($dados);

            if (isset($dados['anexos'])) {
                foreach ($dados['anexos'] as $index => $anexo) {
                    $arquivo = Arquivo::whereChave($anexo['chave'])->whereId($anexo['id'])->first();
                    if ($arquivo) {
                        $arquivo->temporario = false;
                        $arquivo->chave = '';
                        $arquivo->save();
                        $resposta->Anexos()->attach($arquivo->id);
                    }
                }
            }

            DB::commit();

            return response()->json([], 201);
        } catch (\Exception $e) {
            DB::rollback();
            $msg = "error STORE ASSINATURA CARTEIRA:  {$e->getMessage()} , {$e->getCode()}, {$e->getLine()} | Usuario: ".User::findOrFail(auth()->id())->nome;
            \Log::debug($msg);

            return response()->json(['msg' => MensagemErroSegura::paraUsuario($e)], 400);
        }
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return CarteiraAssinatura|CarteiraAssinatura[]|Collection|Model|Response
     */
    public function edit($id)
    {
        $assinatura = CarteiraAssinatura::with([
            'Anexos',
            'PadraoTreinamento:id,nome',
        ])->findOrFail($id);
        $assinatura->anexosDel = [];

        return $assinatura;
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  Request  $request
     * @param  int  $id
     * @return JsonResponse
     */
    public function update(UpdateCarteiraAssinaturaRequest $request, $id)
    {
        $this->authorize('cadastro_carteira_assinatura');
        $dados = $request->all();
        $dados['padrao_treinamento_id'] = $dados['padrao_treinamento_id'] ?? null;

        try {
            DB::beginTransaction();

            $assinatura = CarteiraAssinatura::where('id', $id)->firstOrFail();
            $assinatura->update($dados);

            if (isset($dados['anexosDel'])) {
                foreach ($dados['anexosDel'] as $id_anexo) {
                    $arquivo = Arquivo::findOrFail($id_anexo);
                    $arquivo->excluir();
                }
            }
            if (isset($dados['anexos'])) {
                foreach ($dados['anexos'] as $index => $anexo) {
                    if ($anexo['chave'] == null) {
                        Arquivo::whereId($anexo['id'])->update([
                            'nome' => $anexo['nome'],
                        ]);
                        $assinatura->Anexos()->updateExistingPivot($anexo['id'], ['ordem' => $index]);
                    } else {
                        $arquivo = Arquivo::whereChave($anexo['chave'])->whereId($anexo['id'])->first();
                        if ($arquivo) {
                            $arquivo->temporario = false;
                            $arquivo->chave = '';
                            $arquivo->save();
                            $assinatura->Anexos()->attach($arquivo->id, ['ordem' => $index]);
                        }
                    }
                }
            }
            DB::commit();

            return response()->json([], 201);
        } catch (\Exception $e) {
            DB::rollback();
            $msg = "error UPDATE ASSINATURA CARTEIRA:  {$e->getMessage()} , {$e->getCode()}, {$e->getLine()} | Usuario: ".User::findOrFail(auth()->id())->nome;
            \Log::debug($msg);

            return response()->json(['msg' => MensagemErroSegura::paraUsuario($e)], 400);
        }
    }

    public function atualizar(Request $request)
    {
        $this->authorize('cadastro_carteira_assinatura');
        $porPagina = $request->get('porPagina');
        $resultado = CarteiraAssinatura::with([
            'PadraoTreinamento:id,nome',
        ])->orderBy('id');

        $resultado = $resultado->paginate($porPagina);

        return response()->json([
            'atual' => $resultado->currentPage(),
            'ultima' => $resultado->lastPage(),
            'total' => $resultado->total(),
            'dados' => [
                'items' => $resultado->items(),
                'lista_tipos_assinatura' => CarteiraAssinatura::TIPOS,
            ],
        ], 200);
    }

    public function uploadAnexos(Request $request)
    {
        $request->validate(['arquivo' => 'required|file']);

        if ($request->file('arquivo')->isValid()) {
            $mimeType = $request->file('arquivo')->getMimeType();
            $permitidos = [
                Arquivo::MIME_JPEG,
                Arquivo::MIME_PNG,
                Arquivo::MIME_JPG,
                Arquivo::MIME_GIF,
            ];
            if (in_array($mimeType, $permitidos)) {
                $arquivo = Arquivo::gravaArquivo($request, 'arquivo', 'disco-assinatura');

                return response()->json($arquivo, 201);
            } else {
                return response()->json([
                    'msg' => "O upload do arquivo \"{$request->file('arquivo')->getClientOriginalName()}\" falhou. Permitidos apenas imagens JPG/JPEG ou PDF.",
                    'erros' => [],
                ], 400);
            }
        } else {
            return response()->json([
                'msg' => 'O upload do anexo falhou',
                'erros' => [],
            ], 400);
        }
    }

    public function anexoShow(Request $request, $arquivo)
    {
        $path = Arquivo::buscaPath($arquivo);
        if ($path == false) {
            return response('', 404);
        } else {
            $conteudo = Arquivo::buscaConteudo($arquivo);
            header('Content-type: '.Arquivo::getMimeType($path));
            header('Content-Length: '.filesize($path));
            echo $conteudo;
        }
    }

    public function anexoDelete(Request $request, $arquivo)
    {
        // Se esta apagando realmente um anexo_imovel
        $disco = Arquivo::nomeDisco($arquivo);
        $permitidos = [
            Arquivo::DISCO_ASSINATURA,
        ];
        if (in_array($disco, $permitidos) == false) {
            return response('', 404);
        }
        // Apagar
        $model = Arquivo::findByArquivo($arquivo);
        if ($model && $model->temporario) {
            Arquivo::apagar($arquivo);

            return response('', 200);
        } else {
            return response('Não foi possível apagar o anexo', 400);
        }
    }

    // anexo ou foto
    public function download(Request $request, $arquivo)
    {
        // Fazer a validacao (middleware) de download para anexos-cliente , anexos-ocorrencias, aqui se nescessario...
        $disco = Arquivo::nomeDisco($arquivo);
        $permitidos = [
            Arquivo::DISCO_ASSINATURA,
        ];
        if (in_array($disco, $permitidos) == false) {
            return response('', 404);
        }

        $url = Arquivo::buscaPath($arquivo);
        if ($url) {
            $model = Arquivo::findByArquivo($arquivo);

            return response()->download($url, $model->nome.$model->extensao);
        } else {
            return response('', 404);
        }
    }
}
