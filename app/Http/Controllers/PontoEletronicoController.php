<?php

namespace App\Http\Controllers;

use App\Application\Anexo\UseCases\ValidarAcessoAnexoUseCase;
use App\Application\PontoEletronico\DTOs\RegistrarBatidaPontoInput;
use App\Application\PontoEletronico\UseCases\ConsultarPeriodoPontoUseCase;
use App\Application\PontoEletronico\UseCases\RegistrarBatidaPontoUseCase;
use App\Domain\Anexo\Exceptions\AnexoNaoAutorizadoException;
use App\Domain\Anexo\Exceptions\NomeArquivoInvalidoException;
use App\Domain\PontoEletronico\Exceptions\CoordenadasPontoInvalidasException;
use App\Domain\PontoEletronico\Exceptions\EscalaPontoNaoVinculadaException;
use App\Domain\PontoEletronico\Exceptions\FotoPontoInvalidaException;
use App\Domain\PontoEletronico\Exceptions\PeriodoPontoNaoAutorizadoException;
use App\Domain\Shared\Contracts\TenantContext;
use App\Domain\Shared\Exceptions\TenantNaoResolvidoException;
use App\Http\Requests\Ponto\StorePontoEletronicoRequest;
use App\Infrastructure\Shared\Errors\MensagemErroSegura;
use App\Models\Arquivo;
use App\Models\PeriodoPontoEletronico;
use App\Models\PontoEletronico;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use MasterTag\DataHora;

