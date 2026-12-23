<?php

declare(strict_types=1);

namespace App\Application\Admissao\DTOs;

final readonly class ResponderCartaOfertaRhInput
{
    public function __construct(
        public string $token,
        public ?string $resposta,
        public int $usuarioId,
        public string $nomeUsuarioLog,
        public string $dataHoraIso,
        public mixed $integraSgiPayload = null,
    ) {}
}
