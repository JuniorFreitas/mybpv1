<?php

declare(strict_types=1);

namespace App\Infrastructure\Identidade;

use App\Domain\Identidade\Contracts\PapelRepository;
use App\Domain\Identidade\Entities\PapelSnapshot;
use App\Domain\Identidade\Exceptions\PapelNaoEncontradoException;
use App\Domain\Identidade\ValueObjects\DadosPapel;
use App\Domain\Shared\ValueObjects\TenantId;
use App\Models\Habilidade;
use App\Models\Papel;
use Illuminate\Support\Facades\DB;

final class EloquentPapelRepository implements PapelRepository
{
    public function buscarPorIdNoTenant(TenantId $tenantId, int $papelId): ?PapelSnapshot
    {
        $modelo = Papel::query()
            ->where('empresa_id', $tenantId->valor())
            ->where('id', $papelId)
            ->first();

        return $modelo instanceof Papel ? $this->toSnapshot($modelo) : null;
    }

    public function listarIdsHabilidadesDoMasterNoTenant(TenantId $tenantId): array
    {
        $master = Papel::query()
            ->where('empresa_id', $tenantId->valor())
            ->where('master', true)
            ->first();

        if (! $master instanceof Papel) {
            return [];
        }

        return $master->habilidades()
            ->pluck('habilidades.id')
            ->map(static fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    public function buscarIdHabilidadePorNome(string $nome): ?int
    {
        $id = Habilidade::query()->where('nome', $nome)->value('id');

        return $id !== null ? (int) $id : null;
    }

    public function criarComHabilidades(TenantId $tenantId, DadosPapel $dados, array $habilidadeIds): int
    {
        $papel = Papel::create([
            'nome' => $dados->nome,
            'descricao' => $dados->descricao,
            'email' => $dados->email,
            'ativo' => $dados->ativo,
            'empresa_id' => $tenantId->valor(),
            'master' => false,
        ]);

        if ($habilidadeIds !== []) {
            $papel->habilidades()->attach($habilidadeIds);
        }

        return (int) $papel->id;
    }

    public function atualizarComHabilidades(
        TenantId $tenantId,
        int $papelId,
        DadosPapel $dados,
        array $habilidadeIds,
    ): void {
        $papel = $this->buscarMutavelComLock($tenantId, $papelId);

        $papel->update([
            'nome' => $dados->nome,
            'descricao' => $dados->descricao,
            'email' => $dados->email,
            'ativo' => $dados->ativo,
            'empresa_id' => $tenantId->valor(),
            'master' => false,
        ]);

        $papel->habilidades()->sync($habilidadeIds);
    }

    public function alternarAtivo(TenantId $tenantId, int $papelId): bool
    {
        $papel = $this->buscarMutavelComLock($tenantId, $papelId);
        $papel->ativo = ! $papel->ativo;
        $papel->save();

        return (bool) $papel->ativo;
    }

    public function excluir(TenantId $tenantId, int $papelId): void
    {
        $papel = $this->buscarMutavelComLock($tenantId, $papelId);
        $papel->habilidades()->detach();
        $papel->delete();
    }

    public function contarUsuariosVinculadosPorPapel(TenantId $tenantId, array $papelIds): array
    {
        if ($papelIds === []) {
            return [];
        }

        return DB::table('users')
            ->where('empresa_id', $tenantId->valor())
            ->whereNull('deleted_at')
            ->whereIn('grupo_id', $papelIds)
            ->groupBy('grupo_id')
            ->select('grupo_id', DB::raw('COUNT(*) as total'))
            ->pluck('total', 'grupo_id')
            ->mapWithKeys(static fn ($total, $grupoId): array => [(int) $grupoId => (int) $total])
            ->all();
    }

    private function buscarMutavelComLock(TenantId $tenantId, int $papelId): Papel
    {
        $papel = Papel::query()
            ->where('empresa_id', $tenantId->valor())
            ->where('id', $papelId)
            ->lockForUpdate()
            ->first();

        if (! $papel instanceof Papel) {
            throw new PapelNaoEncontradoException('Papel não encontrado.');
        }

        $this->toSnapshot($papel)->validarMutavelNoTenant($tenantId);

        return $papel;
    }

    private function toSnapshot(Papel $modelo): PapelSnapshot
    {
        return new PapelSnapshot(
            id: (int) $modelo->id,
            tenantId: TenantId::fromInt((int) $modelo->empresa_id),
            nome: (string) $modelo->nome,
            descricao: (string) ($modelo->descricao ?? ''),
            ativo: (bool) $modelo->ativo,
            master: (bool) $modelo->master,
        );
    }
}
