<?php

declare(strict_types=1);

namespace App\Application\PontoEletronico\DTOs;

final readonly class RegistrarBatidaPontoInput
{
    /**
     * @param  array{
     *     tipo_frequencia: string|null,
     *     tempo_limite_falta: int|null,
     *     tempo_limite_saida: int|null,
     *     limite_tolerancia: int|null
     * }  $configEmpresa
     */
    public function __construct(
        public int $funcionarioId,
        public ?int $jornadaId,
        public ?int $ocorrenciaId,
        public int $duracaoJornadaMinutos,
        public array $configEmpresa,
        public string $fotoDataUri,
        public mixed $latitude,
        public mixed $longitude,
        public string $dataIso,
        public string $dataHoraIso,
    ) {}
}
