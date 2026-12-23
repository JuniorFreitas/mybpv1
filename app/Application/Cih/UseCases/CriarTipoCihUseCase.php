<?php

declare(strict_types=1);

namespace App\Application\Cih\UseCases;

use App\Application\Cih\DTOs\SalvarTipoCihInput;
use App\Domain\Cih\Contracts\TipoCihRepository;
use App\Domain\Cih\Entities\TipoCihRegistro;
use App\Domain\Cih\Exceptions\TipoCihDuplicadoException;
use App\Domain\Cih\ValueObjects\LabelTipoCih;
use App\Domain\Shared\Contracts\TenantContext;
use App\Domain\Shared\Contracts\TransactionManager;

final class CriarTipoCihUseCase
{
    public function __construct(
        private TenantContext $tenantContext,
        private TransactionManager $transactionManager,
        private TipoCihRepository $repository,
    ) {}

    public function executar(SalvarTipoCihInput $input): TipoCihRegistro
    {
        $tenantId = $this->tenantContext->tenantIdAtual();
        $label = LabelTipoCih::fromString($input->label);
        $anexoObrigatorio = (bool) ($input->anexoObrigatorio ?? false);

        return $this->transactionManager->executar(function () use ($tenantId, $label, $anexoObrigatorio): TipoCihRegistro {
            if ($this->repository->existeLabelNoTenant($tenantId, $label)) {
                throw new TipoCihDuplicadoException('Já existe um tipo de CIH com esse rótulo.');
            }

            return $this->repository->criar($tenantId, $label, $anexoObrigatorio);
        });
    }
}
