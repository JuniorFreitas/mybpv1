<?php

declare(strict_types=1);

namespace App\Domain\Recrutamento\Services;

use App\Domain\Recrutamento\Entities\CampoCustomizadoRequisicao;
use App\Domain\Recrutamento\Exceptions\CamposCustomizadosRequisicaoInvalidosException;

final class ValidadorCamposCustomizadosRequisicao
{
    /**
     * @param  list<CampoCustomizadoRequisicao>  $campos
     * @param  array<int|string, mixed>  $valoresInformados
     */
    public function validarObrigatorios(array $campos, array $valoresInformados): void
    {
        $erros = [];

        foreach ($campos as $campo) {
            if (! $campo->obrigatorio()) {
                continue;
            }

            $valor = $valoresInformados[$campo->id()] ?? $valoresInformados[(string) $campo->id()] ?? null;
            if ($valor === null || $valor === '') {
                $erros['custom_values.'.$campo->id()] = ["O campo \"{$campo->label()}\" é obrigatório."];
            }
        }

        if ($erros !== []) {
            throw new CamposCustomizadosRequisicaoInvalidosException($erros);
        }
    }

    /**
     * @param  list<CampoCustomizadoRequisicao>  $campos
     * @param  array<int|string, mixed>  $valoresInformados
     * @return array<string, string>
     */
    public function sanitizar(array $campos, array $valoresInformados): array
    {
        $saida = [];

        foreach ($campos as $campo) {
            $chave = (string) $campo->id();
            $valor = $valoresInformados[$campo->id()] ?? $valoresInformados[$chave] ?? null;

            if ($valor !== null && $valor !== '') {
                $saida[$chave] = is_scalar($valor) ? (string) $valor : (string) json_encode($valor);
            }
        }

        return $saida;
    }
}
