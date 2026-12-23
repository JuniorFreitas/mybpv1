<?php

declare(strict_types=1);

namespace App\Infrastructure\Recrutamento;

use App\Domain\Recrutamento\Contracts\DadosVagaDescricaoRepository;
use App\Domain\Recrutamento\ValueObjects\FatosVagaParaDescricao;
use App\Domain\Shared\ValueObjects\TenantId;
use App\Models\Municipio;
use App\Models\Sistema;
use App\Models\Vaga;

final class EloquentDadosVagaDescricaoRepository implements DadosVagaDescricaoRepository
{
    public function buscarFatosNoTenant(
        TenantId $tenantId,
        int $vagaId,
        ?int $municipioId,
        ?string $titulo,
    ): ?FatosVagaParaDescricao {
        $vaga = Vaga::withoutGlobalScopes()
            ->where('empresa_id', $tenantId->valor())
            ->where('id', $vagaId)
            ->with(['Categoria', 'Cbo.familia'])
            ->first();

        if (! $vaga instanceof Vaga) {
            return null;
        }

        $municipio = ($municipioId !== null && $municipioId > 0)
            ? Municipio::query()->find($municipioId)
            : null;

        return new FatosVagaParaDescricao(
            tituloVaga: $titulo,
            cargo: $vaga->nome,
            cbo: $vaga->Cbo?->titulo,
            resumoOcupacao: $vaga->Cbo?->familia?->descricao_sumaria,
            cidade: $municipio?->nome,
            uf: $municipio?->uf,
        );
    }

    public function empresaHabilitouIa(TenantId $tenantId): bool
    {
        return Sistema::descricaoVagaIaHabilitada($tenantId->valor());
    }
}
