<?php

declare(strict_types=1);

namespace App\Infrastructure\Afastamento;

use App\Domain\Afastamento\Contracts\AfastamentoRepository;
use App\Domain\Afastamento\Entities\AfastamentoParaAtualizar;
use App\Domain\Afastamento\Entities\AfastamentoParaCriar;
use App\Domain\Afastamento\Exceptions\HistoricoAfastamentoNaoEncontradoException;
use App\Domain\Shared\ValueObjects\TenantId;
use App\Models\Afastamento;
use App\Models\FeedbackCurriculo;

final class EloquentAfastamentoRepository implements AfastamentoRepository
{
    public function historicoPertenceAoTenant(int $feedbackId, TenantId $tenantId): bool
    {
        if ($feedbackId <= 0) {
            return false;
        }

        return FeedbackCurriculo::withoutGlobalScopes()
            ->where('id', $feedbackId)
            ->where('empresa_id', $tenantId->valor())
            ->whereNull('deleted_at')
            ->exists();
    }

    /**
     * @param  list<int>  $ids
     * @return list<int>
     */
    public function buscarIdsExistentesNoHistorico(int $feedbackId, array $ids, TenantId $tenantId): array
    {
        if ($feedbackId <= 0 || $ids === []) {
            return [];
        }

        return Afastamento::query()
            ->join('feedback_curriculos', 'feedback_curriculos.id', '=', 'afastamentos.feedback_id')
            ->where('afastamentos.feedback_id', $feedbackId)
            ->where('feedback_curriculos.empresa_id', $tenantId->valor())
            ->whereNull('feedback_curriculos.deleted_at')
            ->whereIn('afastamentos.id', $ids)
            ->pluck('afastamentos.id')
            ->map(static fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    public function criar(AfastamentoParaCriar $dados, TenantId $tenantId): int
    {
        if (! $this->historicoPertenceAoTenant($dados->feedbackId, $tenantId)) {
            throw new HistoricoAfastamentoNaoEncontradoException('Histórico não encontrado para esta empresa.');
        }

        $afastamento = Afastamento::create([
            'feedback_id' => $dados->feedbackId,
            'cadastrado_id' => $dados->cadastradoPorId,
            'motivo' => $dados->motivo,
            'data_inicio' => $dados->periodo->dataInicioIso(),
            'data_fim' => $dados->periodo->dataFimIso(),
            'observacao' => $dados->observacao,
        ]);

        return (int) $afastamento->id;
    }

    public function atualizar(int $feedbackId, AfastamentoParaAtualizar $dados, TenantId $tenantId): bool
    {
        $afastamento = Afastamento::query()
            ->join('feedback_curriculos', 'feedback_curriculos.id', '=', 'afastamentos.feedback_id')
            ->where('afastamentos.id', $dados->id)
            ->where('afastamentos.feedback_id', $feedbackId)
            ->where('feedback_curriculos.empresa_id', $tenantId->valor())
            ->whereNull('feedback_curriculos.deleted_at')
            ->select('afastamentos.*')
            ->first();

        if (! $afastamento) {
            return false;
        }

        $afastamento->fill([
            'motivo' => $dados->motivo,
            'observacao' => $dados->observacao,
            'data_inicio' => $dados->periodo->dataInicioIso(),
            'data_fim' => $dados->periodo->dataFimIso(),
        ]);

        return (bool) $afastamento->save();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function carregarHistoricoComAfastamentos(int $feedbackId, TenantId $tenantId): ?array
    {
        if ($feedbackId <= 0) {
            return null;
        }

        $feedback = FeedbackCurriculo::withoutGlobalScopes()
            ->where('id', $feedbackId)
            ->where('empresa_id', $tenantId->valor())
            ->whereNull('deleted_at')
            ->first(['id', 'curriculo_id', 'empresa_id']);

        if (! $feedback) {
            return null;
        }

        $afastamentos = Afastamento::query()
            ->join('feedback_curriculos', 'feedback_curriculos.id', '=', 'afastamentos.feedback_id')
            ->where('afastamentos.feedback_id', $feedbackId)
            ->where('feedback_curriculos.empresa_id', $tenantId->valor())
            ->whereNull('feedback_curriculos.deleted_at')
            ->select('afastamentos.*')
            ->with('Anexos')
            ->orderBy('afastamentos.id', 'desc')
            ->get();

        return [
            'id' => (int) $feedback->id,
            'curriculo_id' => $feedback->curriculo_id !== null ? (int) $feedback->curriculo_id : null,
            'empresa_id' => (int) $feedback->empresa_id,
            'afastamentos' => $afastamentos->toArray(),
        ];
    }
}
