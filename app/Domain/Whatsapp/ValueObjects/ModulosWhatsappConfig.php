<?php

declare(strict_types=1);

namespace App\Domain\Whatsapp\ValueObjects;

use App\Domain\Whatsapp\Enums\TipoMensagemWhatsapp;

final class ModulosWhatsappConfig
{
    /**
     * @return array<string, bool>
     */
    public static function padraoHabilitados(): array
    {
        $modulos = [];

        foreach (TipoMensagemWhatsapp::modulosLista() as $modulo) {
            $modulos[$modulo] = true;
        }

        return $modulos;
    }

    /**
     * @param  array<int|string, mixed>  $modulos
     * @return array<string, bool>
     */
    public static function normalizar(array $modulos): array
    {
        $normalizado = self::padraoHabilitados();
        $listaValida = TipoMensagemWhatsapp::modulosLista();

        foreach ($modulos as $chave => $valor) {
            if (is_array($valor) && array_key_exists('modulo', $valor)) {
                $modulo = (string) $valor['modulo'];
                $normalizado[$modulo] = filter_var($valor['habilitado'] ?? $valor['receber'] ?? true, FILTER_VALIDATE_BOOLEAN);

                continue;
            }

            if (is_string($chave) && in_array($chave, $listaValida, true)) {
                $normalizado[$chave] = filter_var($valor, FILTER_VALIDATE_BOOLEAN);
            }
        }

        return $normalizado;
    }
}
