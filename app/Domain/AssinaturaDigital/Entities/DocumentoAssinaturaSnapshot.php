<?php

declare(strict_types=1);

namespace App\Domain\AssinaturaDigital\Entities;

use App\Domain\AssinaturaDigital\Enums\StatusDocumentoAssinatura;
use App\Domain\AssinaturaDigital\Exceptions\DocumentoAssinaturaStatusInvalidoException;
use App\Domain\Shared\ValueObjects\TenantId;

final readonly class DocumentoAssinaturaSnapshot
{
    public function __construct(
        public int $id,
        public TenantId $tenantId,
        public string $token,
        public string $status,
        public ?int $arquivoAssinadoId,
    ) {}

    public function validarCancelamento(): void
    {
        $statusEnum = StatusDocumentoAssinatura::tryFrom($this->status);

        if ($statusEnum === null || ! $statusEnum->podeSerCancelado()) {
            throw new DocumentoAssinaturaStatusInvalidoException('Este documento não pode ser cancelado.');
        }
    }

    public function validarReenvioEmail(): void
    {
        $statusEnum = StatusDocumentoAssinatura::tryFrom($this->status);

        if ($statusEnum === null || ! $statusEnum->podeReenviarEmail()) {
            throw new DocumentoAssinaturaStatusInvalidoException(
                'Só é possível reenviar e-mail para documentos em assinatura.'
            );
        }
    }
}
