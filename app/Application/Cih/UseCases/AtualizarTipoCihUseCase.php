<?php

declare(strict_types=1);

namespace App\Application\Cih\UseCases;

use App\Application\Cih\DTOs\SalvarTipoCihInput;
use App\Domain\Cih\Contracts\TipoCihRepository;
use App\Domain\Cih\Entities\TipoCihRegistro;
use App\Domain\Cih\Exceptions\TipoCihDuplicadoException;
use App\Domain\Cih\Exceptions\TipoCihNaoEncontradoException;
use App\Domain\Cih\ValueObjects\LabelTipoCih;
use App\Domain\Shared\Contracts\TenantContext;
use App\Domain\Shared\Contracts\TransactionManager;

final class AtualizarTipoCihUseCase
{
    public function __construct(
        private TenantContext $tenantContext,
        private TransactionManager $transactionManager,
        private TipoCihRepository $repository,
    ) {}

    public function executar(int $tipoCihId, SalvarTipoCihInput $input): TipoCihRegistro
    {
        $tenantId = $this->tenantContext->tenantIdAtual();

        if ($tipoCihId <= 0) {
            throw new TipoCihNaoEncontradoException('Tipo de CIH não encontrado.');
        }

        $label = LabelTipoCih::fromString($input->label);

        return $this->transactionManager->executar(function () use ($tenantId, $tipoCihId, $label, $input): TipoCihRegistro {
            if ($this->repository->existeLabelNoTenant($tenantId, $label, $tipoCihId)) {
                throw new TipoCihDuplicadoException('Já existe um tipo de CIH com esse rótulo.');
            }

            return $this->repository->atualizar($tenantId, $tipoCihId, $label, $input->anexoObrigatorio);
        });
    }
}
