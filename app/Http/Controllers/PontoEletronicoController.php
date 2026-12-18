<?php

namespace App\Http\Controllers;

use App\Http\Requests\Ponto\StorePontoEletronicoRequest;
use App\Models\Arquivo;
use App\Models\PeriodoPontoEletronico;
use App\Models\PontoEletronico;
use Illuminate\Http\Request;
use MasterTag\DataHora;

class PontoEletronicoController extends Controller {
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index() {
        return view('g.controle-ponto.ponto-eletronico.index');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create() {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function store(StorePontoEletronicoRequest $request) {

            try {
                // verificar tambem inicio da primeiro periodos e o fim da ultimo periodo
                \DB::beginTransaction();
                $usuario = auth()->user();
                $jornada = null;
                if (isset($usuario->EscalasFuncionario[0])) {
                    $jornada = PontoEletronico::getJornadaAtual($usuario->EscalasFuncionario[0]->id);
                    $periodos = $jornada->periodos;
                }
                if($jornada==null){
                    return response()->json(['msg' => 'Nenhuma escala de trabalhado vinculada ao funcionário'], 400);
                }

                $hoje = new DataHora();
                $foto = (string) $request->foto;
                if (!preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,(.+)$/s', $foto, $matches)) {
                    return response()->json(['msg' => 'Formato de imagem inválido. Permitidos: JPG, PNG ou WEBP.'], 422);
                }

                $image_type = strtolower($matches[1]) === 'jpeg' ? 'jpg' : strtolower($matches[1]);
                $image_base64 = base64_decode($matches[2], true);
                if ($image_base64 === false || strlen($image_base64) === 0 || strlen($image_base64) > 5 * 1024 * 1024) {
                    return response()->json(['msg' => 'Imagem inválida ou acima do limite permitido.'], 422);
                }

                $finfo = new \finfo(FILEINFO_MIME_TYPE);
                $mimeReal = (string) $finfo->buffer($image_base64);
                if (!in_array($mimeReal, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                    return response()->json(['msg' => 'Conteúdo da imagem inválido.'], 422);
                }

                $nome = \Str::random(40) . ".$image_type";
                \Storage::disk(Arquivo::DISCO_PONTO_ELETRONICO)->put($nome, $image_base64);
                $ponto = PontoEletronico::periodoAberto($hoje->dataInsert()); // pegar o ponto com periodo ainda aberto
                if(!$ponto){
                    // se nao tem ponto aberto, verificar se tem pelo menos alum ponto aberto hoje
                    $ponto = PontoEletronico::whereDate('created_at',$hoje->dataInsert())
                        ->whereFuncionarioId($usuario->id)->first();
                }
                $arquivo=null;
                if($ponto){
                    $arquivo = Arquivo::create([
                        'quem_enviou' => auth()->id(),
                        'nome' => 'controle_ponto_id_'.$ponto->id,
                        'imagem' => true,
                        'layout' => 'retrato',
                        'disco' => Arquivo::DISCO_PONTO_ELETRONICO,
                        'extensao' => ".$image_type",
                        'file' => $nome,
                        'thumb' => $nome,
                        'bytes' => \Storage::disk(Arquivo::DISCO_PONTO_ELETRONICO)->size($nome),
                        'temporario' => false,
                        'chave' => null,
                    ]);
                    $periodo = $ponto->PeriodosEmAberto()->first();
                    if($periodo){
                        $periodo->autenticacao_saida = \Str::random(40);
                        $periodo->saida = $hoje->dataHoraInsert();
                        $periodo->facial_saida = false;
                        $periodo->lat_saida = $request->lat;
                        $periodo->long_saida = $request->long;
                        $periodo->minutos = DataHora::diferencaMinutos($periodo->entrada, $periodo->saida);

                        $periodo->arquivo_id_saida = $arquivo->id;
                        $periodo->save();

                        // atualizando as duracoes realizadas na saida
                        $ponto->recalcularDuracoes();
                    }else{
                        $periodo = $ponto->Periodos()->create([
                            //'autenticacao_entrada'=>\Str::random(40),
                            'entrada'=>$hoje->dataHoraInsert(),
                            'facial_entrada'=>false,
                            'arquivo_id_entrada'=>$arquivo->id,
                            'lat_entrada'=>$request->lat,
                            'long_entrada'=>$request->long,
                            'minutos'=>0,
                        ]);
                        $periodo->autenticacao_entrada = \Str::random(40);
                        $periodo->save();
                    }

                }else{
                    $config = $usuario->ConfigEmpresa;
                    $ponto = new PontoEletronico();
                    $ponto->jornada_id = $jornada->id;
                    $ponto->ocorrencia_id = $jornada->ocorrencia_id;

                    $ponto->tipo_frequencia = $config->tipo_frequencia;
                    $ponto->tempo_limite_falta = $config->tempo_limite_falta;
                    $ponto->tempo_limite_saida = $config->tempo_limite_saida;
                    $ponto->limite_tolerancia = $config->limite_tolerancia;
                    $ponto->verificado = false;
                    $ponto->duracao = $jornada->getTotalMinutos();

                    $ponto->save();

                    $arquivo = Arquivo::create([
                        'quem_enviou' => auth()->id(),
                        'nome' => 'controle_ponto_id_'.$ponto->id,
                        'imagem' => true,
                        'disco' => Arquivo::DISCO_PONTO_ELETRONICO,
                        'layout' => 'retrato',
                        'extensao' => ".$image_type",
                        'file' => $nome,
                        'thumb' => $nome,
                        'bytes' => \Storage::disk(Arquivo::DISCO_PONTO_ELETRONICO)->size($nome),
                        'temporario' => false,
                        'chave' => null,
                    ]);

                    $periodo = $ponto->Periodos()->create([
                        //'autenticacao_entrada'=>\Str::random(40),
                        'entrada'=>$hoje->dataHoraInsert(),
                        'facial_entrada'=>false,
                        'arquivo_id_entrada'=>$arquivo->id,
                        'lat_entrada'=>$request->lat,
                        'long_entrada'=>$request->long,
                        'minutos'=>0,
                    ]);
                    $periodo->autenticacao_entrada = \Str::random(40);
                    $periodo->save();


                }
                \DB::commit();

                $inicio = new DataHora($hoje->dataCompleta() . ' 00:00:00');
                $fim = new DataHora($hoje->dataCompleta() . ' 23:59:59');
                $consulta = PontoEletronico::whereFuncionarioId(auth()->id())
                    ->whereBetween('created_at', [$inicio->dataHoraInsert(), $fim->dataHoraInsert()])
                    ->orderBy('created_at')
                    ->with('Periodos:id,ponto_id,entrada,saida')
                    ->get();
                $minutosTrabalhados = 0;
                foreach ($consulta as $ponto){
                    $minutosTrabalhados += intval($ponto->Periodos()->sum('minutos'));
                }

                return response()->json([
                    'registrosHoje' => $consulta,
                    'duracao' => $jornada ? PontoEletronico::duracaoJornada($jornada):null,
                    'minutos_trabalhados' => $minutosTrabalhados
                ], 200);

            } catch (\Exception $exception) {
                \DB::rollBack();
                if (isset($arquivo)) {
                    $arquivo->excluir();
                }else{
                    \Storage::disk(Arquivo::DISCO_PONTO_ELETRONICO)->delete($nome);
                }


                return response()->json(['msg' => $exception->getMessage()], 500);
            }
    }

    /**
     * Display the specified resource.
     *
     * @param \App\Models\Models\PontoEletronico $pontoEletronico
     * @return \Illuminate\Http\Response
     */
    public function show(PontoEletronico $ponto) {

    }

    public function showPeriodo(PontoEletronico $ponto,PeriodoPontoEletronico $periodo){
        if($ponto->funcionario_id == auth()->id()){
            $periodo->load(['FotoEntrada','FotoSaida']);
            $periodo->justificativa = $ponto->justificativa;
            return response($periodo,200);
        }else{
            return response([],403);
        }
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param \App\Models\Models\PontoEletronico $pontoEletronico
     * @return \Illuminate\Http\Response
     */
    public function edit(PontoEletronico $pontoEletronico) {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @param \App\Models\Models\PontoEletronico $pontoEletronico
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, PontoEletronico $pontoEletronico) {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param \App\Models\Models\PontoEletronico $pontoEletronico
     * @return \Illuminate\Http\Response
     */
    public function destroy(PontoEletronico $pontoEletronico) {
        //
    }

    public function atualizarHistorico(Request $request) {
        $inicio = new DataHora($request->data . ' 00:00:00');
        $fim = new DataHora($inicio->dataCompleta() . ' 23:59:59');
        $usuario = auth()->user();
        $jornada = null;
        if (isset($usuario->EscalasFuncionario[0])) {
            $jornada = PontoEletronico::getJornadaAtual($usuario->EscalasFuncionario[0]->id,$inicio->dataInsert());
        }
        $historicos = PontoEletronico::whereFuncionarioId(auth()->id())
            ->whereBetween('created_at', [$inicio->dataHoraInsert(), $fim->dataHoraInsert()])
            ->orderBy('created_at')
            ->with(['Periodos:id,ponto_id,entrada,saida',
                'Jornada.Ocorrencia'=> function($q){
                    return $q->withoutGlobalScopes();
                }
                ,'Ocorrencia'])
            ->get();

        $minutosTrabalhados = 0;
        foreach ($historicos as $ponto){
            $minutosTrabalhados += intval($ponto->Periodos()->sum('minutos'));
        }
        return response()->json([
            'historicos' => $historicos,
            'duracao' => $jornada ? PontoEletronico::duracaoJornada($jornada):null,
            'minutos_trabalhados' => $minutosTrabalhados,
        ]);
    }

    public function init(Request $request) {
        $usuario = auth()->user();
        $usuario->load('EscalasFuncionario.Jornadas',
        //'EscalasFuncionario.Jornadas.Periodos',
        );

        $userEscala = $usuario->EscalasFuncionario[0] ?? null;
        $periodos =  null;
        $jornada = null;
        if (!is_null($userEscala)) {
            $jornada = PontoEletronico::getJornadaAtual($userEscala->id);
            $periodos = $jornada->periodos;
        }
        $hoje = new DataHora();

        $inicio = new DataHora($hoje->dataCompleta() . ' 00:00:00');
        $fim = new DataHora($hoje->dataCompleta() . ' 23:59:59');
        $registrosHoje = PontoEletronico::whereFuncionarioId(auth()->id())
            ->whereBetween('created_at', [$inicio->dataHoraInsert(), $fim->dataHoraInsert()])
            ->orderBy('created_at')
            ->with('Periodos:id,ponto_id,entrada,saida')
            ->get();

        $minutosTrabalhados = 0;
        foreach ($registrosHoje as $ponto){
            $minutosTrabalhados += intval($ponto->Periodos()->sum('minutos'));
        }

        return response()->json([
            'lista_perimetros' => $usuario->PerimetrosFuncionario,
            'lista_escalas' => $userEscala,
            'periodos' => $periodos,
            'duracao' => $jornada ? PontoEletronico::duracaoJornada($jornada):null,
            'registros' => $registrosHoje,
            'minutos_trabalhados' => $minutosTrabalhados,
            'agora' => $hoje->dataHoraInsert(),
        ]);
    }

    public function fotoShow(Request $request, $arquivo)
    {
        $arquivoLimpo = Arquivo::sanitizarPathStorage($arquivo);
        $model = Arquivo::where('disco', Arquivo::DISCO_PONTO_ELETRONICO)
            ->where(function ($q) use ($arquivoLimpo) {
                $q->where('file', $arquivoLimpo)->orWhere('thumb', $arquivoLimpo);
            })
            ->first();

        if (!$model || !auth()->check() || !$model->pertenceAEmpresa((int) auth()->user()->empresa_id)) {
            return response('', 404);
        }

        if (!\Storage::disk(Arquivo::DISCO_PONTO_ELETRONICO)->exists($arquivoLimpo)) {
            return response('', 404);
        }

        return \Storage::disk(Arquivo::DISCO_PONTO_ELETRONICO)->response($arquivoLimpo);
    }
}
