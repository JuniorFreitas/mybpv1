<?php

declare(strict_types=1);

namespace App\Application\Recrutamento\DTOs;

use App\Domain\Recrutamento\Enums\EtapaAprovacaoRequisicaoVaga;

final readonly class AprovarRequisicaoVagaInput
{
    public function __construct(
        public int $requisicaoId,
        public EtapaAprovacaoRequisicaoVaga $etapa,
        public ?string $decisao,
        public ?string $observacao,
        public int $usuarioId,
        public string $dataHoraIso,
    ) {}
}
