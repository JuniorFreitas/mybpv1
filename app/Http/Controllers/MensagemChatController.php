<?php

namespace App\Http\Controllers;

use App\Events\Chat\MensagemChatEvent;
use App\Http\Requests\Operacional\StoreMensagemChatRequest;
use App\Infrastructure\Shared\Errors\MensagemErroSegura;
use App\Models\MensagemChat;
use App\Models\User;
use Event;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use MasterTag\DataHora;

class MensagemChatController extends Controller
{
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
    public function store(StoreMensagemChatRequest $request, User $empresa)
    {
        try {
            \DB::beginTransaction();

            $dados = $request->only(['para_id', 'grupo_id', 'mensagem']);
            $dados['tipo'] = MensagemChat::TIPO_TEXT;

            $mensagem = MensagemChat::create($dados);
            $mensagem->load('De', 'Para');
            \DB::commit();

            Event::dispatch(new MensagemChatEvent($mensagem, MensagemChatEvent::INSERT));

            return response()->json($mensagem, 201);

        } catch (\Exception $e) {
            \DB::rollBack();

            return response()->json(['msg' => MensagemErroSegura::paraUsuario($e)], 400);
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @return Response
     */
    public function update(Request $request, MensagemChat $mensagemChat)
    {
        //
    }

    public function visualizarMensagem(Request $request, User $empresa)
    {
        $request->validate(['lista' => ['required', 'array']]);

        $agora = new DataHora;
        if (MensagemChat::whereIn('id', $request->input('lista'))
            ->whereParaId(auth()->id())->count() == count($request->input('lista'))) {

            \DB::beginTransaction();
            MensagemChat::whereIn('id', $request->input('lista'))
                ->wherePara_id(auth()->id())
                ->update([
                    'datahora_visto' => $agora->dataHoraInsert(),
                    'visto' => true,
                ]);

            \DB::commit();
            $lista = MensagemChat::whereIn('id', $request->input('lista'))->whereParaId(auth()->id())->get();

            Event::dispatch(new MensagemChatEvent($lista, MensagemChatEvent::VISTO));

            return response()->json(['mensagens' => $lista], 200);

        }

    }

    public function carregarMaisMensagens(Request $request, User $empresa)
    {
        $request->validate(['contato_id' => ['required', 'integer'], 'ultimo_id' => ['required', 'integer']]);
        // sleep(2);
        $mensagens = collect();
        $busca = MensagemChat::whereDeId(auth()->id())->whereParaId($request->contato_id)->orderByDesc('created_at')
            ->where('id', '<', $request->input('ultimo_id'))
            ->take(5)->get();

        $mensagens = $mensagens->concat($busca);

        $busca = MensagemChat::whereDeId($request->contato_id)->whereParaId(auth()->id())->orderByDesc('created_at')
            ->where('id', '<', $request->input('ultimo_id'))
            ->take(5)->get();
        $mensagens = $mensagens->concat($busca);

        return response()->json([
            'mensagens' => $mensagens,
        ], 200);

    }
}
