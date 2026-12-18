<?php

namespace App\Http\Controllers;

use App\Http\Requests\Afastamento\StoreAfastamentoRequest;
use App\Http\Requests\Afastamento\UpdateAfastamentoRequest;
use App\Models\Afastamento;
use App\Models\Arquivo;
use App\Models\FeedbackCurriculo;
use DB;
use Illuminate\Http\Request;
use MasterTag\DataHora;

class AfastamentoController extends Controller
{
    public function store(StoreAfastamentoRequest $request)
    {
        $dados = $request->validated();

        try {
            DB::beginTransaction();//
            foreach ($dados['afastamento'] as $afastamento) {
                if (isset($afastamento['novo'])) {
                    $this->salvarNovoAfastamento($afastamento);
                }
            }
            DB::commit();
            return response()->json([]);
        } catch (\Exception $e) {
            DB::rollback();
            $msg = "error CADASTRO DE AFASTAMENTO HISTORICO:  {$e->getMessage()} , {$e->getCode()}, {$e->getLine()} | Usuario: " . auth()->user()->nome;
            \Log::debug($msg);
            return response()->json(['msg' => $msg], 400);
        }
    }

    /**
     * Edita afastamentos já cadastrados (itens com id) e cria os novos (sem id) enviados
     * no mesmo PUT. O id precisa pertencer ao histórico informado, senão retorna 404.
     */
    public function update(UpdateAfastamentoRequest $request, FeedbackCurriculo $feedback)
    {
        $dados = $request->validated();

        $idsEditados = collect($dados['afastamento'])
            ->pluck('id')
            ->filter(fn ($id) => $id !== null)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $existentes = $feedback->Afastamentos()
            ->whereIn('id', $idsEditados)
            ->get()
            ->keyBy('id');

        if ($existentes->count() !== $idsEditados->count()) {
            return response()->json(['msg' => 'Afastamento não encontrado neste histórico.'], 404);
        }

        try {
            DB::beginTransaction();
            foreach ($dados['afastamento'] as $item) {
                if (isset($item['id'])) {
                    $this->atualizarAfastamento($existentes[(int) $item['id']], $item);
                } else {
                    $item['feedback_id'] = $feedback->id;
                    $this->salvarNovoAfastamento($item);
                }
            }
            DB::commit();
            // O front (Afastamento.vue) só limpa o loading e recarrega a lista quando recebe 201.
            return response()->json([], 201);
        } catch (\Exception $e) {
            DB::rollback();
            $msg = "error ATUALIZACAO DE AFASTAMENTO HISTORICO:  {$e->getMessage()} , {$e->getCode()}, {$e->getLine()} | Usuario: " . auth()->user()->nome;
            \Log::debug($msg);
            return response()->json(['msg' => $msg], 400);
        }
    }

    private function atualizarAfastamento(Afastamento $afastamento, array $item): void
    {
        $afastamento->fill([
            'motivo' => $item['motivo'],
            'observacao' => $item['observacao'] ?? null,
            'periodo' => $item['periodo'],
        ])->save();
    }

    private function salvarNovoAfastamento(array $afastamento): void
    {
        $afastamentoAdm = Afastamento::create($afastamento);
        foreach ($afastamento['anexosDel'] ?? [] as $id_anexo) {
            $arquivo = Arquivo::find($id_anexo);
            if ($arquivo) {
                $arquivo->excluir();
            }
        }
        foreach ($afastamento['anexos'] ?? [] as $index => $anexo) {
            $arquivo = Arquivo::whereChave($anexo['chave'])->whereId($anexo['id'])->first();
            if ($arquivo) {
                $arquivo->temporario = false;
                $arquivo->chave = '';
                $arquivo->save();
                $afastamentoAdm->Anexos()->attach($arquivo->id);
            }
        }
    }

    public function show(FeedbackCurriculo $feedback)
    {
        $feedback->load(['Afastamentos' => function($query){
            $query->with('Anexos')->orderBy('id', 'desc');
        }]);
        $feedback->hoje = (new DataHora())->dataCompleta();
        return $feedback;
    }

    // Anexos-------------------------------------------------
    public function uploadAnexos(Request $request)
    {
        return Arquivo::uploadAnexos($request, Arquivo::MIMEAPENASIMAGENSPDF, Arquivo::DISCO_AFASTAMENTO);
    }

    public function anexoShow(Request $request, $arquivo)
    {
        return Arquivo::anexoShow(Arquivo::DISCO_AFASTAMENTO, $arquivo);
    }

    public function anexoDelete(Request $request, $arquivo)
    {
        return Arquivo::anexoDelete(Arquivo::DISCO_AFASTAMENTO, $arquivo);
    }

    //anexo ou foto
    public function download(Request $request, $arquivo)
    {
        return Arquivo::anexoDownload(Arquivo::DISCO_AFASTAMENTO, $arquivo);
    }
}
