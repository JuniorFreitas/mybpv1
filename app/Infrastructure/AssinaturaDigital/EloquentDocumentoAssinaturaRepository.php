<?php

declare(strict_types=1);

namespace App\Infrastructure\AssinaturaDigital;

use App\Domain\AssinaturaDigital\Contracts\DocumentoAssinaturaRepository;
use App\Domain\AssinaturaDigital\Entities\DocumentoAssinaturaSnapshot;
use App\Domain\AssinaturaDigital\Enums\StatusDocumentoAssinatura;
use App\Domain\AssinaturaDigital\Exceptions\DocumentoAssinaturaNaoEncontradoException;
use App\Domain\AssinaturaDigital\ValueObjects\IdentificadorDocumentoAssinatura;
use App\Domain\Shared\ValueObjects\TenantId;
use App\Models\DocumentoAssinaturaEvento;
use App\Models\DocumentoParaAssinatura;

final class EloquentDocumentoAssinaturaRepository implements DocumentoAssinaturaRepository
{
    public function buscarPorIdOuTokenNoTenant(
        TenantId $tenantId,
        IdentificadorDocumentoAssinatura $identificador,
    ): ?DocumentoAssinaturaSnapshot {
        $query = DocumentoParaAssinatura::withoutGlobalScopes()
            ->where('empresa_id', $tenantId->valor());

        if ($identificador->isIdNumerico()) {
            $query->where('id', $identificador->id());
        } else {
            $query->where('token', $identificador->token());
        }

        $modelo = $query->first();

        return $modelo instanceof DocumentoParaAssinatura ? $this->toSnapshot($modelo) : null;
    }

    public function cancelarNoTenant(TenantId $tenantId, int $documentoId, int $usuarioId): void
    {
        $modelo = DocumentoParaAssinatura::withoutGlobalScopes()
            ->where('empresa_id', $tenantId->valor())
            ->where('id', $documentoId)
            ->lockForUpdate()
            ->first();

        if (! $modelo instanceof DocumentoParaAssinatura) {
            throw new DocumentoAssinaturaNaoEncontradoException('Documento não encontrado.');
        }

        $this->toSnapshot($modelo)->validarCancelamento();

        $modelo->update([
            'status' => StatusDocumentoAssinatura::CANCELADO->value,
        ]);

        DocumentoAssinaturaEvento::create([
            'documento_para_assinatura_id' => $modelo->id,
            'evento' => DocumentoAssinaturaEvento::EVENTO_CANCELADO,
            'payload' => ['user_id' => $usuarioId],
        ]);
    }

    public function registrarEventoReenvio(
        TenantId $tenantId,
        int $documentoId,
        int $usuarioId,
        string $nomeUsuario,
    ): void {
        $existe = DocumentoParaAssinatura::withoutGlobalScopes()
            ->where('empresa_id', $tenantId->valor())
            ->where('id', $documentoId)
            ->exists();

        if (! $existe) {
            throw new DocumentoAssinaturaNaoEncontradoException('Documento não encontrado.');
        }

        DocumentoAssinaturaEvento::create([
            'documento_para_assinatura_id' => $documentoId,
            'evento' => DocumentoAssinaturaEvento::EVENTO_REENVIADO,
            'payload' => [
                'user_id' => $usuarioId,
                'nome' => $nomeUsuario,
            ],
        ]);
    }

    private function toSnapshot(DocumentoParaAssinatura $modelo): DocumentoAssinaturaSnapshot
    {
        return new DocumentoAssinaturaSnapshot(
            id: (int) $modelo->id,
            tenantId: TenantId::fromInt((int) $modelo->empresa_id),
            token: (string) ($modelo->token ?? ''),
            status: (string) $modelo->status,
            arquivoAssinadoId: $modelo->arquivo_assinado_id !== null ? (int) $modelo->arquivo_assinado_id : null,
        );
    }
}
