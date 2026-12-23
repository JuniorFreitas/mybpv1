<?php

declare(strict_types=1);

namespace App\Application\Movimentacao\DTOs;

final readonly class AprovacaoExtraStatusOutput
{
    public function __construct(
        public bool $temAprovacaoExtra,
        public bool $podeAprovarExtra,
        public string $nomeAprovacaoExtra,
    ) {}
}
