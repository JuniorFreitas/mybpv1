<?php

declare(strict_types=1);

namespace App\Application\Cih\DTOs;

final readonly class SalvarTipoCihInput
{
    public function __construct(
        public string $label,
        public ?bool $anexoObrigatorio = null,
    ) {}
}
