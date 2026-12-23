<?php

declare(strict_types=1);

namespace App\Domain\Avaliacao\Entities;

use App\Domain\Avaliacao\Enums\StatusAvaliacao;
use App\Domain\Avaliacao\Exceptions\ReaberturaAvaliacaoNaoPermitidaException;
use App\Domain\Avaliacao\Exceptions\StatusAvaliacaoEncerradaImutavelException;
use App\Domain\Shared\ValueObjects\TenantId;

final readonly class AvaliacaoSnapshot
{
    public function __construct(
        public int $id,
        public TenantId $tenantId,
        public string $status,
        public ?string $dataInicioPrazoRaw,
        public ?string $dataFimPrazoRaw,
    ) {}

    public function validarAlteracaoManualStatus(?string $novoStatus): ?string
    {
        if ($this->status === StatusAvaliacao::ENCERRADA->value) {
            if ($novoStatus !== null && $novoStatus !== StatusAvaliacao::ENCERRADA->value) {
                throw new StatusAvaliacaoEncerradaImutavelException(
                    'Avaliação encerrada não pode ter o status alterado manualmente. Use Reabrir / Prorrogar.'
                );
            }

            return StatusAvaliacao::ENCERRADA->value;
        }

        return $novoStatus;
    }

    public function validarElegivelParaReabertura(): void
    {
        $statusEnum = StatusAvaliacao::tryFrom($this->status);

        if ($statusEnum === null || ! $statusEnum->podeSerReaberta()) {
            throw new ReaberturaAvaliacaoNaoPermitidaException(
                'Só é possível reabrir avaliações Encerrada ou Aguardando Início.'
            );
        }
    }
}
