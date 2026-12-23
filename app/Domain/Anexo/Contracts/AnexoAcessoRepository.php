<?php

declare(strict_types=1);

namespace App\Domain\Anexo\Contracts;

use App\Domain\Anexo\ValueObjects\DiscoAnexo;
use App\Domain\Anexo\ValueObjects\NomeArquivoSeguro;
use App\Domain\Shared\ValueObjects\TenantId;

interface AnexoAcessoRepository
{
    public function arquivoPertenceAoTenant(
        NomeArquivoSeguro $arquivo,
        DiscoAnexo $disco,
        TenantId $tenantId,
    ): bool;
}
