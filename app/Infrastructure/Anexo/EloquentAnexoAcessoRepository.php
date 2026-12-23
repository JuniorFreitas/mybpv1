<?php

declare(strict_types=1);

namespace App\Infrastructure\Anexo;

use App\Domain\Anexo\Contracts\AnexoAcessoRepository;
use App\Domain\Anexo\ValueObjects\DiscoAnexo;
use App\Domain\Anexo\ValueObjects\NomeArquivoSeguro;
use App\Domain\Shared\ValueObjects\TenantId;
use App\Models\Arquivo;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class EloquentAnexoAcessoRepository implements AnexoAcessoRepository
{
    public function arquivoPertenceAoTenant(
        NomeArquivoSeguro $arquivo,
        DiscoAnexo $disco,
        TenantId $tenantId,
    ): bool {
        $nome = $arquivo->valor();
        $nomeDisco = $disco->valor();

        $query = Arquivo::query()
            ->where(function ($q) use ($nome): void {
                $q->where('file', $nome)
                    ->orWhere('thumb', $nome);
            });

        if ($nomeDisco === Arquivo::DISCO_TREINAMENTO) {
            $query->whereIn('disco', [Arquivo::DISCO_TREINAMENTO, Arquivo::DISCO_CLOUD]);
        } else {
            $query->where('disco', $nomeDisco);
        }

        $model = $query->first(['id', 'quem_enviou', 'disco']);
        if (! $model) {
            return false;
        }

        if ($model->quem_enviou !== null) {
            $donoMesmoTenant = User::withoutGlobalScopes()
                ->whereKey($model->quem_enviou)
                ->where('empresa_id', $tenantId->valor())
                ->exists();

            if ($donoMesmoTenant) {
                return true;
            }
        }

        if ($nomeDisco === Arquivo::DISCO_AFASTAMENTO) {
            return DB::table('afastamento_anexos')
                ->join('afastamentos', 'afastamentos.id', '=', 'afastamento_anexos.afastamento_id')
                ->join('feedback_curriculos', 'feedback_curriculos.id', '=', 'afastamentos.feedback_id')
                ->where('afastamento_anexos.arquivo_id', $model->id)
                ->where('feedback_curriculos.empresa_id', $tenantId->valor())
                ->whereNull('feedback_curriculos.deleted_at')
                ->exists();
        }

        if ($nomeDisco === Arquivo::DISCO_DOCUMENTO_ASSINATURA) {
            return DB::table('documentos_para_assinatura')
                ->where('empresa_id', $tenantId->valor())
                ->where(function ($q) use ($model): void {
                    $q->where('arquivo_id', $model->id)
                        ->orWhere('arquivo_assinado_id', $model->id);
                })
                ->exists();
        }

        return false;
    }
}
