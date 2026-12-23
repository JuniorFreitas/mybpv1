<?php

declare(strict_types=1);

namespace App\Infrastructure\Cih;

use App\Domain\Cih\Contracts\CihAprovacaoRepository;
use App\Domain\Cih\Entities\AprovacaoCihResultado;
use App\Domain\Cih\Exceptions\CihNaoEncontradoException;
use App\Domain\Cih\ValueObjects\DecisaoAprovacaoCih;
use App\Domain\Shared\ValueObjects\TenantId;
use App\Models\Cih;

final class EloquentCihAprovacaoRepository implements CihAprovacaoRepository
{
    public function registrarAprovacao(
        TenantId $tenantId,
        int $cihId,
        int $usuarioId,
        DecisaoAprovacaoCih $decisao,
        string $dataHoraIso,
    ): AprovacaoCihResultado {
        $cih = Cih::withoutGlobalScopes()
            ->where('empresa_id', $tenantId->valor())
            ->where('id', $cihId)
            ->whereNull('deleted_at')
            ->lockForUpdate()
            ->first();

        if (! $cih instanceof Cih) {
            throw new CihNaoEncontradoException('CIH não encontrada.');
        }

        if ($decisao->ehEtapaRh()) {
            $cih->update([
                'user_rh_id' => $usuarioId,
                'data_aprovacao_rh' => $dataHoraIso,
                'obs_rh' => $decisao->observacao(),
                'resposta_rh' => $decisao->decisao(),
            ]);
        } else {
            $cih->update([
                'user_aprovacao_id' => $usuarioId,
                'data_aprovacao' => $dataHoraIso,
                'obs_aprovacao' => $decisao->observacao(),
                'status' => $decisao->decisao(),
            ]);
        }

        return new AprovacaoCihResultado(
            (int) $cih->id,
            $tenantId,
            $decisao->etapa(),
            $decisao->decisao(),
            $usuarioId,
            $dataHoraIso,
        );
    }
}
