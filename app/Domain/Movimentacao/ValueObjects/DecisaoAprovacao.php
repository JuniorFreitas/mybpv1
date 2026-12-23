<?php

declare(strict_types=1);

namespace App\Domain\Movimentacao\ValueObjects;

use App\Domain\Movimentacao\Enums\StatusAprovacao;
use App\Domain\Movimentacao\Exceptions\AprovadorNaoAutorizadoException;
use DateTimeImmutable;
use DateTimeZone;

final readonly class DecisaoAprovacao
{
    public StatusAprovacao $status;

    public int $aprovadorId;

    public ?string $observacao;

    public DateTimeImmutable $dataHora;

    public function __construct(
        StatusAprovacao $status,
        int $aprovadorId,
        ?string $observacao = null,
        ?DateTimeImmutable $dataHora = null,
    ) {
        if ($aprovadorId <= 0) {
            throw new AprovadorNaoAutorizadoException('Aprovador inválido.');
        }

        $this->status = $status;
        $this->aprovadorId = $aprovadorId;
        $this->observacao = $observacao !== null ? trim($observacao) : null;
        $this->dataHora = $dataHora ?? new DateTimeImmutable('now', new DateTimeZone('America/Fortaleza'));
    }

    public function dataHoraBanco(): string
    {
        return $this->dataHora->format('Y-m-d H:i:s');
    }
}
