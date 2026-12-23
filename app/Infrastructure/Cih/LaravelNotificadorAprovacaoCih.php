<?php

declare(strict_types=1);

namespace App\Infrastructure\Cih;

use App\Domain\Cih\Contracts\NotificadorAprovacaoCih;
use App\Domain\Cih\Entities\AprovacaoCihResultado;
use App\Jobs\Admissao\Apontamento\Cih\JobCihAprovarReprovar;
use App\Models\AreaEtiqueta;
use App\Models\Cih;
use App\Models\CihTag;
use App\Models\Cliente;

final class LaravelNotificadorAprovacaoCih implements NotificadorAprovacaoCih
{
    public function notificar(AprovacaoCihResultado $resultado, ?string $modeloCihConfig): void
    {
        $tenantId = $resultado->tenantId();

        $cih = Cih::withoutGlobalScopes()
            ->where('empresa_id', $tenantId->valor())
            ->where('id', $resultado->cihId())
            ->whereNull('deleted_at')
            ->with([
                'ResponsavelAprovacao:id,nome,login',
                'RhAprovacao:id,nome,login',
                'ResponsavelLancamento:id,nome,login',
                'CentroDeCusto:id,label',
            ])
            ->first();

        if (! $cih instanceof Cih) {
            return;
        }

        $empresa = Cliente::withoutGlobalScopes()
            ->where('id', $tenantId->valor())
            ->select(['id', 'razao_social', 'apelido'])
            ->first();

        $aprovador = $resultado->etapa()->value === 'rh'
            ? $cih->RhAprovacao
            : $cih->ResponsavelAprovacao;

        $tagLabel = $cih->outra_tag ?? '';
        if ((int) ($cih->tag_id ?? 0) !== 0) {
            $tag = CihTag::withoutGlobalScopes()
                ->where('empresa_id', $tenantId->valor())
                ->where('id', (int) $cih->tag_id)
                ->first();
            $tagLabel = $tag?->label ?? $tagLabel;
        }

        $jobDados = [
            'empresa_id' => $tenantId->valor(),
            'empresa' => $empresa,
            'nome_de' => $aprovador?->nome ?? '',
            'email_de' => $aprovador?->login ?? '',
            'nome_para' => $cih->ResponsavelLancamento?->nome ?? '',
            'email_para' => $cih->ResponsavelLancamento?->login ?? '',
            'tipo' => $tagLabel,
            'status' => ucfirst($resultado->decisao()),
            'cih_id' => (int) $cih->id,
        ];

        if ($modeloCihConfig === Cih::CONFIG_CENTRO_DE_CUSTO) {
            $jobDados['centro_de_custo'] = $cih->CentroDeCusto?->label ?? '';
        } else {
            $areaLabel = $cih->outra_area ?? '';
            if ((int) ($cih->area_id ?? 0) !== 0) {
                $area = AreaEtiqueta::withoutGlobalScopes()
                    ->where('empresa_id', $tenantId->valor())
                    ->where('id', (int) $cih->area_id)
                    ->first();
                $areaLabel = $area?->label ?? $areaLabel;
            }
            $jobDados['area'] = $areaLabel;
        }

        JobCihAprovarReprovar::dispatch($jobDados);
    }
}
