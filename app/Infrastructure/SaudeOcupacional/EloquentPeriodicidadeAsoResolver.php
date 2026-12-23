<?php

declare(strict_types=1);

namespace App\Infrastructure\SaudeOcupacional;

use App\Domain\SaudeOcupacional\Contracts\PeriodicidadeAsoResolver;
use App\Domain\SaudeOcupacional\Enums\UnidadePeriodicidadeAso;
use App\Domain\SaudeOcupacional\ValueObjects\PeriodicidadeAso;
use App\Domain\Shared\ValueObjects\TenantId;
use App\Models\EmpresaExameTipoPeriodicidade;
use App\Models\ExameTipo;

final class EloquentPeriodicidadeAsoResolver implements PeriodicidadeAsoResolver
{
    public function resolverParaTipo(TenantId $tenantId, ?int $exameTipoId): ?PeriodicidadeAso
    {
        if ($exameTipoId === null || $exameTipoId <= 0) {
            return PeriodicidadeAso::padrao();
        }

        $ehDemissional = ExameTipo::query()
            ->where('id', $exameTipoId)
            ->where('label', ExameTipo::LABEL_DEMISSIONAL)
            ->exists();

        if ($ehDemissional) {
            return null;
        }

        $config = EmpresaExameTipoPeriodicidade::withoutGlobalScopes()
            ->where('empresa_id', $tenantId->valor())
            ->where('exame_tipo_id', $exameTipoId)
            ->first(['unidade', 'valor']);

        if (! $config instanceof EmpresaExameTipoPeriodicidade) {
            return PeriodicidadeAso::padrao();
        }

        return PeriodicidadeAso::from(
            UnidadePeriodicidadeAso::fromInput((string) $config->unidade),
            (int) $config->valor,
        );
    }
}
