<?php

declare(strict_types=1);

namespace App\Domain\Cih\Contracts;

use App\Domain\Cih\Entities\AprovacaoCihResultado;

interface NotificadorAprovacaoCih
{
    public function notificar(AprovacaoCihResultado $resultado, ?string $modeloCihConfig): void;
}
