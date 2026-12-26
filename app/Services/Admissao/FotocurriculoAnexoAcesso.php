<?php

namespace App\Services\Admissao;

use App\Models\Arquivo;
use App\Models\FeedbackCurriculo;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Libera anexo 3x4 só para a empresa do usuário logado ou para upload temporário próprio.
 */
class FotocurriculoAnexoAcesso
{
    public function autorizar(?string $arquivo): Arquivo
    {
        $nome = Arquivo::sanitizarPathStorage($arquivo);

        $model = Arquivo::query()
            ->where('disco', Arquivo::DISCO_FOTOCURRICULO)
            ->where(function ($query) use ($nome) {
                $query->where('file', $nome)->orWhere('thumb', $nome);
            })
            ->first(['id', 'file', 'thumb', 'temporario', 'quem_enviou', 'disco']);

        abort_if($model === null, 404);

        $usuarioId = (int) (auth()->id() ?? 0);
        $empresaId = (int) (auth()->user()->empresa_id ?? 0);
        abort_if($usuarioId <= 0 || $empresaId <= 0, 403);

        if ($model->temporario) {
            abort_unless((int) $model->quem_enviou === $usuarioId, 404);

            return $model;
        }

        $curriculoIds = DB::table('documentos_curriculos')
            ->where('arquivo_id', $model->id)
            ->pluck('curriculo_id')
            ->filter()
            ->unique()
            ->values();

        abort_if($curriculoIds->isEmpty(), 404);

        $daEmpresa = FeedbackCurriculo::query()
            ->where('empresa_id', $empresaId)
            ->whereIn('curriculo_id', $curriculoIds)
            ->exists();

        if (!$daEmpresa) {
            $daEmpresa = User::query()
                ->where('empresa_id', $empresaId)
                ->whereIn('id', $curriculoIds)
                ->exists();
        }

        abort_unless($daEmpresa, 404);

        return $model;
    }
}
