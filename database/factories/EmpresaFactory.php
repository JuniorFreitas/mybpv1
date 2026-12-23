<?php

namespace Database\Factories;

use App\Models\Cliente;
use App\Models\User;

/**
 * E2-05 — Empresa cliente do MyBPIN: o usuário do tipo Empresa (`empresa_id = id`) e a linha em
 * `clientes` com o mesmo id, como no banco real.
 *
 *     $empresa = EmpresaFactory::new()->create();       // Cliente
 *     UserFactory::new()->daEmpresa($empresa)->create();
 *
 * @extends FabricaBase<Cliente>
 */
class EmpresaFactory extends FabricaBase
{
    protected $model = Cliente::class;

    public function definition(): array
    {
        $razao = $this->faker->company();

        return [
            'id' => UserFactory::new()->empresa()->state(['nome' => $razao]),
            'tipo_cliente' => 'Cliente',
            'tipo' => Cliente::TIPO_PESSOA_JURIDICA,
            'razao_social' => $razao,
            'nome_fantasia' => $razao,
            'apelido' => strtoupper($this->faker->unique()->lexify('empresa????')),
            'cnpj' => $this->faker->cnpj(),
            'area_id' => 1,
            'municipio' => 'São Luís',
            'uf' => 'MA',
            'ativo' => true,
        ];
    }

    /** O usuário do tipo Empresa (mesmo id do cliente). */
    public static function usuario(Cliente $empresa): User
    {
        return User::withoutGlobalScopes()->findOrFail($empresa->getKey());
    }
}
