<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\LazyCollection;

/**
 * Percorre uma consulta de exportação em blocos, para a memória não crescer com o total de registros.
 * O desempate pela chave evita repetir ou pular registros entre um bloco e outro.
 */
final class EmBlocos
{
    public const TAMANHO = 500;

    public static function de(Builder $consulta, int $tamanho = self::TAMANHO): LazyCollection
    {
        return $consulta->orderBy($consulta->getModel()->getQualifiedKeyName())->lazy($tamanho);
    }
}
