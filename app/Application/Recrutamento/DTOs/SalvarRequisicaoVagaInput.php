<?php

declare(strict_types=1);

namespace App\Application\Recrutamento\DTOs;

final readonly class SalvarRequisicaoVagaInput
{
    /**
     * @param  array<string, mixed>  $dadosLimpos
     * @param  array<int|string, mixed>  $customValues
     */
    public function __construct(
        public array $dadosLimpos,
        public array $customValues,
        public int $usuarioId,
    ) {}
}
