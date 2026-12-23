<?php

declare(strict_types=1);

namespace App\Domain\Cih\Entities;

use App\Domain\Cih\ValueObjects\LabelTipoCih;
use App\Domain\Shared\ValueObjects\TenantId;

final readonly class TipoCihRegistro
{
    public function __construct(
        private int $id,
        private TenantId $tenantId,
        private LabelTipoCih $label,
        private bool $ativo,
        private bool $anexoObrigatorio,
    ) {}

    public function id(): int
    {
        return $this->id;
    }

    public function tenantId(): TenantId
    {
        return $this->tenantId;
    }

    public function label(): LabelTipoCih
    {
        return $this->label;
    }

    public function ativo(): bool
    {
        return $this->ativo;
    }

    public function anexoObrigatorio(): bool
    {
        return $this->anexoObrigatorio;
    }
}
