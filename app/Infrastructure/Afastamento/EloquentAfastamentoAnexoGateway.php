<?php

declare(strict_types=1);

namespace App\Infrastructure\Afastamento;

use App\Domain\Afastamento\Contracts\AfastamentoAnexoGateway;
use App\Domain\Afastamento\ValueObjects\AnexoTemporarioRef;
use App\Domain\Shared\ValueObjects\TenantId;
use App\Models\Afastamento;
use App\Models\Arquivo;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class EloquentAfastamentoAnexoGateway implements AfastamentoAnexoGateway
{
    public function anexarTemporario(
        int $afastamentoId,
        AnexoTemporarioRef $anexo,
        TenantId $tenantId,
        ?int $usuarioId,
    ): bool {
        $afastamento = Afastamento::query()
            ->join('feedback_curriculos', 'feedback_curriculos.id', '=', 'afastamentos.feedback_id')
            ->where('afastamentos.id', $afastamentoId)
            ->where('feedback_curriculos.empresa_id', $tenantId->valor())
            ->whereNull('feedback_curriculos.deleted_at')
            ->select('afastamentos.*')
            ->first();

        if (! $afastamento) {
            return false;
        }

        $arquivo = Arquivo::query()
            ->where('id', $anexo->id)
            ->where('disco', Arquivo::DISCO_AFASTAMENTO)
            ->where('temporario', true)
            ->where('chave', $anexo->chave)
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

        if (! $arquivo) {
            return false;
        }

        $arquivo->temporario = false;
        $arquivo->chave = '';
        $arquivo->save();

        $afastamento->Anexos()->syncWithoutDetaching([$arquivo->id]);

        return true;
    }

    public function excluirAnexoDoTenant(
        int $anexoId,
        TenantId $tenantId,
        ?int $usuarioId,
    ): bool {
        if ($anexoId <= 0) {
            return false;
        }

        $arquivo = Arquivo::query()
            ->where('id', $anexoId)
            ->where('disco', Arquivo::DISCO_AFASTAMENTO)
            ->first();

        if (! $arquivo) {
            return false;
        }

        $vinculadoAoTenant = $this->anexoVinculadoAoTenant((int) $arquivo->id, $tenantId);
        $enviadoPeloTenant = $this->usuarioPertenceAoTenant($arquivo->quem_enviou, $tenantId);

        if (! $vinculadoAoTenant && ! $enviadoPeloTenant) {
            return false;
        }

        if ($arquivo->temporario && $usuarioId !== null && $arquivo->quem_enviou !== null && (int) $arquivo->quem_enviou !== $usuarioId) {
            return false;
        }

        DB::table('afastamento_anexos')
            ->where('arquivo_id', $arquivo->id)
            ->delete();

        return (bool) $arquivo->excluir();
    }

    public function arquivoPertenceAoTenant(string $nomeArquivo, TenantId $tenantId): bool
    {
        $limpo = ltrim(str_replace(["\0", '\\'], ['', '/'], $nomeArquivo), '/');
        if ($limpo === '' || str_contains($limpo, '..')) {
            return false;
        }

        $arquivo = Arquivo::query()
            ->where('disco', Arquivo::DISCO_AFASTAMENTO)
            ->where(function ($query) use ($limpo): void {
                $query->where('file', $limpo)
                    ->orWhere('thumb', $limpo);
            })
            ->first(['id', 'temporario', 'quem_enviou']);

        if (! $arquivo) {
            return false;
        }

        if ($this->anexoVinculadoAoTenant((int) $arquivo->id, $tenantId)) {
            return true;
        }

        return (bool) $arquivo->temporario
            && $this->usuarioPertenceAoTenant($arquivo->quem_enviou, $tenantId);
    }

    private function anexoVinculadoAoTenant(int $arquivoId, TenantId $tenantId): bool
    {
        return DB::table('afastamento_anexos')
            ->join('afastamentos', 'afastamentos.id', '=', 'afastamento_anexos.afastamento_id')
            ->join('feedback_curriculos', 'feedback_curriculos.id', '=', 'afastamentos.feedback_id')
            ->where('afastamento_anexos.arquivo_id', $arquivoId)
            ->where('feedback_curriculos.empresa_id', $tenantId->valor())
            ->whereNull('feedback_curriculos.deleted_at')
            ->exists();
    }

    private function usuarioPertenceAoTenant(?int $usuarioId, TenantId $tenantId): bool
    {
        if ($usuarioId === null || $usuarioId <= 0) {
            return false;
        }

        return User::withoutGlobalScopes()
            ->whereKey($usuarioId)
            ->where('empresa_id', $tenantId->valor())
            ->exists();
    }
}
