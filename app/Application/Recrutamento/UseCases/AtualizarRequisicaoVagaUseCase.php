<?php

declare(strict_types=1);

namespace App\Application\Recrutamento\UseCases;

use App\Application\Recrutamento\DTOs\SalvarRequisicaoVagaInput;
use App\Domain\Recrutamento\Contracts\RequisicaoVagaRepository;
use App\Domain\Recrutamento\Exceptions\RequisicaoVagaNaoEncontradaException;
use App\Domain\Recrutamento\Services\ValidadorCamposCustomizadosRequisicao;
use App\Domain\Shared\Contracts\TenantContext;
use App\Domain\Shared\Contracts\TransactionManager;

final class AtualizarRequisicaoVagaUseCase
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly TransactionManager $transactionManager,
        private readonly RequisicaoVagaRepository $repository,
        private readonly ValidadorCamposCustomizadosRequisicao $validadorCampos,
    ) {}

    public function executar(int $requisicaoId, SalvarRequisicaoVagaInput $input): void
    {
        $tenantId = $this->tenantContext->tenantIdAtual();

        if ($requisicaoId <= 0) {
            throw new RequisicaoVagaNaoEncontradaException('Requisição de vaga não encontrada.');
        }

        $campos = $this->repository->listarCamposCustomizadosNoTenant($tenantId);
        $customValuesLimpos = $this->validadorCampos->sanitizar($campos, $input->customValues);

        $this->transactionManager->executar(function () use ($tenantId, $requisicaoId, $input, $customValuesLimpos): void {
            $this->repository->atualizarRequisicao(
                $tenantId,
                $requisicaoId,
                $input->dadosLimpos,
                $customValuesLimpos,
            );
        });
    }
}
