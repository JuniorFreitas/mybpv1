<?php

declare(strict_types=1);

namespace App\Application\Avaliacao\UseCases;

use App\Application\Avaliacao\DTOs\SalvarAvaliacaoInput;
use App\Domain\Avaliacao\Contracts\AvaliacaoRepository;
use App\Domain\Shared\Contracts\TransactionManager;
use App\Domain\Shared\ValueObjects\TenantId;

final class CriarAvaliacaoUseCase
{
    public function __construct(
        private readonly AvaliacaoRepository $repository,
        private readonly TransactionManager $transactionManager,
    ) {}

    public function executar(TenantId $tenantId, SalvarAvaliacaoInput $input): int
    {
        return $this->transactionManager->executar(
            fn (): int => $this->repository->criar($tenantId, $input->atributos)
        );
    }
}
