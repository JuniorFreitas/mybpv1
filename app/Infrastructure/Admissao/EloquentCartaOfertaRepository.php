<?php

declare(strict_types=1);

namespace App\Infrastructure\Admissao;

use App\Domain\Admissao\Contracts\CartaOfertaRepository;
use App\Domain\Admissao\Entities\CartaOfertaSnapshot;
use App\Domain\Admissao\Enums\DecisaoRhCartaOferta;
use App\Domain\Admissao\Exceptions\CartaOfertaNaoEncontradaException;
use App\Domain\Shared\ValueObjects\TenantId;
use App\Models\CartaOferta;

final class EloquentCartaOfertaRepository implements CartaOfertaRepository
{
    public function buscarPorIdNoTenant(TenantId $tenantId, int $cartaOfertaId): ?CartaOfertaSnapshot
    {
        $modelo = CartaOferta::withoutGlobalScopes()
            ->where('empresa_id', $tenantId->valor())
            ->where('id', $cartaOfertaId)
            ->with(['Curriculo' => static fn ($q) => $q->withoutGlobalScopes()->select(['id', 'email'])])
            ->first();

        return $modelo instanceof CartaOferta ? $this->toSnapshot($modelo) : null;
    }

    public function buscarPorTokenNoTenant(TenantId $tenantId, string $token): ?CartaOfertaSnapshot
    {
        $modelo = CartaOferta::withoutGlobalScopes()
            ->where('empresa_id', $tenantId->valor())
            ->where('token', $token)
            ->with(['Curriculo' => static fn ($q) => $q->withoutGlobalScopes()->select(['id', 'email'])])
            ->first();

        return $modelo instanceof CartaOferta ? $this->toSnapshot($modelo) : null;
    }

    public function registrarRespostaRh(
        TenantId $tenantId,
        int $cartaOfertaId,
        DecisaoRhCartaOferta $decisao,
        string $nomeUsuarioLog,
        string $dataHoraIso,
    ): void {
        $modelo = CartaOferta::withoutGlobalScopes()
            ->where('empresa_id', $tenantId->valor())
            ->where('id', $cartaOfertaId)
            ->lockForUpdate()
            ->first();

        if (! $modelo instanceof CartaOferta) {
            throw new CartaOfertaNaoEncontradaException('Carta de oferta não encontrada!');
        }

        $logs = is_array($modelo->logs) ? $modelo->logs : [];
        $logs[] = [
            'data' => $dataHoraIso,
            'mensagem' => "Carta de oferta {$decisao->value}",
            'status' => $decisao->value,
            'usuario' => $nomeUsuarioLog,
        ];

        $modelo->update([
            'status' => $decisao->value,
            'logs' => $logs,
        ]);
    }

    private function toSnapshot(CartaOferta $modelo): CartaOfertaSnapshot
    {
        return new CartaOfertaSnapshot(
            id: (int) $modelo->id,
            tenantId: TenantId::fromInt((int) $modelo->empresa_id),
            token: (string) ($modelo->token ?? ''),
            status: (string) $modelo->status,
            local: (string) $modelo->local,
            curriculoId: $modelo->Curriculo?->id !== null ? (int) $modelo->Curriculo->id : null,
            candidatoEmail: $modelo->Curriculo?->email,
        );
    }
}
