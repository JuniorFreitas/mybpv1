<?php

declare(strict_types=1);

namespace App\Application\AssinaturaDigital\UseCases;

use App\Domain\AssinaturaDigital\Contracts\DocumentoAssinaturaRepository;
use App\Domain\AssinaturaDigital\Exceptions\DocumentoAssinaturaNaoEncontradoException;
use App\Domain\AssinaturaDigital\ValueObjects\IdentificadorDocumentoAssinatura;
use App\Domain\Shared\Contracts\TransactionManager;
use App\Domain\Shared\ValueObjects\TenantId;

final class CancelarDocumentoAssinaturaUseCase
{
    public function __construct(
        private readonly DocumentoAssinaturaRepository $repository,
        private readonly TransactionManager $transactionManager,
    ) {}

    public function executar(TenantId $tenantId, int|string|null $idOrToken, int $usuarioId): void
    {
        $identificador = IdentificadorDocumentoAssinatura::fromMixed($idOrToken);
        $snapshot = $this->repository->buscarPorIdOuTokenNoTenant($tenantId, $identificador);

        if ($snapshot === null) {
            throw new DocumentoAssinaturaNaoEncontradoException('Documento não encontrado.');
        }

        $snapshot->validarCancelamento();

        $this->transactionManager->executar(function () use ($tenantId, $snapshot, $usuarioId): void {
            $this->repository->cancelarNoTenant($tenantId, $snapshot->id, $usuarioId);
        });
    }
}
