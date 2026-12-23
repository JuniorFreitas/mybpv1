<?php

declare(strict_types=1);

namespace App\Application\SaudeOcupacional\DTOs;

use App\Domain\SaudeOcupacional\ValueObjects\AnexoResultadoExameRef;

final readonly class RegistrarResultadoExameInput
{
    /**
     * @param  array<string, mixed>|null  $resultado
     * @param  list<AnexoResultadoExameRef>  $anexos
     */
    public function __construct(
        public int $exameFuncionarioId,
        public bool $exameRealizado,
        public ?array $resultado,
        public ?string $dataRealizacao,
        public array $anexos = [],
    ) {}
}
