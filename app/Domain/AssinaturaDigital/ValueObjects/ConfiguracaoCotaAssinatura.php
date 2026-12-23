<?php

declare(strict_types=1);

namespace App\Domain\AssinaturaDigital\ValueObjects;

use App\Domain\AssinaturaDigital\Exceptions\ConfiguracaoCotaAssinaturaInvalidaException;

final readonly class ConfiguracaoCotaAssinatura
{
    /**
     * @param  list<int>  $alertaUserIds
     * @param  list<int>  $alertaGrupoIds
     */
    private function __construct(
        public ?int $limiteMensal,
        public array $alertaUserIds,
        public array $alertaGrupoIds,
    ) {}

    /**
     * @param  array<int, mixed>  $alertaUserIds
     * @param  array<int, mixed>  $alertaGrupoIds
     */
    public static function criar(?int $limiteMensal, array $alertaUserIds, array $alertaGrupoIds): self
    {
        if ($limiteMensal !== null && $limiteMensal < 0) {
            throw new ConfiguracaoCotaAssinaturaInvalidaException(
                'O limite mensal de assinaturas não pode ser negativo.'
            );
        }

        return new self(
            limiteMensal: $limiteMensal,
            alertaUserIds: self::normalizarIds($alertaUserIds),
            alertaGrupoIds: self::normalizarIds($alertaGrupoIds),
        );
    }

    /**
     * @param  array<int, mixed>  $ids
     * @return list<int>
     */
    private static function normalizarIds(array $ids): array
    {
        $normalizados = [];
        foreach ($ids as $id) {
            $inteiro = (int) $id;
            if ($inteiro > 0) {
                $normalizados[$inteiro] = $inteiro;
            }
        }

        ksort($normalizados);

        return array_values($normalizados);
    }
}
