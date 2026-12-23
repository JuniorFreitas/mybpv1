<?php

declare(strict_types=1);

namespace App\Application\Cih\DTOs;

final readonly class AprovarCihInput
{
    public function __construct(
        public int $cihId,
        public int $usuarioId,
        public ?int $cihGestorId,
        public bool $podeAprovarComoAdmin,
        public bool $podeAprovarComoRh,
        public ?string $status,
        public ?string $obsAprovacao,
        public ?string $respostaRh,
        public ?string $obsRh,
        public string $dataHoraIso,
        public ?string $modeloCihConfig = null,
    ) {}
}
