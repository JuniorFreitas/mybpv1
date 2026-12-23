<?php

declare(strict_types=1);

namespace App\Application\AssinaturaDigital\UseCases;

use App\Application\AssinaturaDigital\DTOs\SalvarConfiguracaoCotaInput;
use App\Domain\AssinaturaDigital\Contracts\ConfiguracaoCotaAssinaturaRepository;
use App\Domain\AssinaturaDigital\Exceptions\ConfiguracaoCotaAssinaturaInvalidaException;
use App\Domain\AssinaturaDigital\ValueObjects\ConfiguracaoCotaAssinatura;
use App\Domain\Shared\Contracts\TransactionManager;
use App\Domain\Shared\ValueObjects\TenantId;

final class SalvarConfiguracaoCotaAssinaturaUseCase
{
    public function __construct(
        private readonly ConfiguracaoCotaAssinaturaRepository $repository,
        private readonly TransactionManager $transactionManager,
    ) {}

    public function executar(TenantId $tenantId, SalvarConfiguracaoCotaInput $input): void
    {
        $config = ConfiguracaoCotaAssinatura::criar(
            $input->limiteMensal,
            $input->alertaUserIds,
            $input->alertaGrupoIds,
        );

        if ($config->alertaUserIds !== []) {
            $validos = $this->repository->filtrarUsuariosDoTenant($tenantId, $config->alertaUserIds);
            if (count($validos) !== count($config->alertaUserIds)) {
                throw new ConfiguracaoCotaAssinaturaInvalidaException(
                    'Um ou mais usuários de alerta não pertencem à empresa.'
                );
            }
        }

        if ($config->alertaGrupoIds !== []) {
            $validos = $this->repository->filtrarGruposDoTenant($tenantId, $config->alertaGrupoIds);
            if (count($validos) !== count($config->alertaGrupoIds)) {
                throw new ConfiguracaoCotaAssinaturaInvalidaException(
                    'Um ou mais grupos de alerta não pertencem à empresa.'
                );
            }
        }

        $this->transactionManager->executar(function () use ($tenantId, $config): void {
            $this->repository->salvar($tenantId, $config);
        });
    }
}
