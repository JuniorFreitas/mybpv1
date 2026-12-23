<?php

declare(strict_types=1);

namespace App\Application\SaudeOcupacional\UseCases;

use App\Application\SaudeOcupacional\DTOs\RegistrarResultadoExameInput;
use App\Domain\SaudeOcupacional\Contracts\AnexoResultadoExameGateway;
use App\Domain\SaudeOcupacional\Contracts\PeriodicidadeAsoResolver;
use App\Domain\SaudeOcupacional\Contracts\ResultadoExameRepository;
use App\Domain\SaudeOcupacional\Entities\ResultadoExameRegistro;
use App\Domain\SaudeOcupacional\Exceptions\ExameFuncionarioNaoEncontradoException;
use App\Domain\SaudeOcupacional\ValueObjects\DataExame;
use App\Domain\Shared\Contracts\TenantContext;
use App\Domain\Shared\Contracts\TransactionManager;

final class RegistrarResultadoExameUseCase
{
    public function __construct(
        private TenantContext $tenantContext,
        private TransactionManager $transactionManager,
        private ResultadoExameRepository $repository,
        private PeriodicidadeAsoResolver $periodicidadeResolver,
        private AnexoResultadoExameGateway $anexoGateway,
    ) {}

    public function executar(RegistrarResultadoExameInput $input): ResultadoExameRegistro
    {
        $tenantId = $this->tenantContext->tenantIdAtual();
        $usuarioId = $this->tenantContext->usuarioIdAtual();

        if ($input->exameFuncionarioId <= 0) {
            throw new ExameFuncionarioNaoEncontradoException('Encaminhamento de exame não encontrado.');
        }

        return $this->transactionManager->executar(function () use ($tenantId, $usuarioId, $input): ResultadoExameRegistro {
            $encaminhamento = $this->repository->buscarEncaminhamentoNoTenant($tenantId, $input->exameFuncionarioId);
            if ($encaminhamento === null) {
                throw new ExameFuncionarioNaoEncontradoException('Encaminhamento de exame não encontrado.');
            }

            $dataRealizacaoBr = null;
            $dataVencimentoBr = null;

            if ($input->dataRealizacao !== null && trim($input->dataRealizacao) !== '') {
                $dataRealizacao = DataExame::fromString($input->dataRealizacao);
                $dataRealizacaoBr = $dataRealizacao->formatoBr();

                $periodicidade = $this->periodicidadeResolver->resolverParaTipo(
                    $tenantId,
                    $encaminhamento->exameTipoId(),
                );

                if ($periodicidade !== null) {
                    $dataVencimentoBr = $periodicidade
                        ->calcularDataVencimento($dataRealizacao->toImmutable())
                        ->format('d/m/Y');
                }
            }

            $marcarComoAtual = ($input->resultado['aprovado'] ?? null) === 'Sim';

            $registro = $this->repository->criarResultado(
                $tenantId,
                $encaminhamento,
                $input->exameRealizado,
                $input->resultado,
                $dataRealizacaoBr,
                $dataVencimentoBr,
                $marcarComoAtual,
                $usuarioId,
            );

            if ($input->anexos !== []) {
                $this->anexoGateway->anexarTemporarios(
                    $tenantId,
                    $registro->id(),
                    $input->anexos,
                    $usuarioId,
                );
            }

            return $registro;
        });
    }
}
