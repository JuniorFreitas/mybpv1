<?php

declare(strict_types=1);

namespace App\Application\Cih\UseCases;

use App\Domain\Cih\Contracts\TipoCihRepository;
use App\Domain\Cih\Entities\TipoCihRegistro;
use App\Domain\Cih\Exceptions\TipoCihNaoEncontradoException;
use App\Domain\Shared\Contracts\TenantContext;
use App\Domain\Shared\Contracts\TransactionManager;

final class AlternarStatusTipoCihUseCase
{
    public function __construct(
        private TenantContext $tenantContext,
        private TransactionManager $transactionManager,
        private TipoCihRepository $repository,
    ) {}

    public function executar(int $tipoCihId): TipoCihRegistro
    {
        $tenantId = $this->tenantContext->tenantIdAtual();

        if ($tipoCihId <= 0) {
            throw new TipoCihNaoEncontradoException('Tipo de CIH não encontrado.');
        }

        return $this->transactionManager->executar(function () use ($tenantId, $tipoCihId): TipoCihRegistro {
            return $this->repository->alternarAtivo($tenantId, $tipoCihId);
        });
    }
}
