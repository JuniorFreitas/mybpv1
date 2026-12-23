<?php

declare(strict_types=1);

namespace App\Application\SaudeOcupacional\UseCases;

use App\Application\SaudeOcupacional\DTOs\AtualizarResultadoExameInput;
use App\Domain\SaudeOcupacional\Contracts\AnexoResultadoExameGateway;
use App\Domain\SaudeOcupacional\Contracts\PeriodicidadeAsoResolver;
use App\Domain\SaudeOcupacional\Contracts\ResultadoExameRepository;
use App\Domain\SaudeOcupacional\Entities\ResultadoExameRegistro;
use App\Domain\SaudeOcupacional\Exceptions\ResultadoExameNaoEncontradoException;
use App\Domain\SaudeOcupacional\ValueObjects\DataExame;
use App\Domain\Shared\Contracts\TenantContext;
use App\Domain\Shared\Contracts\TransactionManager;

final class AtualizarResultadoExameUseCase
{
    public function __construct(
        private TenantContext $tenantContext,
        private TransactionManager $transactionManager,
        private ResultadoExameRepository $repository,
        private PeriodicidadeAsoResolver $periodicidadeResolver,
        private AnexoResultadoExameGateway $anexoGateway,
    ) {}

    public function executar(AtualizarResultadoExameInput $input): ResultadoExameRegistro
    {
        $tenantId = $this->tenantContext->tenantIdAtual();
        $usuarioId = $this->tenantContext->usuarioIdAtual();

        if ($input->resultadoId <= 0) {
            throw new ResultadoExameNaoEncontradoException('Resultado de exame não encontrado.');
        }

        return $this->transactionManager->executar(function () use ($tenantId, $usuarioId, $input): ResultadoExameRegistro {
            $existente = $this->repository->buscarResultadoPorIdNoTenant($tenantId, $input->resultadoId);
            if ($existente === null) {
                throw new ResultadoExameNaoEncontradoException('Resultado de exame não encontrado.');
            }

            $dataRealizacaoBr = null;
            $dataVencimentoBr = null;
            $recalcularVencimento = false;

            if ($input->exameRealizado) {
                if ($input->anexosRemoverIds !== []) {
                    $this->anexoGateway->removerAnexosPorIds(
                        $tenantId,
                        $existente->id(),
                        $input->anexosRemoverIds,
                    );
                }

                if ($input->anexosAdicionar !== []) {
                    $this->anexoGateway->anexarTemporarios(
                        $tenantId,
                        $existente->id(),
                        $input->anexosAdicionar,
                        $usuarioId,
                    );
                }

                if ($input->dataRealizacao !== null && trim($input->dataRealizacao) !== '') {
                    $dataRealizacao = DataExame::fromString($input->dataRealizacao);
                    $dataRealizacaoBr = $dataRealizacao->formatoBr();

                    $encaminhamento = $this->repository->buscarEncaminhamentoNoTenant(
                        $tenantId,
                        $existente->exameFuncionarioId(),
                    );
                    $periodicidade = $this->periodicidadeResolver->resolverParaTipo(
                        $tenantId,
                        $encaminhamento?->exameTipoId(),
                    );

                    $recalcularVencimento = true;
                    if ($periodicidade !== null) {
                        $dataVencimentoBr = $periodicidade
                            ->calcularDataVencimento($dataRealizacao->toImmutable())
                            ->format('d/m/Y');
                    }
                }
            } else {
                $this->anexoGateway->removerTodosAnexos($tenantId, $existente->id());
            }

            $marcarComoAtual = ($input->resultado['aprovado'] ?? null) === 'Sim';

            return $this->repository->atualizarResultado(
                $tenantId,
                $existente->id(),
                $input->exameRealizado,
                $input->resultado,
                $dataRealizacaoBr,
                $dataVencimentoBr,
                $recalcularVencimento,
                $marcarComoAtual,
                $usuarioId,
            );
        });
    }
}
