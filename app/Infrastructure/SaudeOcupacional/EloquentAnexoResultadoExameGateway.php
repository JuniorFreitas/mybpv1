<?php

declare(strict_types=1);

namespace App\Infrastructure\SaudeOcupacional;

use App\Domain\SaudeOcupacional\Contracts\AnexoResultadoExameGateway;
use App\Domain\SaudeOcupacional\ValueObjects\AnexoResultadoExameRef;
use App\Domain\Shared\ValueObjects\TenantId;
use App\Models\Arquivo;
use App\Models\Examesesmt;
use Illuminate\Support\Facades\DB;

final class EloquentAnexoResultadoExameGateway implements AnexoResultadoExameGateway
{
    /**
     * @param  list<AnexoResultadoExameRef>  $anexos
     */
    public function anexarTemporarios(TenantId $tenantId, int $resultadoId, array $anexos, ?int $usuarioId): void
    {
        $resultado = $this->buscarResultadoNoTenant($tenantId, $resultadoId);
        if (! $resultado instanceof Examesesmt) {
            return;
        }

        foreach ($anexos as $anexo) {
            $arquivo = Arquivo::query()
                ->where('id', $anexo->id())
                ->where('chave', $anexo->chave())
                ->where('temporario', true)
                ->whereExists(function ($sub) use ($tenantId, $usuarioId): void {
                    $sub->selectRaw('1')
                        ->from('users')
                        ->whereColumn('users.id', 'arquivos.quem_enviou')
                        ->where('users.empresa_id', $tenantId->valor());

                    if ($usuarioId !== null && $usuarioId > 0) {
                        $sub->where('users.id', $usuarioId);
                    }
                })
                ->first();

            if (! $arquivo instanceof Arquivo) {
                continue;
            }

            $arquivo->temporario = false;
            if ($anexo->nome() !== null) {
                $arquivo->nome = $anexo->nome();
            }
            $arquivo->chave = '';
            $arquivo->save();

            $resultado->Anexos()->syncWithoutDetaching([$arquivo->id]);
        }
    }

    /**
     * @param  list<int>  $anexoIds
     */
    public function removerAnexosPorIds(TenantId $tenantId, int $resultadoId, array $anexoIds): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $anexoIds), static fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            return;
        }

        $resultado = $this->buscarResultadoNoTenant($tenantId, $resultadoId);
        if (! $resultado instanceof Examesesmt) {
            return;
        }

        $vinculadosIds = DB::table('controle_exame_sesmt_anexos')
            ->where('examesesmt_id', $resultado->id)
            ->whereIn('arquivo_id', $ids)
            ->pluck('arquivo_id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        if ($vinculadosIds === []) {
            return;
        }

        $resultado->Anexos()->detach($vinculadosIds);

        $arquivos = Arquivo::query()
            ->whereIn('id', $vinculadosIds)
            ->get();

        foreach ($arquivos as $arquivo) {
            $aindaVinculado = DB::table('controle_exame_sesmt_anexos')
                ->where('arquivo_id', $arquivo->id)
                ->exists();

            if ($aindaVinculado) {
                continue;
            }

            if (! empty($arquivo->disco) && ! empty($arquivo->file)) {
                $arquivo->excluir();
            } else {
                $arquivo->delete();
            }
        }
    }

    public function removerTodosAnexos(TenantId $tenantId, int $resultadoId): void
    {
        $resultado = $this->buscarResultadoNoTenant($tenantId, $resultadoId);
        if (! $resultado instanceof Examesesmt) {
            return;
        }

        $ids = DB::table('controle_exame_sesmt_anexos')
            ->where('examesesmt_id', $resultado->id)
            ->pluck('arquivo_id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        $this->removerAnexosPorIds($tenantId, $resultadoId, $ids);
    }

    private function buscarResultadoNoTenant(TenantId $tenantId, int $resultadoId): ?Examesesmt
    {
        return Examesesmt::withoutGlobalScopes()
            ->where('empresa_id', $tenantId->valor())
            ->where('id', $resultadoId)
            ->first();
    }
}
