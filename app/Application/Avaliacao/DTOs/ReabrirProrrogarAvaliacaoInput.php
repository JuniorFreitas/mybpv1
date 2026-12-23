<?php

declare(strict_types=1);

namespace App\Application\Avaliacao\DTOs;

final readonly class ReabrirProrrogarAvaliacaoInput
{
    public function __construct(
        public string $motivo,
        public string $dataFimPrazo,
    ) {}

    /**
     * @param  array<string, mixed>  $dados
     */
    public static function fromArray(array $dados): self
    {
        return new self(
            motivo: (string) ($dados['motivo'] ?? ''),
            dataFimPrazo: (string) ($dados['data_fim_prazo'] ?? ''),
        );
    }
}
