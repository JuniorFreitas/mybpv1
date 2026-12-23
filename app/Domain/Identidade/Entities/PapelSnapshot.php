<?php

declare(strict_types=1);

namespace App\Domain\Identidade\Entities;

use App\Domain\Identidade\Exceptions\PapelMasterProtegidoException;
use App\Domain\Identidade\Exceptions\PapelNaoEncontradoException;
use App\Domain\Shared\ValueObjects\TenantId;

final readonly class PapelSnapshot
{
    public function __construct(
        public int $id,
        public TenantId $tenantId,
        public string $nome,
        public string $descricao,
        public bool $ativo,
        public bool $master,
    ) {}

    public function validarMutavelNoTenant(TenantId $tenantId): void
    {
        if (! $this->tenantId->equals($tenantId)) {
            throw new PapelNaoEncontradoException('Papel não encontrado.');
        }

        if ($this->master) {
            throw new PapelMasterProtegidoException('Papel master não pode ser modificado ou removido.');
        }
    }
}
