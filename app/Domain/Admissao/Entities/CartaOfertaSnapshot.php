<?php

declare(strict_types=1);

namespace App\Domain\Admissao\Entities;

use App\Domain\Admissao\Enums\StatusCartaOferta;
use App\Domain\Admissao\Exceptions\CandidatoSemEmailException;
use App\Domain\Admissao\Exceptions\CartaOfertaEstadoInvalidoException;
use App\Domain\Admissao\Exceptions\CartaOfertaExpiradaException;
use App\Domain\Admissao\Exceptions\CartaOfertaNaoEncontradaException;
use App\Domain\Shared\ValueObjects\TenantId;

final readonly class CartaOfertaSnapshot
{
    public function __construct(
        private int $id,
        private TenantId $tenantId,
        private string $token,
        private string $status,
        private string $local,
        private ?int $curriculoId,
        private ?string $candidatoEmail,
    ) {}

    public function id(): int
    {
        return $this->id;
    }

    public function tenantId(): TenantId
    {
        return $this->tenantId;
    }

    public function token(): string
    {
        return $this->token;
    }

    public function status(): string
    {
        return $this->status;
    }

    public function local(): string
    {
        return $this->local;
    }

    public function curriculoId(): ?int
    {
        return $this->curriculoId;
    }

    public function candidatoEmail(): ?string
    {
        return $this->candidatoEmail;
    }

    public function ehOrigemSgi(): bool
    {
        return $this->local === 'SGI';
    }

    public function validarParaEnvioAssinatura(): void
    {
        if ($this->curriculoId === null) {
            throw new CartaOfertaNaoEncontradaException('Carta oferta não encontrada.');
        }

        if ($this->status !== StatusCartaOferta::PENDENTE_ANEXO->value) {
            throw new CartaOfertaEstadoInvalidoException('Esta carta oferta já foi enviada ou não está pendente de anexo.');
        }

        if (trim((string) ($this->candidatoEmail ?? '')) === '') {
            throw new CandidatoSemEmailException('O candidato não possui e-mail cadastrado.');
        }
    }

    public function validarParaRespostaRh(): void
    {
        if ($this->status === StatusCartaOferta::EXPIRADO->value) {
            throw new CartaOfertaExpiradaException('Carta de oferta expirada');
        }

        if ($this->status !== StatusCartaOferta::AGUARDANDO_RH->value) {
            throw new CartaOfertaEstadoInvalidoException('Nao encontrado');
        }
    }
}
