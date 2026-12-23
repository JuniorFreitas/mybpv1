<?php

declare(strict_types=1);

namespace App\Domain\SaudeOcupacional\Entities;

use App\Domain\Shared\ValueObjects\TenantId;

final readonly class ExameEncaminhamentoRef
{
    public function __construct(
        private int $exameFuncionarioId,
        private TenantId $tenantId,
        private int $feedbackId,
        private ?int $exameTipoId,
    ) {}

    public function exameFuncionarioId(): int
    {
        return $this->exameFuncionarioId;
    }

    public function tenantId(): TenantId
    {
        return $this->tenantId;
    }

    public function feedbackId(): int
    {
        return $this->feedbackId;
    }

    public function exameTipoId(): ?int
    {
        return $this->exameTipoId;
    }
}
