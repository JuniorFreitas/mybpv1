<?php

declare(strict_types=1);

namespace App\Domain\Avaliacao\ValueObjects;

use App\Domain\Avaliacao\Exceptions\PrazoAvaliacaoInvalidoException;
use DateTimeImmutable;

final readonly class DataPrazoAvaliacao
{
    private function __construct(private DateTimeImmutable $data) {}

    public static function fromString(string $raw): self
    {
        $valor = trim($raw);

        if ($valor === '') {
            throw new PrazoAvaliacaoInvalidoException('Informe a nova data fim do prazo.');
        }

        foreach (['d/m/Y', 'Y-m-d', 'Y-m-d H:i:s'] as $formato) {
            $parsed = DateTimeImmutable::createFromFormat('!'.$formato, $valor);
            $erros = DateTimeImmutable::getLastErrors();

            if (
                $parsed instanceof DateTimeImmutable
                && ($erros === false || ($erros['warning_count'] === 0 && $erros['error_count'] === 0))
                && $parsed->format($formato) === $valor
            ) {
                return new self($parsed->setTime(0, 0, 0));
            }
        }

        throw new PrazoAvaliacaoInvalidoException('Data do prazo inválida.');
    }

    public static function fromNullableString(?string $raw): ?self
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }

        return self::fromString($raw);
    }

    public function validarComoNovaDataFim(DateTimeImmutable $hoje, ?self $dataInicioPrazo = null): void
    {
        $hojeInicio = $hoje->setTime(0, 0, 0);

        if ($this->data < $hojeInicio) {
            throw new PrazoAvaliacaoInvalidoException('A nova data fim deve ser hoje ou uma data futura.');
        }

        if ($dataInicioPrazo !== null && $this->data < $dataInicioPrazo->toImmutable()->setTime(0, 0, 0)) {
            throw new PrazoAvaliacaoInvalidoException('A nova data fim não pode ser anterior à data início.');
        }
    }

    public function formatoBr(): string
    {
        return $this->data->format('d/m/Y');
    }

    public function formatoInicioDiaIso(): string
    {
        return $this->data->format('Y-m-d 00:00:00');
    }

    public function formatoFimDiaIso(): string
    {
        return $this->data->format('Y-m-d 23:59:59');
    }

    public function toImmutable(): DateTimeImmutable
    {
        return $this->data;
    }
}
