<?php

namespace Database\Factories;

use Faker\Generator;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;

/**
 * E2-05 — Base das factories do núcleo: Faker em pt_BR (nomes, CPF e CNPJ fictícios com dígito válido),
 * independente do `app.faker_locale`.
 *
 * As tabelas vêm de `Tests\Support\EsquemaNucleo` (colunas reais do MySQL).
 *
 * @template TModel of Model
 *
 * @extends Factory<TModel>
 */
abstract class FabricaBase extends Factory
{
    protected function withFaker(): Generator
    {
        return \Faker\Factory::create('pt_BR');
    }

    /** Id da empresa (o usuário do tipo Empresa e o cliente têm o mesmo id). */
    protected static function idEmpresa(Model|int $empresa): int
    {
        return $empresa instanceof Model ? (int) $empresa->getKey() : $empresa;
    }
}
