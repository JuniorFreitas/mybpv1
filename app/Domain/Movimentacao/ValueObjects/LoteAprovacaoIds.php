<?php

declare(strict_types=1);

namespace App\Domain\Movimentacao\ValueObjects;

/**
 * Conjunto sanitizado e único de IDs de solicitações selecionadas para aprovação em lote.
 */
final readonly class LoteAprovacaoIds
{
    /**
     * @param  list<int>  $ids
     */
    private function __construct(private array $ids) {}

    /**
     * @param  array<int|string, mixed>  $selecionados
     */
    public static function fromSelecionados(array $selecionados): self
    {
        if ($selecionados === []) {
            return new self([]);
        }

        $primeiro = reset($selecionados);
        $brutos = is_array($primeiro) ? $primeiro : $selecionados;

        $ids = [];
        foreach ($brutos as $valor) {
            if (is_numeric($valor) && (int) $valor > 0) {
                $ids[] = (int) $valor;
            }
        }

        return new self(array_values(array_unique($ids)));
    }

    /**
     * @return list<int>
     */
    public function ids(): array
    {
        return $this->ids;
    }

    public function estaVazio(): bool
    {
        return $this->ids === [];
    }
}
