<?php

declare(strict_types=1);

namespace App\Infrastructure\Recrutamento;

use App\Domain\Recrutamento\Contracts\VinculoAtivoRepository;
use App\Models\Admissao;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class EloquentVinculoAtivoRepository implements VinculoAtivoRepository
{
    /** Status de admissão que encerram o vínculo (a pessoa pode voltar a participar de processos). */
    private const STATUS_ENCERRADOS = [
        Admissao::STATUS_DEMITIDO,
        Admissao::STATUS_DESMOBILIZADO,
        Admissao::STATUS_ADMISSAO_CANCELADO,
        Admissao::STATUS_ADMISSAO_DESISTENCIA,
    ];

    /** Admissão sem status conta como em processo. */
    private const SEM_STATUS = 'EM PROCESSO';

    public function statusAdmissaoAtiva(int $feedbackId): ?string
    {
        $admissao = DB::table('admissoes')
            ->select(['id', 'status'])
            ->where('feedback_id', $feedbackId)
            ->whereNull('deleted_at')
            ->where(fn (Builder $q) => $q->whereNull('status')->orWhereNotIn('status', self::STATUS_ENCERRADOS))
            ->orderByDesc('id')
            ->first();

        return $admissao === null ? null : ($admissao->status ?? self::SEM_STATUS);
    }

    public function vinculoAtivoNaEmpresa(int $curriculoId, int $empresaId): ?array
    {
        $vinculo = DB::table('feedback_curriculos as f')
            ->join('admissoes as a', 'a.feedback_id', '=', 'f.id')
            ->select(['f.id as feedback_id', 'a.status'])
            ->where('f.curriculo_id', $curriculoId)
            ->where(fn (Builder $q) => $q->where('f.empresa_id', $empresaId)->orWhere('f.cliente_id', $empresaId))
            ->whereNull('f.deleted_at')
            ->whereNull('a.deleted_at')
            ->where(fn (Builder $q) => $q->whereNull('a.status')->orWhereNotIn('a.status', self::STATUS_ENCERRADOS))
            ->orderByDesc('a.id')
            ->first();

        return $vinculo === null ? null : [
            'feedback_id' => (int) $vinculo->feedback_id,
            'status' => $vinculo->status ?? self::SEM_STATUS,
        ];
    }
}
