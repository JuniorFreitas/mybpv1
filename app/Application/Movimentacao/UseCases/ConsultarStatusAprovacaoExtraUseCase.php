<?php

declare(strict_types=1);

namespace App\Application\Movimentacao\UseCases;

use App\Application\Movimentacao\DTOs\AprovacaoExtraStatusOutput;
use App\Application\Movimentacao\Support\AprovacaoExtraAutorizacao;
use App\Domain\Movimentacao\Contracts\AprovacaoExtraConfigRepository;
use App\Domain\Movimentacao\Enums\TipoMovimentacao;
use App\Domain\Shared\ValueObjects\TenantId;

final class ConsultarStatusAprovacaoExtraUseCase
{
    public function __construct(
        private readonly AprovacaoExtraConfigRepository $configRepository,
    ) {}

    public function handle(TenantId $tenantId, TipoMovimentacao $tipo, ?int $usuarioId): AprovacaoExtraStatusOutput
    {
        $config = $this->configRepository->buscarAtiva($tenantId, $tipo);
        if ($config === null) {
            return new AprovacaoExtraStatusOutput(false, false, '');
        }

        $podeAprovar = $usuarioId !== null
            && AprovacaoExtraAutorizacao::usuarioPodeAprovar(
                $this->configRepository,
                $config,
                $tenantId,
                $usuarioId,
            );

        return new AprovacaoExtraStatusOutput(true, $podeAprovar, $config->nomeAprovacao);
    }
}
