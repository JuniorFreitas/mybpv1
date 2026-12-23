<?php

declare(strict_types=1);

namespace App\Domain\PontoEletronico\Entities;

final readonly class BatidaPontoRegistrada
{
    public function __construct(
        private int $pontoId,
        private int $periodoId,
        private string $tipoBatida,
        private int $arquivoId,
    ) {}

    public function pontoId(): int
    {
        return $this->pontoId;
    }

    public function periodoId(): int
    {
        return $this->periodoId;
    }

    public function tipoBatida(): string
    {
        return $this->tipoBatida;
    }

    public function arquivoId(): int
    {
        return $this->arquivoId;
    }
}
