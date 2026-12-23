<?php

declare(strict_types=1);

namespace App\Application\SaudeOcupacional\DTOs;

use App\Domain\SaudeOcupacional\ValueObjects\AnexoResultadoExameRef;

final readonly class AtualizarResultadoExameInput
{
    /**
     * @param  array<string, mixed>|null  $resultado
     * @param  list<AnexoResultadoExameRef>  $anexosAdicionar
     * @param  list<int>  $anexosRemoverIds
     */
    public function __construct(
        public int $resultadoId,
        public bool $exameRealizado,
        public ?array $resultado,
        public ?string $dataRealizacao,
        public array $anexosAdicionar = [],
        public array $anexosRemoverIds = [],
    ) {}
}
