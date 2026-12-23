<?php

declare(strict_types=1);

namespace App\Infrastructure\Cih;

use App\Domain\Cih\Contracts\TipoCihRepository;
use App\Domain\Cih\Entities\TipoCihRegistro;
use App\Domain\Cih\Exceptions\TipoCihNaoEncontradoException;
use App\Domain\Cih\ValueObjects\LabelTipoCih;
use App\Domain\Shared\ValueObjects\TenantId;
use App\Models\CihTag;

final class EloquentTipoCihRepository implements TipoCihRepository
{
    public function existeLabelNoTenant(TenantId $tenantId, LabelTipoCih $label, ?int $ignorarId = null): bool
    {
        $query = CihTag::withoutGlobalScopes()
            ->where('empresa_id', $tenantId->valor())
            ->where('label', $label->valor());

        if ($ignorarId !== null) {
            $query->where('id', '!=', $ignorarId);
        }

        return $query->exists();
    }

    public function criar(TenantId $tenantId, LabelTipoCih $label, bool $anexoObrigatorio = false): TipoCihRegistro
    {
        $modelo = new CihTag([
            'empresa_id' => $tenantId->valor(),
            'label' => $label->valor(),
            'ativo' => true,
            'anexo_obrigatorio' => $anexoObrigatorio,
        ]);
        $modelo->save();

        return $this->toEntity($modelo);
    }

    public function atualizar(
        TenantId $tenantId,
        int $tipoCihId,
        LabelTipoCih $label,
        ?bool $anexoObrigatorio = null,
    ): TipoCihRegistro {
        $modelo = CihTag::withoutGlobalScopes()
            ->where('empresa_id', $tenantId->valor())
            ->where('id', $tipoCihId)
            ->lockForUpdate()
            ->first();

        if (! $modelo instanceof CihTag) {
            throw new TipoCihNaoEncontradoException('Tipo de CIH não encontrado.');
        }

        $modelo->label = $label->valor();
        if ($anexoObrigatorio !== null) {
            $modelo->anexo_obrigatorio = $anexoObrigatorio;
        }
        $modelo->save();

        return $this->toEntity($modelo);
    }

    public function alternarAtivo(TenantId $tenantId, int $tipoCihId): TipoCihRegistro
    {
        $modelo = CihTag::withoutGlobalScopes()
            ->where('empresa_id', $tenantId->valor())
            ->where('id', $tipoCihId)
            ->lockForUpdate()
            ->first();

        if (! $modelo instanceof CihTag) {
            throw new TipoCihNaoEncontradoException('Tipo de CIH não encontrado.');
        }

        $modelo->ativo = ! (bool) $modelo->ativo;
        $modelo->save();

        return $this->toEntity($modelo);
    }

    private function toEntity(CihTag $modelo): TipoCihRegistro
    {
        return new TipoCihRegistro(
            (int) $modelo->id,
            TenantId::fromInt((int) $modelo->empresa_id),
            LabelTipoCih::fromString((string) $modelo->label),
            (bool) $modelo->ativo,
            (bool) $modelo->anexo_obrigatorio,
        );
    }
}
