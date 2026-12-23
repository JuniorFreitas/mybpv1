<?php

declare(strict_types=1);

namespace App\Domain\Cih\Entities;

use App\Domain\Cih\Enums\EtapaAprovacaoCih;
use App\Domain\Shared\ValueObjects\TenantId;

final readonly class AprovacaoCihResultado
{
    public function __construct(
        private int $cihId,
        private TenantId $tenantId,
        private EtapaAprovacaoCih $etapa,
        private string $decisao,
        private int $aprovadorId,
        private string $dataAprovacaoIso,
    ) {}

    public function cihId(): int
    {
        return $this->cihId;
    }

    public function tenantId(): TenantId
    {
        return $this->tenantId;
    }

    public function etapa(): EtapaAprovacaoCih
    {
        return $this->etapa;
    }

    public function decisao(): string
    {
        return $this->decisao;
    }

    public function aprovadorId(): int
    {
        return $this->aprovadorId;
    }

    public function dataAprovacaoIso(): string
    {
        return $this->dataAprovacaoIso;
    }
}
