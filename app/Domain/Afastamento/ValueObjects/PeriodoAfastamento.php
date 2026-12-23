<?php

declare(strict_types=1);

namespace App\Domain\Afastamento\ValueObjects;

use App\Domain\Afastamento\Exceptions\PeriodoAfastamentoInvalidoException;
use DateTimeImmutable;

/**
 * Value Object imutável para o intervalo de datas de um afastamento.
 */
final readonly class PeriodoAfastamento
{
    private function __construct(
        private DateTimeImmutable $inicio,
        private DateTimeImmutable $fim,
    ) {}

    public static function fromStringBr(string $periodo): self
    {
        $partes = explode(' até ', trim($periodo));
        if (count($partes) !== 2) {
            throw new PeriodoAfastamentoInvalidoException('Período deve estar no formato "dd/mm/aaaa até dd/mm/aaaa".');
        }

        $inicio = self::parseDataEstrita(trim($partes[0]), 'd/m/Y');
        $fim = self::parseDataEstrita(trim($partes[1]), 'd/m/Y');

        if ($inicio > $fim) {
            throw new PeriodoAfastamentoInvalidoException('A data inicial do afastamento não pode ser maior que a data final.');
        }

        return new self($inicio, $fim);
    }

    public static function fromDatasBanco(string $dataInicio, string $dataFim): self
    {
        $inicioIso = substr(trim($dataInicio), 0, 10);
        $fimIso = substr(trim($dataFim), 0, 10);

        $inicio = self::parseDataEstrita($inicioIso, 'Y-m-d');
        $fim = self::parseDataEstrita($fimIso, 'Y-m-d');

        if ($inicio > $fim) {
            throw new PeriodoAfastamentoInvalidoException('A data inicial do afastamento não pode ser maior que a data final.');
        }

        return new self($inicio, $fim);
    }

    public function dataInicioIso(): string
    {
        return $this->inicio->format('Y-m-d');
    }

    public function dataFimIso(): string
    {
        return $this->fim->format('Y-m-d');
    }

    public function dataInicioBr(): string
    {
        return $this->inicio->format('d/m/Y');
    }

    public function dataFimBr(): string
    {
        return $this->fim->format('d/m/Y');
    }

    public function formatarBr(): string
    {
        return sprintf('%s até %s', $this->dataInicioBr(), $this->dataFimBr());
    }

    public function quantidadeDias(): int
    {
        return (int) $this->inicio->diff($this->fim)->days + 1;
    }

    public function equals(self $outro): bool
    {
        return $this->dataInicioIso() === $outro->dataInicioIso()
            && $this->dataFimIso() === $outro->dataFimIso();
    }

    private static function parseDataEstrita(string $valor, string $formato): DateTimeImmutable
    {
        if ($valor === '') {
            throw new PeriodoAfastamentoInvalidoException('Data do afastamento não informada.');
        }

        $data = DateTimeImmutable::createFromFormat('!'.$formato, $valor);
        $erros = DateTimeImmutable::getLastErrors();

        if (
            $data === false
            || ($erros !== false && ($erros['warning_count'] > 0 || $erros['error_count'] > 0))
            || $data->format($formato) !== $valor
        ) {
            throw new PeriodoAfastamentoInvalidoException("Data inválida no período de afastamento: {$valor}.");
        }

        return $data;
    }
}
