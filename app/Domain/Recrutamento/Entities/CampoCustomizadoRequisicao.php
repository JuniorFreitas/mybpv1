<?php

declare(strict_types=1);

namespace App\Domain\Recrutamento\Entities;

final readonly class CampoCustomizadoRequisicao
{
    public function __construct(
        private int $id,
        private string $label,
        private bool $obrigatorio,
    ) {}

    public function id(): int
    {
        return $this->id;
    }

    public function label(): string
    {
        return $this->label;
    }

    public function obrigatorio(): bool
    {
        return $this->obrigatorio;
    }
}
