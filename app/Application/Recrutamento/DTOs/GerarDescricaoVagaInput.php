<?php

declare(strict_types=1);

namespace App\Application\Recrutamento\DTOs;

final readonly class GerarDescricaoVagaInput
{
    public function __construct(
        public int $vagaId,
        public ?int $municipioId = null,
        public ?string $titulo = null,
    ) {}
}
