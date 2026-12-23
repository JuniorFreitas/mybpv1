<?php

declare(strict_types=1);

namespace App\Domain\Movimentacao\Entities;

use App\Domain\Movimentacao\Enums\TipoMovimentacao;
use App\Domain\Shared\ValueObjects\TenantId;

final readonly class ConfiguracaoAprovacaoExtra
{
    /**
     * @param  list<int>  $usuariosAutorizados
     */
    public function __construct(
        public TenantId $tenantId,
        public TipoMovimentacao $tipo,
        public string $nomeAprovacao,
        public bool $ativo,
        public array $usuariosAutorizados = [],
    ) {}

    public function usuarioNaListaAutorizada(int $usuarioId): bool
    {
        return $this->ativo
            && $usuarioId > 0
            && in_array($usuarioId, $this->usuariosAutorizados, true);
    }
}
