<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\Afastamento\DTOs\CadastrarAfastamentosInput;
use App\Application\Afastamento\DTOs\ItemAfastamentoInput;
use App\Application\Afastamento\DTOs\SincronizarAfastamentosInput;
use App\Application\Afastamento\UseCases\CadastrarAfastamentosUseCase;
use App\Application\Afastamento\UseCases\ConsultarAfastamentosHistoricoUseCase;
use App\Application\Afastamento\UseCases\SincronizarAfastamentosUseCase;
use App\Application\Afastamento\UseCases\ValidarAcessoAnexoAfastamentoUseCase;
use App\Domain\Afastamento\Exceptions\AfastamentoNaoEncontradoException;
use App\Domain\Afastamento\Exceptions\AnexoAfastamentoNaoAutorizadoException;
use App\Domain\Afastamento\Exceptions\HistoricoAfastamentoNaoEncontradoException;
use App\Domain\Afastamento\Exceptions\MotivoAfastamentoInvalidoException;
use App\Domain\Afastamento\Exceptions\PeriodoAfastamentoInvalidoException;
use App\Domain\Shared\Contracts\TenantContext;
use App\Domain\Shared\Exceptions\TenantNaoResolvidoException;
use App\Http\Requests\Afastamento\StoreAfastamentoRequest;
use App\Http\Requests\Afastamento\UpdateAfastamentoRequest;
use App\Infrastructure\Shared\Errors\MensagemErroSegura;
use App\Models\Arquivo;
use App\Models\FeedbackCurriculo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class AfastamentoController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly CadastrarAfastamentosUseCase $cadastrarAfastamentos,
        private readonly SincronizarAfastamentosUseCase $sincronizarAfastamentos,
        private readonly ConsultarAfastamentosHistoricoUseCase $consultarHistorico,
        private readonly ValidarAcessoAnexoAfastamentoUseCase $validarAcessoAnexo,
    ) {}

    public function store(StoreAfastamentoRequest $request, ?FeedbackCurriculo $feedback = null): JsonResponse
    {
        $dados = $request->validated();

        return $this->executarComTratamento('afastamento.store', function () use ($dados, $feedback): JsonResponse {
            $itens = array_map(
                static fn (array $item): ItemAfastamentoInput => ItemAfastamentoInput::fromArray($item),
                $dados['afastamento']
            );

            $this->cadastrarAfastamentos->handle(new CadastrarAfastamentosInput(
                tenantId: $this->tenantContext->tenantIdAtual(),
                feedbackIdRota: $feedback ? (int) $feedback->id : null,
                usuarioId: $this->tenantContext->usuarioIdAtual(),
                itens: $itens,
            ));

            return response()->json([]);
        });
    }

    /**
     * Edita afastamentos já cadastrados (itens com id) e cria os novos (sem id) enviados
     * no mesmo PUT. O id precisa pertencer ao histórico informado, senão retorna 404.
     */
    public function update(UpdateAfastamentoRequest $request, FeedbackCurriculo $feedback): JsonResponse
    {
        $dados = $request->validated();

        return $this->executarComTratamento('afastamento.update', function () use ($dados, $feedback): JsonResponse {
            $itens = array_map(
                static fn (array $item): ItemAfastamentoInput => ItemAfastamentoInput::fromArray($item),
                $dados['afastamento']
            );

            $this->sincronizarAfastamentos->handle(new SincronizarAfastamentosInput(
                tenantId: $this->tenantContext->tenantIdAtual(),
                feedbackId: (int) $feedback->id,
                usuarioId: $this->tenantContext->usuarioIdAtual(),
                itens: $itens,
            ));

            // O front (Afastamento.vue) só limpa o loading e recarrega a lista quando recebe 201.
            return response()->json([], 201);
        });
    }

    public function show(FeedbackCurriculo $feedback): JsonResponse
    {
        return $this->executarComTratamento('afastamento.show', function () use ($feedback): JsonResponse {
            $resultado = $this->consultarHistorico->handle(
                (int) $feedback->id,
                $this->tenantContext->tenantIdAtual()
            );

            return response()->json($resultado);
        });
    }

    public function uploadAnexos(Request $request)
    {
        return Arquivo::uploadAnexos($request, Arquivo::MIMEAPENASIMAGENSPDF, Arquivo::DISCO_AFASTAMENTO);
    }

    public function anexoShow(Request $request, string $arquivo)
    {
        $this->garantirAcessoAnexo($arquivo);

        return Arquivo::anexoShow(Arquivo::DISCO_AFASTAMENTO, $arquivo);
    }

    public function anexoDelete(Request $request, string $arquivo)
    {
        $this->garantirAcessoAnexo($arquivo);

        return Arquivo::anexoDelete(Arquivo::DISCO_AFASTAMENTO, $arquivo);
    }

    public function download(Request $request, string $arquivo)
    {
        $this->garantirAcessoAnexo($arquivo);

        return Arquivo::anexoDownload(Arquivo::DISCO_AFASTAMENTO, $arquivo);
    }

    private function garantirAcessoAnexo(string $arquivo): void
    {
        try {
            $this->validarAcessoAnexo->handle($arquivo, $this->tenantContext->tenantIdAtual());
        } catch (AnexoAfastamentoNaoAutorizadoException|TenantNaoResolvidoException) {
            abort(404);
        }
    }

    /**
     * @param  callable(): JsonResponse  $callback
     */
    private function executarComTratamento(string $acao, callable $callback): JsonResponse
    {
        try {
            return $callback();
        } catch (HistoricoAfastamentoNaoEncontradoException|AfastamentoNaoEncontradoException $e) {
            return response()->json(['msg' => MensagemErroSegura::paraUsuario($e)], 404);
        } catch (PeriodoAfastamentoInvalidoException|MotivoAfastamentoInvalidoException $e) {
            return response()->json(['msg' => MensagemErroSegura::paraUsuario($e)], 400);
        } catch (TenantNaoResolvidoException $e) {
            return response()->json(['msg' => MensagemErroSegura::paraUsuario($e)], 403);
        } catch (Throwable $e) {
            Log::error('Erro ao processar operação de afastamento.', [
                'acao' => $acao,
                'empresa_id' => $this->empresaIdParaLog(),
                'user_id' => $this->tenantContext->usuarioIdAtual(),
                'exception' => $e->getMessage(),
            ]);

            return response()->json(['msg' => 'Erro ao processar afastamento.'], 400);
        }
    }

    private function empresaIdParaLog(): ?int
    {
        try {
            return $this->tenantContext->tenantIdAtual()->valor();
        } catch (TenantNaoResolvidoException) {
            return null;
        }
    }
}
