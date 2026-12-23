<?php

declare(strict_types=1);

namespace App\Infrastructure\Treinamento;

use App\Domain\Shared\ValueObjects\TenantId;
use App\Domain\Treinamento\Contracts\PadraoTreinamentoRepository;
use App\Domain\Treinamento\Exceptions\PadraoTreinamentoNaoEncontradoException;
use App\Domain\Treinamento\ValueObjects\DadosPadraoTreinamento;
use App\Models\CarteiraTreinamento;
use App\Models\ClienteFilial;
use App\Models\EtiquetaBloqueio;
use App\Models\PadraoTreinamento;
use App\Models\Vencimento;

final class EloquentPadraoTreinamentoRepository implements PadraoTreinamentoRepository
{
    public function existeNoTenant(TenantId $tenantId, int $padraoId): bool
    {
        return PadraoTreinamento::withoutGlobalScopes()
            ->where('empresa_id', $tenantId->valor())
            ->where('id', $padraoId)
            ->exists();
    }

    public function carteiraVisivelNoTenant(TenantId $tenantId, int $carteiraId): bool
    {
        return CarteiraTreinamento::query()
            ->where('id', $carteiraId)
            ->visiveisParaEmpresa($tenantId->valor())
            ->exists();
    }

    public function etiquetaVisivelNoTenant(TenantId $tenantId, int $etiquetaId): bool
    {
        return EtiquetaBloqueio::query()
            ->where('id', $etiquetaId)
            ->visiveisParaEmpresa($tenantId->valor())
            ->exists();
    }

    public function filtrarFiliaisAtivasDoTenant(TenantId $tenantId, array $filialIds): array
    {
        if ($filialIds === []) {
            return [];
        }

        return ClienteFilial::query()
            ->where('empresa_id', $tenantId->valor())
            ->where('ativo', true)
            ->whereIn('id', $filialIds)
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    public function filtrarVencimentosDoTenant(TenantId $tenantId, array $vencimentoIds): array
    {
        if ($vencimentoIds === []) {
            return [];
        }

        return Vencimento::withoutGlobalScopes()
            ->where('empresa_id', $tenantId->valor())
            ->whereIn('id', $vencimentoIds)
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    public function slugExisteNoTenant(TenantId $tenantId, string $slug): bool
    {
        return PadraoTreinamento::withoutGlobalScopes()
            ->where('empresa_id', $tenantId->valor())
            ->where('slug', $slug)
            ->exists();
    }

    public function criar(TenantId $tenantId, DadosPadraoTreinamento $dados, string $slug): int
    {
        $atributos = $dados->atributosPersistiveis();
        $atributos['empresa_id'] = $tenantId->valor();
        $atributos['slug'] = $slug;

        $padrao = PadraoTreinamento::create($atributos);
        $this->sincronizarRelacionamentos($padrao, $dados);

        return (int) $padrao->id;
    }

    public function atualizar(TenantId $tenantId, int $padraoId, DadosPadraoTreinamento $dados): void
    {
        $padrao = PadraoTreinamento::withoutGlobalScopes()
            ->where('empresa_id', $tenantId->valor())
            ->where('id', $padraoId)
            ->lockForUpdate()
            ->first();

        if (! $padrao instanceof PadraoTreinamento) {
            throw new PadraoTreinamentoNaoEncontradoException('Padrão de treinamento não encontrado.');
        }

        $padrao->update($dados->atributosPersistiveis());
        $this->sincronizarRelacionamentos($padrao, $dados);
    }

    private function sincronizarRelacionamentos(PadraoTreinamento $padrao, DadosPadraoTreinamento $dados): void
    {
        $padrao->Lotacoes()->delete();
        foreach ($dados->lotacoes as $lotacao) {
            $padrao->Lotacoes()->create($lotacao->toArray());
        }

        $padrao->Vencimentos()->sync($dados->vencimentoIds);
    }
}
