<?php

declare(strict_types=1);

namespace App\Infrastructure\Movimentacao;

use App\Domain\Movimentacao\Contracts\MovimentacaoAprovacaoRepository;
use App\Domain\Movimentacao\Enums\TipoMovimentacao;
use App\Domain\Movimentacao\ValueObjects\DecisaoAprovacao;
use App\Domain\Movimentacao\ValueObjects\LoteAprovacaoIds;
use App\Domain\Shared\ValueObjects\TenantId;
use App\Models\DemissaoPrevista;
use App\Models\Ferias;
use App\Models\IntermitenteFixoPrevista;
use App\Models\MudancaCargo;
use App\Models\TransferenciaPrevista;
use App\Models\ValorExtraPrevista;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

final class EloquentMovimentacaoAprovacaoRepository implements MovimentacaoAprovacaoRepository
{
    /**
     * @param  (callable(int, ?string, object): ?string)|null  $resolverObservacao
     */
    public function atualizarStatusGestorEmLote(
        TipoMovimentacao $tipo,
        LoteAprovacaoIds $lote,
        DecisaoAprovacao $decisao,
        TenantId $tenantId,
        ?callable $resolverObservacao = null,
    ): int {
        $meta = $this->mapaTipo($tipo);
        $atualizados = 0;

        foreach ($lote->ids() as $id) {
            $registro = $this->buscarParaAtualizacao($meta, $id, $tenantId);
            if (! $registro) {
                continue;
            }

            $observacao = $resolverObservacao !== null
                ? $resolverObservacao((int) $registro->id, $decisao->observacao, $registro)
                : $decisao->observacao;

            $registro->update([
                $meta['user_col'] => $decisao->aprovadorId,
                $meta['data_col'] => $decisao->dataHoraBanco(),
                $meta['obs_col'] => $observacao,
                $meta['status_col'] => $decisao->status->value,
            ]);

            $atualizados++;
        }

        return $atualizados;
    }

    public function gestoresEscolhidos(
        TipoMovimentacao $tipo,
        LoteAprovacaoIds $lote,
        TenantId $tenantId,
    ): array {
        $meta = $this->mapaTipo($tipo);
        $gestores = [];

        foreach ($lote->ids() as $id) {
            $registro = $this->buscarParaAtualizacao($meta, $id, $tenantId);
            if ($registro) {
                $gestores[] = $registro->gestor_id !== null ? (int) $registro->gestor_id : null;
            }
        }

        return $gestores;
    }

    public function registrarAprovacaoExtra(
        TipoMovimentacao $tipo,
        int $solicitacaoId,
        DecisaoAprovacao $decisao,
        TenantId $tenantId,
    ): bool {
        if ($solicitacaoId <= 0) {
            return false;
        }

        $meta = $this->mapaTipo($tipo);
        $registro = $this->buscarParaAtualizacao($meta, $solicitacaoId, $tenantId);
        if (! $registro) {
            return false;
        }

        $registro->update([
            'aprovacao_extra_id' => $decisao->aprovadorId,
            'data_aprovacao_extra' => $decisao->dataHoraBanco(),
            'obs_aprovacao_extra' => $decisao->observacao,
            'status_aprovacao_extra' => $decisao->status->value,
        ]);

        return true;
    }

    /**
     * @return array{model: class-string<Model>, user_col: string, data_col: string, status_col: string, obs_col: string, soft_deletes: bool}
     */
    private function mapaTipo(TipoMovimentacao $tipo): array
    {
        return match ($tipo) {
            TipoMovimentacao::DEMISSAO => [
                'model' => DemissaoPrevista::class,
                'status_col' => 'status_aprovacao',
                'user_col' => 'user_aprovacao_id',
                'data_col' => 'data_aprovacao',
                'obs_col' => 'obs_aprovacao',
                'soft_deletes' => false,
            ],
            TipoMovimentacao::FERIAS => [
                'model' => Ferias::class,
                'status_col' => 'status_aprovacao_gestor',
                'user_col' => 'gestor_aprovacao_id',
                'data_col' => 'data_aprovacao_gestor',
                'obs_col' => 'obs_gestor',
                'soft_deletes' => true,
            ],
            TipoMovimentacao::VALOR_EXTRA => [
                'model' => ValorExtraPrevista::class,
                'status_col' => 'status_aprovacao',
                'user_col' => 'user_aprovacao_id',
                'data_col' => 'data_aprovacao',
                'obs_col' => 'obs_aprovacao',
                'soft_deletes' => false,
            ],
            TipoMovimentacao::INTERMITENTE_FIXO => [
                'model' => IntermitenteFixoPrevista::class,
                'status_col' => 'status_aprovacao',
                'user_col' => 'user_aprovacao_id',
                'data_col' => 'data_aprovacao',
                'obs_col' => 'obs_aprovacao',
                'soft_deletes' => true,
            ],
            TipoMovimentacao::TRANSFERENCIA => [
                'model' => TransferenciaPrevista::class,
                'status_col' => 'status_aprovacao',
                'user_col' => 'user_aprovacao_id',
                'data_col' => 'data_aprovacao',
                'obs_col' => 'obs_aprovacao',
                'soft_deletes' => false,
            ],
            TipoMovimentacao::MUDANCA_CARGO => [
                'model' => MudancaCargo::class,
                'status_col' => 'status_aprovacao_gestor',
                'user_col' => 'gestor_aprovacao_id',
                'data_col' => 'data_aprovacao_gestor',
                'obs_col' => 'obs_gestor',
                'soft_deletes' => true,
            ],
            default => throw new InvalidArgumentException("Tipo de movimentação não suportado: {$tipo->value}"),
        };
    }

    /**
     * @param  array{model: class-string<Model>, user_col: string, data_col: string, status_col: string, obs_col: string, soft_deletes: bool}  $meta
     */
    private function buscarParaAtualizacao(array $meta, int $id, TenantId $tenantId): ?Model
    {
        /** @var class-string<Model> $modelClass */
        $modelClass = $meta['model'];

        $query = $modelClass::withoutGlobalScopes()
            ->where('empresa_id', $tenantId->valor())
            ->whereKey($id);

        if ($meta['soft_deletes']) {
            $query->whereNull('deleted_at');
        }

        return $query->lockForUpdate()->first();
    }
}
