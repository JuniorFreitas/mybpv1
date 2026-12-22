<?php

namespace App\Http\Controllers;

use App\Application\Recrutamento\DTOs\GerarDescricaoVagaInput;
use App\Application\Recrutamento\UseCases\GerarDescricaoVagaAbertaUseCase;
use App\Domain\Recrutamento\Exceptions\IaVagaDesabilitadaException;
use App\Domain\Recrutamento\Exceptions\VagaNaoEncontradaException;
use App\Domain\Shared\Exceptions\TenantNaoResolvidoException;
use App\Infrastructure\Shared\Errors\MensagemErroSegura;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class AiController extends Controller
{
    public function gerarDescricaoVagaAberta(Request $request, GerarDescricaoVagaAbertaUseCase $useCase): JsonResponse
    {
        $this->authorize('cadastro_vagas_abertas');

        $dados = $request->validate([
            'vaga_id' => 'required|integer',
            'municipio_id' => 'nullable|integer',
            'titulo' => 'nullable|string|max:255',
        ]);

        try {
            $resultado = $useCase->executar(new GerarDescricaoVagaInput(
                vagaId: (int) $dados['vaga_id'],
                municipioId: filled($dados['municipio_id'] ?? null) ? (int) $dados['municipio_id'] : null,
                titulo: $dados['titulo'] ?? null,
            ));
        } catch (TenantNaoResolvidoException|IaVagaDesabilitadaException $exception) {
            return response()->json(['msg' => MensagemErroSegura::paraUsuario($exception)], 403);
        } catch (VagaNaoEncontradaException $exception) {
            return response()->json(['msg' => MensagemErroSegura::paraUsuario($exception)], 404);
        } catch (RuntimeException $exception) {
            [$status, $mensagem] = match (true) {
                str_contains($exception->getMessage(), 'não configurada') => [503, 'O gerador de descrição por IA não está configurado.'],
                str_contains($exception->getMessage(), 'limite de taxa') => [429, 'O gerador de descrição por IA atingiu o limite de uso do momento. Aguarde cerca de 1 minuto e tente novamente.'],
                default => [502, 'Não foi possível gerar a descrição agora. Tente novamente em instantes.'],
            };

            return response()->json(['msg' => $mensagem], $status);
        }

        return response()->json(['success' => true, 'data' => $resultado]);
    }
}
