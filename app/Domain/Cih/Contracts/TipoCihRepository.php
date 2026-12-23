<?php

declare(strict_types=1);

namespace App\Domain\Cih\Contracts;

use App\Domain\Cih\Entities\TipoCihRegistro;
use App\Domain\Cih\ValueObjects\LabelTipoCih;
use App\Domain\Shared\ValueObjects\TenantId;

interface TipoCihRepository
{
    public function existeLabelNoTenant(TenantId $tenantId, LabelTipoCih $label, ?int $ignorarId = null): bool;

    public function criar(TenantId $tenantId, LabelTipoCih $label, bool $anexoObrigatorio = false): TipoCihRegistro;

    public function atualizar(
        TenantId $tenantId,
        int $tipoCihId,
        LabelTipoCih $label,
        ?bool $anexoObrigatorio = null,
    ): TipoCihRegistro;

    public function alternarAtivo(TenantId $tenantId, int $tipoCihId): TipoCihRegistro;
}
