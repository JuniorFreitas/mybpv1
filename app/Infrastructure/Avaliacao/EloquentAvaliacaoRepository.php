<?php

declare(strict_types=1);

namespace App\Infrastructure\Avaliacao;

use App\Domain\Avaliacao\Contracts\AvaliacaoRepository;
use App\Domain\Avaliacao\Entities\AvaliacaoSnapshot;
use App\Domain\Avaliacao\Enums\StatusAvaliacao;
use App\Domain\Avaliacao\Exceptions\AvaliacaoNaoEncontradaException;
use App\Domain\Avaliacao\ValueObjects\DataPrazoAvaliacao;
use App\Domain\Avaliacao\ValueObjects\MotivoProrrogacaoAvaliacao;
use App\Domain\Shared\ValueObjects\TenantId;
use App\Models\Avaliacao;
use App\Models\AvaliacaoProrrogacao;
use Illuminate\Support\Facades\Cache;

final class EloquentAvaliacaoRepository implements AvaliacaoRepository
{
    public function buscarPorIdNoTenant(TenantId $tenantId, int $avaliacaoId): ?AvaliacaoSnapshot
    {
        $modelo = Avaliacao::withoutGlobalScopes()
            ->where('empresa_id', $tenantId->valor())
            ->where('id', $avaliacaoId)
            ->first();

        return $modelo instanceof Avaliacao ? $this->toSnapshot($modelo) : null;
    }

    public function criar(TenantId $tenantId, array $atributosPermitidos): int
    {
        unset($atributosPermitidos['empresa_id']);
        $atributosPermitidos['empresa_id'] = $tenantId->valor();

        $modelo = Avaliacao::create($atributosPermitidos);

        return (int) $modelo->id;
    }

    public function atualizar(TenantId $tenantId, int $avaliacaoId, array $atributosPermitidos): void
    {
        unset($atributosPermitidos['empresa_id']);

        $modelo = Avaliacao::withoutGlobalScopes()
            ->where('empresa_id', $tenantId->valor())
            ->where('id', $avaliacaoId)
            ->lockForUpdate()
            ->first();

        if (! $modelo instanceof Avaliacao) {
            throw new AvaliacaoNaoEncontradaException('Avaliação não encontrada.');
        }

        $modelo->update($atributosPermitidos);
    }

    public function reabrirEProrrogar(
        TenantId $tenantId,
        int $avaliacaoId,
        int $usuarioId,
        MotivoProrrogacaoAvaliacao $motivo,
        DataPrazoAvaliacao $novaDataFim,
    ): array {
        $modelo = Avaliacao::withoutGlobalScopes()
            ->where('empresa_id', $tenantId->valor())
            ->where('id', $avaliacaoId)
            ->lockForUpdate()
            ->first();

        if (! $modelo instanceof Avaliacao) {
            throw new AvaliacaoNaoEncontradaException('Avaliação não encontrada.');
        }

        $snapshot = $this->toSnapshot($modelo);
        $snapshot->validarElegivelParaReabertura();

        $statusAnterior = $snapshot->status;
        $prazoAnterior = $snapshot->dataFimPrazoRaw;

        $modelo->update([
            'status' => StatusAvaliacao::ABERTA->value,
            'data_fim_prazo' => $novaDataFim->formatoBr(),
        ]);

        $historico = AvaliacaoProrrogacao::create([
            'empresa_id' => $tenantId->valor(),
            'avaliacao_id' => $modelo->id,
            'user_id' => $usuarioId,
            'status_anterior' => $statusAnterior,
            'status_novo' => StatusAvaliacao::ABERTA->value,
            'data_fim_prazo_anterior' => $prazoAnterior,
            'data_fim_prazo_nova' => $novaDataFim->formatoFimDiaIso(),
            'motivo' => $motivo->valor(),
        ]);

        Cache::forget('lista_av_grp_ano_'.$tenantId->valor());

        return [
            'prorrogacao_id' => (int) $historico->id,
            'status_anterior' => $statusAnterior,
            'status_novo' => StatusAvaliacao::ABERTA->value,
        ];
    }

    private function toSnapshot(Avaliacao $modelo): AvaliacaoSnapshot
    {
        return new AvaliacaoSnapshot(
            id: (int) $modelo->id,
            tenantId: TenantId::fromInt((int) $modelo->empresa_id),
            status: (string) $modelo->status,
            dataInicioPrazoRaw: $modelo->getRawOriginal('data_inicio_prazo') !== null
                ? (string) $modelo->getRawOriginal('data_inicio_prazo')
                : null,
            dataFimPrazoRaw: $modelo->getRawOriginal('data_fim_prazo') !== null
                ? (string) $modelo->getRawOriginal('data_fim_prazo')
                : null,
        );
    }
}