class PontoEletronicoController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        return view('g.controle-ponto.ponto-eletronico.index');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  Request  $request
     * @return Response
     */
    public function store(StorePontoEletronicoRequest $request)
    {
        $usuario = auth()->user();

        if (! $usuario) {
            return response()->json(['msg' => 'Usuário não autenticado.'], 403);
        }

        $jornada = null;
        if (isset($usuario->EscalasFuncionario[0])) {
            $jornada = PontoEletronico::getJornadaAtual($usuario->EscalasFuncionario[0]->id);
        }

        $hoje = new DataHora;
        $config = $usuario->ConfigEmpresa;

        $input = new RegistrarBatidaPontoInput(
            funcionarioId: (int) $usuario->id,
            jornadaId: $jornada?->id !== null ? (int) $jornada->id : null,
            ocorrenciaId: $jornada?->ocorrencia_id !== null ? (int) $jornada->ocorrencia_id : null,
            duracaoJornadaMinutos: $jornada ? (int) $jornada->getTotalMinutos() : 0,
            configEmpresa: [
                'tipo_frequencia' => $config?->tipo_frequencia,
                'tempo_limite_falta' => $config?->tempo_limite_falta !== null ? (int) $config->tempo_limite_falta : null,
                'tempo_limite_saida' => $config?->tempo_limite_saida !== null ? (int) $config->tempo_limite_saida : null,
                'limite_tolerancia' => $config?->limite_tolerancia !== null ? (int) $config->limite_tolerancia : null,
            ],
            fotoDataUri: (string) $request->input('foto', ''),
            latitude: $request->input('lat'),
            longitude: $request->input('long'),
            dataIso: $hoje->dataInsert(),
            dataHoraIso: $hoje->dataHoraInsert(),
        );

        try {
            app(RegistrarBatidaPontoUseCase::class)->executar($input);

            $tenantId = app(TenantContext::class)->tenantIdAtual()->valor();
            $inicio = new DataHora($hoje->dataCompleta().' 00:00:00');
            $fim = new DataHora($hoje->dataCompleta().' 23:59:59');
            $consulta = PontoEletronico::withoutGlobalScopes()
                ->where('empresa_id', $tenantId)
                ->where('funcionario_id', (int) $usuario->id)
                ->whereBetween('created_at', [$inicio->dataHoraInsert(), $fim->dataHoraInsert()])
                ->orderBy('created_at')
                ->with('Periodos:id,ponto_id,entrada,saida')
                ->get();

            $minutosTrabalhados = 0;
            foreach ($consulta as $pontoItem) {
                $minutosTrabalhados += intval($pontoItem->Periodos()->sum('minutos'));
            }

            return response()->json([
                'registrosHoje' => $consulta,
                'duracao' => $jornada ? PontoEletronico::duracaoJornada($jornada) : null,
                'minutos_trabalhados' => $minutosTrabalhados,
            ], 200);
        } catch (TenantNaoResolvidoException $e) {
            return response()->json(['msg' => MensagemErroSegura::paraUsuario($e)], 403);
        } catch (EscalaPontoNaoVinculadaException $e) {
            return response()->json(['msg' => MensagemErroSegura::paraUsuario($e)], 400);
        } catch (FotoPontoInvalidaException|CoordenadasPontoInvalidasException $e) {
            return response()->json(['msg' => MensagemErroSegura::paraUsuario($e)], 422);
        } catch (\Throwable) {
            \Log::error('Falha ao registrar ponto eletrônico', [
                'usuario_id' => (int) $usuario->id,
            ]);

            return response()->json(['msg' => 'Houve um erro ao registrar o ponto.'], 500);
        }
    }

    public function showPeriodo(PontoEletronico $ponto, PeriodoPontoEletronico $periodo)
    {
        try {
            $autorizado = app(ConsultarPeriodoPontoUseCase::class)->executar(
                (int) $ponto->id,
                (int) $periodo->id,
            );
        } catch (TenantNaoResolvidoException|PeriodoPontoNaoAutorizadoException) {
            return response([], 403);
        }

        $periodo->load(['FotoEntrada', 'FotoSaida']);
        $periodo->justificativa = $autorizado->justificativa();

        return response($periodo, 200);
    }

    public function atualizarHistorico(Request $request)
    {
        $inicio = new DataHora($request->data.' 00:00:00');
        $fim = new DataHora($inicio->dataCompleta().' 23:59:59');
        $usuario = auth()->user();
        $jornada = null;
        if (isset($usuario->EscalasFuncionario[0])) {
            $jornada = PontoEletronico::getJornadaAtual($usuario->EscalasFuncionario[0]->id, $inicio->dataInsert());
        }
        $historicos = PontoEletronico::whereFuncionarioId(auth()->id())
            ->whereBetween('created_at', [$inicio->dataHoraInsert(), $fim->dataHoraInsert()])
            ->orderBy('created_at')
            ->with(['Periodos:id,ponto_id,entrada,saida',
                'Jornada.Ocorrencia' => function ($q) {
                    return $q->withoutGlobalScopes();
                }, 'Ocorrencia'])
            ->get();

        $minutosTrabalhados = 0;
        foreach ($historicos as $ponto) {
            $minutosTrabalhados += intval($ponto->Periodos()->sum('minutos'));
        }

        return response()->json([
            'historicos' => $historicos,
            'duracao' => $jornada ? PontoEletronico::duracaoJornada($jornada) : null,
            'minutos_trabalhados' => $minutosTrabalhados,
        ]);
    }

    public function init(Request $request)
    {
        $usuario = auth()->user();
        $usuario->load('EscalasFuncionario.Jornadas',
            // 'EscalasFuncionario.Jornadas.Periodos',
        );

        $userEscala = $usuario->EscalasFuncionario[0] ?? null;
        $periodos = null;
        $jornada = null;
        if (! is_null($userEscala)) {
            $jornada = PontoEletronico::getJornadaAtual($userEscala->id);
            $periodos = $jornada->periodos;
        }
        $hoje = new DataHora;

        $inicio = new DataHora($hoje->dataCompleta().' 00:00:00');
        $fim = new DataHora($hoje->dataCompleta().' 23:59:59');
        $registrosHoje = PontoEletronico::whereFuncionarioId(auth()->id())
            ->whereBetween('created_at', [$inicio->dataHoraInsert(), $fim->dataHoraInsert()])
            ->orderBy('created_at')
            ->with('Periodos:id,ponto_id,entrada,saida')
            ->get();

        $minutosTrabalhados = 0;
        foreach ($registrosHoje as $ponto) {
            $minutosTrabalhados += intval($ponto->Periodos()->sum('minutos'));
        }

        return response()->json([
            'lista_perimetros' => $usuario->PerimetrosFuncionario,
            'lista_escalas' => $userEscala,
            'periodos' => $periodos,
            'duracao' => $jornada ? PontoEletronico::duracaoJornada($jornada) : null,
            'registros' => $registrosHoje,
            'minutos_trabalhados' => $minutosTrabalhados,
            'agora' => $hoje->dataHoraInsert(),
        ]);
    }

    public function fotoShow(Request $request, $arquivo)
    {
        try {
            $tenantId = app(TenantContext::class)->tenantIdAtual();
            $arquivoSeguro = app(ValidarAcessoAnexoUseCase::class)->handle(
                (string) $arquivo,
                Arquivo::DISCO_PONTO_ELETRONICO,
                $tenantId,
            );
        } catch (TenantNaoResolvidoException|AnexoNaoAutorizadoException|NomeArquivoInvalidoException|\InvalidArgumentException) {
            return response('', 404);
        }

        if (! \Storage::disk(Arquivo::DISCO_PONTO_ELETRONICO)->exists($arquivoSeguro->valor())) {
            return response('', 404);
        }

        return \Storage::disk(Arquivo::DISCO_PONTO_ELETRONICO)->response($arquivoSeguro->valor());
    }
}
