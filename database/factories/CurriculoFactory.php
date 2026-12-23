<?php

namespace Database\Factories;

use App\Models\Curriculo;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * E2-05 — Currículo de uma pessoa. O id é o do usuário (`curriculos.id = users.id`), criado junto
 * como Candidato da empresa.
 *
 *     CurriculoFactory::new()->daEmpresa($empresa)->create();
 *
 * @extends FabricaBase<Curriculo>
 */
class CurriculoFactory extends FabricaBase
{
    protected $model = Curriculo::class;

    public function definition(): array
    {
        return [
            'id' => UserFactory::new()->candidato(),
            'nome' => fn (array $a) => self::usuario($a['id'])->nome,
            'email' => fn (array $a) => self::usuario($a['id'])->login,
            'cpf' => $this->faker->cpf(),
            'nascimento' => $this->faker->dateTimeBetween('-50 years', '-18 years')->format('Y-m-d'),
            'sexo' => $this->faker->randomElement(['Masculino', 'Feminino']),
            'municipio' => 'São Luís',
            'uf' => 'MA',
        ];
    }

    public function daEmpresa(Model|int $empresa): static
    {
        return $this->state(['id' => UserFactory::new()->candidato()->daEmpresa($empresa)]);
    }

    /** Pessoa que já é funcionário (vínculo `Funcionario`). */
    public function funcionario(Model|int $empresa): static
    {
        return $this->state(['id' => UserFactory::new()->daEmpresa($empresa)]);
    }

    private static function usuario(int $id): User
    {
        return User::withoutGlobalScopes()->findOrFail($id);
    }
}
