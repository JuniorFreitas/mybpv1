<?php

declare(strict_types=1);

namespace App\Http\Controllers\Concerns;

use App\Application\Movimentacao\DTOs\AprovacaoExtraStatusOutput;
use App\Application\Movimentacao\DTOs\AprovarEmLoteInput;
use App\Application\Movimentacao\DTOs\RegistrarAprovacaoExtraInput;
use App\Application\Movimentacao\UseCases\AprovarMovimentacoesEmLoteUseCase;
use App\Application\Movimentacao\UseCases\ConsultarStatusAprovacaoExtraUseCase;
use App\Application\Movimentacao\UseCases\RegistrarAprovacaoExtraUseCase;
use App\Domain\Movimentacao\Enums\TipoMovimentacao;
use App\Domain\Movimentacao\Exceptions\AprovacaoExtraNaoConfiguradaException;
use App\Domain\Movimentacao\Exceptions\AprovadorNaoAutorizadoException;
use App\Domain\Movimentacao\Exceptions\SolicitacaoMovimentacaoNaoEncontradaException;
use App\Domain\Movimentacao\Exceptions\StatusAprovacaoInvalidoException;
use App\Domain\Shared\Contracts\TenantContext;
use App\Domain\Shared\Exceptions\TenantNaoResolvidoException;
use App\Helpers\RHHelper;
use App\Infrastructure\Shared\Errors\MensagemErroSegura;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Orquestração fina compartilhada para aprovação em lote e aprovação extra
 * dos módulos de Movimentação.
 */
trait ExecutaAprovacaoMovimentacao
{
    /**
     * @param  (callable(int, ?string, object): ?string)|null  $resolverObservacao
     */
    protected function executarAprovacaoEmLote(
        Request $request,
        TipoMovimentacao $tipo,
        ?callable $resolverObservacao = null,
    ): JsonResponse {
        // Onde vale a regra do gestor escolhido (D-020), o RH aprova sem ter a permissão de gestor.
        if (! ($tipo->exigeGestorEscolhido() && RHHelper::ehUsuarioRH(auth()->user()))) {
            $this->authorize('privilegio_aprovar_por_gestor');
        }

        return $this->executarAcaoMovimentacao("movimentacao.{$tipo->value}.lote", function () use ($request, $tipo, $resolverObservacao): JsonResponse {
            /** @var TenantContext $tenantContext */
            $tenantContext = app(TenantContext::class);
            /** @var AprovarMovimentacoesEmLoteUseCase $useCase */
            $useCase = app(AprovarMovimentacoesEmLoteUseCase::class);

            $selecionados = $request->input('selecionados', []);
            $usuario = auth()->user();
            $useCase->handle(new AprovarEmLoteInput(
                tenantId: $tenantContext->tenantIdAtual(),
                tipo: $tipo,
                aprovadorId: (int) ($tenantContext->usuarioIdAtual() ?? 0),
                status: $this->textoOpcional($request->input('status_aprovacao')),
                observacao: $this->textoOpcional($request->input('obs_aprovacao')),
                selecionados: is_array($selecionados) ? $selecionados : [],
                aprovadorEhRh: RHHelper::ehUsuarioRH($usuario),
                aprovadorPodeAprovarPorGestor: $usuario->can('privilegio_aprovar_por_gestor'),
            ), $resolverObservacao);

            return response()->json([], 201);
        });
    }

    /**
     * @param  array<string, mixed>  $respostaSucesso
     */
    protected function executarAprovacaoExtra(
        Request $request,
        TipoMovimentacao $tipo,
        int $solicitacaoId,
        callable $aoConcluir,
        array $respostaSucesso = [],
        int $statusSucesso = 201,
    ): JsonResponse {
        return $this->executarAcaoMovimentacao("movimentacao.{$tipo->value}.extra", function () use (
            $request,
            $tipo,
            $solicitacaoId,
            $aoConcluir,
            $respostaSucesso,
            $statusSucesso,
        ): JsonResponse {
            /** @var TenantContext $tenantContext */
            $tenantContext = app(TenantContext::class);
            /** @var RegistrarAprovacaoExtraUseCase $useCase */
            $useCase = app(RegistrarAprovacaoExtraUseCase::class);

            $useCase->handle(new RegistrarAprovacaoExtraInput(
                tenantId: $tenantContext->tenantIdAtual(),
                tipo: $tipo,
                solicitacaoId: $solicitacaoId,
                aprovadorId: (int) ($tenantContext->usuarioIdAtual() ?? 0),
                status: $this->textoOpcional($request->input('status_aprovacao_extra')),
                observacao: $this->textoOpcional($request->input('obs_aprovacao_extra')),
            ));

            $aoConcluir();

            return response()->json($respostaSucesso, $statusSucesso);
        });
    }

    protected function consultarStatusAprovacaoExtra(TipoMovimentacao $tipo): AprovacaoExtraStatusOutput
    {
        /** @var TenantContext $tenantContext */
        $tenantContext = app(TenantContext::class);
        /** @var ConsultarStatusAprovacaoExtraUseCase $useCase */
        $useCase = app(ConsultarStatusAprovacaoExtraUseCase::class);

        return $useCase->handle(
            $tenantContext->tenantIdAtual(),
            $tipo,
            $tenantContext->usuarioIdAtual(),
        );
    }

    /**
     * @param  callable(): JsonResponse  $callback
     */
    private function executarAcaoMovimentacao(string $acao, callable $callback): JsonResponse
    {
        try {
            return $callback();
        } catch (StatusAprovacaoInvalidoException $e) {
            return response()->json(['msg' => MensagemErroSegura::paraUsuario($e)], 422);
        } catch (AprovacaoExtraNaoConfiguradaException $e) {
            return response()->json(['msg' => MensagemErroSegura::paraUsuario($e)], 400);
        } catch (AprovadorNaoAutorizadoException|TenantNaoResolvidoException $e) {
            return response()->json(['msg' => MensagemErroSegura::paraUsuario($e)], 403);
        } catch (SolicitacaoMovimentacaoNaoEncontradaException $e) {
            return response()->json(['msg' => MensagemErroSegura::paraUsuario($e)], 404);
        } catch (Throwable $e) {
            Log::error('Erro ao executar aprovação de movimentação.', [
                'acao' => $acao,
                'exception' => $e->getMessage(),
            ]);

            return response()->json(['msg' => 'Houve um erro por favor tente novamente!'], 400);
        }
    }

    private function textoOpcional(mixed $valor): ?string
    {
        if ($valor === null) {
            return null;
        }

        return is_scalar($valor) ? (string) $valor : null;
    }
}
