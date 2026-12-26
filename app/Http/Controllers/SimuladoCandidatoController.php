<?php

namespace App\Http\Controllers;

use App\Models\Curriculo;
use App\Models\SimuladoCandidato;
use App\Models\SimuladoCandidatoResposta;
use App\Models\SimuladoVaga;
use App\Models\Sistema;
use App\Models\Vinculo;
use Illuminate\Http\Request;
use MasterTag\DataHora;

class SimuladoCandidatoController extends Controller
{
    /**
     * Chave da sessão do candidato que se autenticou (CPF + nascimento).
     * As rotas da prova só agem sobre o feedback gravado aqui (sem login, não confiamos em feedback_id do request).
     */
    private const SESSAO_PROVA = 'prova_candidato';

    public function index($empresa_id, $vagas_abertas_id, $simulado_id)
    {
        $simulado = SimuladoVaga::with('Simulado')
            ->whereSimuladoId($simulado_id)
            ->whereVagasAbertasId($vagas_abertas_id)
            ->whereEmpresaId($empresa_id)
            ->whereHas('Simulado', function ($q) {
                $q->whereAtivo(true);
            });

        if ($simulado->count() == 0) {
            abort(404);
        }
        $simulado = $simulado->first();
        return view('provas.index', compact('simulado', 'empresa_id', 'vagas_abertas_id'));
    }

    public function autenticar(Request $request)
    {
        $cpf = Sistema::transformCpfCnpj($request->cpf);

        $dataNascimento = Sistema::dataTransform($request->nascimento);
        if (!Sistema::validaCPF($cpf)) {
            return response()->json(['msg' => 'CPF inválido'], 400);
        }
        $candidato = Curriculo::whereCpf($cpf)
            ->whereNascimento((new DataHora($dataNascimento))->dataInsert())
            ->whereHas('FeedBack', function ($q) use ($request) {
                $q->whereEmpresaId($request->empresa_id);
                $q->whereVagasAbertasId($request->vagas_abertas_id);
            })->with(['FeedBack' => function ($q) use ($request) {
                $q->whereEmpresaId($request->empresa_id);
                $q->whereVagasAbertasId($request->vagas_abertas_id);
            }]);

        if ($candidato->count() == 0) {
            return response()->json(['msg' => 'Não foi possivel autenticar, CPF e/ou Data de Nascimento inválido!', 'autenticado' => false], 400);
        } else {
            $candidato = $candidato->first();

            // O feedback enviado ao navegador é o mesmo gravado na sessão: as rotas da prova só aceitam ele.
            $feedback = $candidato->FeedBack;
            if ($feedback) {
                $request->session()->put(self::SESSAO_PROVA, [
                    'feedback_id' => (int) $feedback->id,
                    'curriculo_id' => (int) $candidato->id,
                    'empresa_id' => (int) $request->empresa_id,
                    'vagas_abertas_id' => (int) $request->vagas_abertas_id,
                ]);
            }

            return response()->json(['curriculo' => $candidato, 'autenticado' => true]);
        }
    }

    public function getSimulado(Request $request)
    {
        $sessao = $this->exigeProvaCandidato($request);

        $simuladoCandidato = SimuladoCandidato::whereSimuladoVagaId($request->simulado_vaga_id)
            ->whereFeedbackId($sessao['feedback_id'])
            ->whereHas('SimuladoVaga', function ($q) use ($sessao) {
                $q->whereEmpresaId($sessao['empresa_id']);
                $q->whereVagasAbertasId($sessao['vagas_abertas_id']);
            })
            ->whereHas('SimuladoVaga.Simulado', function ($query) use ($request) {
                $query->whereId($request->simulado_id);
            });

        if ($simuladoCandidato->count() == 0) {
            // A vaga do simulado tem que ser da empresa/vaga autenticadas.
            $simuladoVaga = SimuladoVaga::whereId($request->simulado_vaga_id)
                ->whereEmpresaId($sessao['empresa_id'])
                ->whereVagasAbertasId($sessao['vagas_abertas_id'])
                ->firstOrFail();

            $simuladoCandidato->create([
                'simulado_vaga_id' => $simuladoVaga->id,
                'feedback_id' => $sessao['feedback_id'],
                'duracao_segundos' => $simuladoVaga->duracao,
                'empresa_id' => $sessao['empresa_id'],
                'finalizado' => false,
            ]);
        }

        $simuladoCandidato = $simuladoCandidato->first()->load('SimuladoVaga.Simulado.Perguntas.Respostas');
        return response()->json($simuladoCandidato, 200);

    }

