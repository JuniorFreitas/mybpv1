<?php

declare(strict_types=1);

namespace App\Domain\Identidade\Services;

final class FiltroHabilidadesPermitidas
{
    public const HABILIDADE_OBRIGATORIA = 'usuario_alterar-senha';

    /**
     * @param  array<int, mixed>  $listaDeHabilidades
     * @return list<int>
     */
    public static function extrairIdsMarcados(array $listaDeHabilidades): array
    {
        $ids = [];

        foreach ($listaDeHabilidades as $habilidade) {
            if (! is_array($habilidade)) {
                continue;
            }

            $acesso = $habilidade['acesso'] ?? false;
            if ($acesso !== true && $acesso != 'true') {
                continue;
            }

            $id = (int) ($habilidade['id'] ?? 0);
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }

        return array_values($ids);
    }

    /**
     * @param  list<int>  $idsSolicitados
     * @param  list<int>  $idsTetoMaster
     * @return list<int>
     */
    public static function aplicarTetoMasterEObrigatoria(
        array $idsSolicitados,
        array $idsTetoMaster,
        ?int $idObrigatoria,
    ): array {
        $permitidos = $idsTetoMaster === []
            ? []
            : array_values(array_intersect($idsSolicitados, $idsTetoMaster));

        if ($idObrigatoria !== null && $idObrigatoria > 0 && ! in_array($idObrigatoria, $permitidos, true)) {
            $permitidos[] = $idObrigatoria;
        }

        return array_values(array_unique(array_map('intval', $permitidos)));
    }
}
