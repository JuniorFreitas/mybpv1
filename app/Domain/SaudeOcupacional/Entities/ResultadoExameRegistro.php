<?php

declare(strict_types=1);

namespace App\Domain\SaudeOcupacional\Entities;

use App\Domain\Shared\ValueObjects\TenantId;

final readonly class ResultadoExameRegistro
{
    public function __construct(
        private int $id,
        private TenantId $tenantId,
        private int $exameFuncionarioId,
        private int $feedbackId,
        private bool $exameRealizado,
        private bool $atual,
        private bool $vencido,
        private ?string $dataRealizacaoBr,
        private ?string $dataVencimentoBr,
    ) {}

    public function id(): int
    {
        return $this->id;
    }

    public function tenantId(): TenantId
    {
        return $this->tenantId;
    }

    public function exameFuncionarioId(): int
    {
        return $this->exameFuncionarioId;
    }

    public function feedbackId(): int
    {
        return $this->feedbackId;
    }

    public function exameRealizado(): bool
    {
        return $this->exameRealizado;
    }

    public function atual(): bool
    {
        return $this->atual;
    }

    public function vencido(): bool
    {
        return $this->vencido;
    }

    public function dataRealizacaoBr(): ?string
    {
        return $this->dataRealizacaoBr;
    }

    public function dataVencimentoBr(): ?string
    {
        return $this->dataVencimentoBr;
    }
}