    public function gravaTempo(Request $request)
    {
        $sessao = $this->exigeProvaCandidato($request);

        SimuladoCandidato::whereSimuladoVagaId($request->simulado_vaga_id)
            ->whereFeedbackId($sessao['feedback_id'])
            ->whereHas('SimuladoVaga', function ($q) use ($sessao) {
                $q->whereEmpresaId($sessao['empresa_id']);
                $q->whereVagasAbertasId($sessao['vagas_abertas_id']);
            })->firstOrFail()->update([
                'duracao_segundos' => $request->tempo
            ]);

        return response()->json([], 201);
    }

    public function responder(Request $request)
    {
        $sessao = $this->exigeProvaCandidato($request);

        $simuladoRespCandidato = SimuladoCandidatoResposta::whereFeedbackId($sessao['feedback_id'])
            ->whereSimuladoVagaId($request->simulado_vaga_id)
            ->whereSimuladoPerguntaId($request->simulado_pergunta_id);

        if ($simuladoRespCandidato->count() == 0) {
            SimuladoCandidatoResposta::create([
                'simulado_vaga_id' => $request->simulado_vaga_id,
                'feedback_id' => $sessao['feedback_id'],
                'simulado_pergunta_id' => $request->simulado_pergunta_id,
                'simulado_resposta_id' => $request->simulado_resposta_id,
            ]);
            return response()->json('', 201);
        } else {
            $simuladoRespCandidato->update(
                ['simulado_resposta_id' => $request->simulado_resposta_id]
            );
            return response()->json('', 201);
        }
    }

    public function finalizar(Request $request)
    {
        $sessao = $this->exigeProvaCandidato($request);
        $agora = (new DataHora())->dataHoraInsert();


        $simulado = SimuladoCandidato::whereSimuladoVagaId($request->simulado_vaga_id)
            ->whereFeedbackId($sessao['feedback_id'])
            ->firstOrFail();

        $respostaSimulado = SimuladoVaga::whereId($simulado->simulado_vaga_id)
            ->whereSimuladoId($request->simulado_id)->first()
            ->Perguntas->transform(function ($item) {
                $item->correto = null;
                foreach ($item->Respostas as $r) {
                    if ($r->correto) {
                        $item->correto = $r->id;
                    }
                }
                return $item;
            });


        $candidatoRespostaSimulado = SimuladoCandidatoResposta::whereSimuladoVagaId($request->simulado_vaga_id)
            ->whereFeedbackId($sessao['feedback_id'])->get();

        $acertos = 0;
        foreach ($respostaSimulado as $respSim) {
            foreach ($candidatoRespostaSimulado as $caResp) {
                if ($respSim->correto == $caResp->simulado_resposta_id) {
                    $acertos++;
                }
            }
        }

        $simulado->update([
            'duracao_segundos' => $request->tempo,
            'finalizado' => true,
            'data_finalizacao' => $agora,
            'acertos' => $acertos
        ]);


        return response()->json(['finalizado' => true, 'data_finalizacao' => (new DataHora($agora))->dataCompleta() . ' ' . (new DataHora($agora))->horaCompleta()], 201);
    }

    public function salvarVinculo(Request $request)
    {
        $sessao = $request->session()->get(self::SESSAO_PROVA);
        abort_unless(is_array($sessao) && !empty($sessao['feedback_id']), 403);

        // Vínculo sempre do feedback autenticado; o request não escolhe feedback.
        $dados = $request->only((new Vinculo())->getFillable());
        $dados['feedback_id'] = $sessao['feedback_id'];
        Vinculo::create($dados);
        return response()->json([], 201);
    }

    /**
     * Garante que a prova só age sobre o feedback validado na sessão do candidato.
     */
    private function exigeProvaCandidato(Request $request): array
    {
        $sessao = $request->session()->get(self::SESSAO_PROVA);

        abort_unless(
            is_array($sessao)
                && (int) $request->feedback_id > 0
                && (int) $sessao['feedback_id'] === (int) $request->feedback_id,
            403
        );

        return $sessao;
    }

}
