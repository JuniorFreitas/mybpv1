<?php

declare(strict_types=1);

namespace App\Application\Recrutamento\UseCases;

use App\Application\Recrutamento\DTOs\SalvarRequisicaoVagaInput;
use App\Domain\Recrutamento\Contracts\NotificadorRequisicaoVaga;
use App\Domain\Recrutamento\Contracts\RequisicaoVagaRepository;
use App\Domain\Recrutamento\Services\ValidadorCamposCustomizadosRequisicao;
use App\Domain\Shared\Contracts\TenantContext;
use App\Domain\Shared\Contracts\TransactionManager;

final class CriarRequisicaoVagaUseCase
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly TransactionManager $transactionManager,
        private readonly RequisicaoVagaRepository $repository,
        private readonly ValidadorCamposCustomizadosRequisicao $validadorCampos,
        private readonly NotificadorRequisicaoVaga $notificador,
    ) {}

    public function executar(SalvarRequisicaoVagaInput $input): int
    {
        $tenantId = $this->tenantContext->tenantIdAtual();
        $campos = $this->repository->listarCamposCustomizadosNoTenant($tenantId);

        $this->validadorCampos->validarObrigatorios($campos, $input->customValues);
        $customValuesLimpos = $this->validadorCampos->sanitizar($campos, $input->customValues);

        $requisicaoId = $this->transactionManager->executar(
            fn (): int => $this->repository->criarRequisicao(
                $tenantId,
                $input->usuarioId,
                $input->dadosLimpos,
                $customValuesLimpos,
            )
        );

        $this->notificador->notificar($tenantId, $requisicaoId);

        return $requisicaoId;
    }
}
