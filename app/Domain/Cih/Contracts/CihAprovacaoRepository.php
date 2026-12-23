<?php

declare(strict_types=1);

namespace App\Domain\Cih\Contracts;

use App\Domain\Cih\Entities\AprovacaoCihResultado;
use App\Domain\Cih\ValueObjects\DecisaoAprovacaoCih;
use App\Domain\Shared\ValueObjects\TenantId;

interface CihAprovacaoRepository
{
    public function registrarAprovacao(
        TenantId $tenantId,
        int $cihId,
        int $usuarioId,
        DecisaoAprovacaoCih $decisao,
        string $dataHoraIso,
    ): AprovacaoCihResultado;
}
