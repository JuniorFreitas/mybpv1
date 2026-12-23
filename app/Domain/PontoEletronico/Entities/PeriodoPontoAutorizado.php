<?php

declare(strict_types=1);

namespace App\Domain\PontoEletronico\Entities;

use App\Domain\Shared\ValueObjects\TenantId;

final readonly class PeriodoPontoAutorizado
{
    public function __construct(
        private int $pontoId,
        private int $periodoId,
        private TenantId $tenantId,
        private int $funcionarioId,
        private ?string $justificativa,
    ) {}

    public function pontoId(): int
    {
        return $this->pontoId;
    }

    public function periodoId(): int
    {
        return $this->periodoId;
    }

    public function tenantId(): TenantId
    {
        return $this->tenantId;
    }

    public function funcionarioId(): int
    {
        return $this->funcionarioId;
    }

    public function justificativa(): ?string
    {
        return $this->justificativa;
    }
}
