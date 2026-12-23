<?php

declare(strict_types=1);

namespace App\Domain\Recrutamento\Entities;

use App\Domain\Recrutamento\Exceptions\SequenciaAprovacaoRequisicaoInvalidaException;
use App\Domain\Shared\ValueObjects\TenantId;

final readonly class RequisicaoVagaEstadoAprovacao
{
    public function __construct(
        private int $id,
        private TenantId $tenantId,
        private ?string $statusGestor,
        private ?string $statusExtra,
        private ?string $statusRh,
    ) {}

    public function id(): int
    {
        return $this->id;
    }

    public function tenantId(): TenantId
    {
        return $this->tenantId;
    }

    public function statusGestor(): ?string
    {
        return $this->statusGestor;
    }

    public function statusExtra(): ?string
    {
        return $this->statusExtra;
    }

    public function statusRh(): ?string
    {
        return $this->statusRh;
    }

    public function validarProntaParaRh(bool $exigeAprovacaoExtra): void
    {
        if ($this->statusGestor !== 'aprovado') {
            throw new SequenciaAprovacaoRequisicaoInvalidaException('Solicitação não foi aprovada pelo gestor');
        }

        if ($exigeAprovacaoExtra && $this->statusExtra !== 'aprovado') {
            throw new SequenciaAprovacaoRequisicaoInvalidaException('Solicitação não foi aprovada pela aprovação extra');
        }
    }
}
