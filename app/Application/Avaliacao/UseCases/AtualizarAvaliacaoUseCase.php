<?php

declare(strict_types=1);

namespace App\Application\Avaliacao\UseCases;

use App\Application\Avaliacao\DTOs\SalvarAvaliacaoInput;
use App\Domain\Avaliacao\Contracts\AvaliacaoRepository;
use App\Domain\Avaliacao\Exceptions\AvaliacaoNaoEncontradaException;
use App\Domain\Shared\Contracts\TransactionManager;
use App\Domain\Shared\ValueObjects\TenantId;

final class AtualizarAvaliacaoUseCase
{
    public function __construct(
        private readonly AvaliacaoRepository $repository,
        private readonly TransactionManager $transactionManager,
    ) {}

    public function executar(TenantId $tenantId, int $avaliacaoId, SalvarAvaliacaoInput $input): void
    {
        $snapshot = $this->repository->buscarPorIdNoTenant($tenantId, $avaliacaoId);

        if ($snapshot === null) {
            throw new AvaliacaoNaoEncontradaException('Avaliação não encontrada.');
        }

        $statusValidado = $snapshot->validarAlteracaoManualStatus($input->status());
        $atributos = $input->comStatus($statusValidado);

        $this->transactionManager->executar(function () use ($tenantId, $avaliacaoId, $atributos): void {
            $this->repository->atualizar($tenantId, $avaliacaoId, $atributos);
        });
    }
}
