<?php

declare(strict_types=1);

namespace App\Domain\PontoEletronico\Contracts;

use App\Domain\PontoEletronico\Entities\BatidaPontoRegistrada;
use App\Domain\PontoEletronico\Entities\PeriodoPontoAutorizado;
use App\Domain\PontoEletronico\ValueObjects\CoordenadasPonto;
use App\Domain\Shared\ValueObjects\TenantId;

interface PontoEletronicoRepository
{
    public function buscarPeriodoAutorizado(
        TenantId $tenantId,
        int $funcionarioId,
        int $pontoId,
        int $periodoId,
    ): ?PeriodoPontoAutorizado;

    /**
     * @param  array{
     *     tipo_frequencia: string|null,
     *     tempo_limite_falta: int|null,
     *     tempo_limite_saida: int|null,
     *     limite_tolerancia: int|null
     * }  $configEmpresa
     */
    public function registrarBatida(
        TenantId $tenantId,
        int $funcionarioId,
        int $jornadaId,
        int $ocorrenciaId,
        int $duracaoJornadaMinutos,
        array $configEmpresa,
        string $nomeArquivoFoto,
        string $extensaoFoto,
        int $tamanhoBytesFoto,
        CoordenadasPonto $coordenadas,
        string $dataIso,
        string $dataHoraIso,
    ): BatidaPontoRegistrada;
}
