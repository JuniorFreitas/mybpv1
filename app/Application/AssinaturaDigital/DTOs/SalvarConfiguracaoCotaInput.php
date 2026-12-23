<?php

declare(strict_types=1);

namespace App\Application\AssinaturaDigital\DTOs;

final readonly class SalvarConfiguracaoCotaInput
{
    /**
     * @param  array<int, mixed>  $alertaUserIds
     * @param  array<int, mixed>  $alertaGrupoIds
     */
    public function __construct(
        public ?int $limiteMensal,
        public array $alertaUserIds,
        public array $alertaGrupoIds,
    ) {}

    /**
     * @param  array<string, mixed>  $dados
     */
    public static function fromArray(array $dados): self
    {
        $limiteRaw = $dados['limite_assinaturas_mensal'] ?? null;
        $limite = ($limiteRaw === null || $limiteRaw === '') ? null : (int) $limiteRaw;

        return new self(
            limiteMensal: $limite,
            alertaUserIds: is_array($dados['assinatura_alerta_user_ids'] ?? null)
                ? $dados['assinatura_alerta_user_ids']
                : [],
            alertaGrupoIds: is_array($dados['assinatura_alerta_grupo_ids'] ?? null)
                ? $dados['assinatura_alerta_grupo_ids']
                : [],
        );
    }
}
