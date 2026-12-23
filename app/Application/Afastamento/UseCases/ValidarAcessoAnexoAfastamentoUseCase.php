<?php

declare(strict_types=1);

namespace App\Application\Afastamento\UseCases;

use App\Domain\Afastamento\Contracts\AfastamentoAnexoGateway;
use App\Domain\Afastamento\Exceptions\AnexoAfastamentoNaoAutorizadoException;
use App\Domain\Shared\ValueObjects\TenantId;

final class ValidarAcessoAnexoAfastamentoUseCase
{
    public function __construct(
        private readonly AfastamentoAnexoGateway $anexoGateway,
    ) {}

    public function handle(string $nomeArquivo, TenantId $tenantId): void
    {
        if (! $this->anexoGateway->arquivoPertenceAoTenant($nomeArquivo, $tenantId)) {
            throw new AnexoAfastamentoNaoAutorizadoException('Anexo não encontrado.');
        }
    }
}
