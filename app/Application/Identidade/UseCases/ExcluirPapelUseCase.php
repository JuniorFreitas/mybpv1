<?php

declare(strict_types=1);

namespace App\Application\Identidade\UseCases;

use App\Domain\Identidade\Contracts\PapelRepository;
use App\Domain\Identidade\Exceptions\PapelNaoEncontradoException;
use App\Domain\Shared\Contracts\TransactionManager;
use App\Domain\Shared\ValueObjects\TenantId;

final class ExcluirPapelUseCase
{
    public function __construct(
        private readonly PapelRepository $repository,
        private readonly TransactionManager $transactionManager,
    ) {}

    public function executar(TenantId $tenantId, int $papelId): void
    {
        $snapshot = $this->repository->buscarPorIdNoTenant($tenantId, $papelId);

        if ($snapshot === null) {
            throw new PapelNaoEncontradoException('Papel não encontrado.');
        }

        $snapshot->validarMutavelNoTenant($tenantId);

        $this->transactionManager->executar(function () use ($tenantId, $papelId): void {
            $this->repository->excluir($tenantId, $papelId);
        });
    }
}
