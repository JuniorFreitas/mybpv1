<?php

declare(strict_types=1);

namespace App\Domain\PontoEletronico\ValueObjects;

use App\Domain\PontoEletronico\Exceptions\CoordenadasPontoInvalidasException;

final readonly class CoordenadasPonto
{
    private function __construct(
        private ?float $latitude,
        private ?float $longitude,
    ) {}

    public static function fromRaw(mixed $lat, mixed $long): self
    {
        $latVazia = $lat === null || $lat === '';
        $longVazia = $long === null || $long === '';

        if ($latVazia && $longVazia) {
            return new self(null, null);
        }

        if ($latVazia || $longVazia || ! is_numeric($lat) || ! is_numeric($long)) {
            throw new CoordenadasPontoInvalidasException('Coordenadas geográficas inválidas.');
        }

        $latitude = (float) $lat;
        $longitude = (float) $long;

        if ($latitude < -90.0 || $latitude > 90.0 || $longitude < -180.0 || $longitude > 180.0) {
            throw new CoordenadasPontoInvalidasException('Coordenadas geográficas fora do intervalo válido.');
        }

        return new self($latitude, $longitude);
    }

    public function latitude(): ?float
    {
        return $this->latitude;
    }

    public function longitude(): ?float
    {
        return $this->longitude;
    }
}
