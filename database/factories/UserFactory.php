<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;

/**
 * E2-05 — Usuário (vínculo de uma pessoa com uma empresa, ou a própria empresa).
 *
 * Antes preenchia `name`, `email` e `email_verified_at`, colunas que `users` não tem; nada usava.
 *
 * - `daEmpresa($empresa)`: vínculo com a empresa (todo usuário comum tem `empresa_id`).
 * - `empresa()`: a conta da empresa (`tipo = Empresa`, `empresa_id = id`); use `EmpresaFactory`, que
 *   cria também o cliente.
 * - `exigeTrocaDeSenha()`: o hook `creating` de `User` sempre liga `require_password_reset`; a factory
 *   desliga depois de criar, para o login dos testes não cair na troca de senha.
 *
 * @extends FabricaBase<User>
 */
class UserFactory extends FabricaBase
{
    /** Senha de todos os usuários das factories (só testes). */
    public const SENHA = 'senha-de-teste';

    protected $model = User::class;

    private static ?string $hash = null;

    public function definition(): array
    {
        return [
            'nome' => $this->faker->name(),
            'login' => $this->faker->unique()->safeEmail(),
            'password' => self::$hash ??= Hash::make(self::SENHA),
            'tipo' => User::FUNCIONARIO,
            'ativo' => true,
            'temp' => false,
            'empresa_id' => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (User $user) {
            $ajustes = [];
            if ($user->tipo === User::EMPRESA && (int) $user->empresa_id !== (int) $user->id) {
                $ajustes['empresa_id'] = $user->id;
            }
            if ($user->require_password_reset) {
                $ajustes['require_password_reset'] = false;
                $ajustes['password_reset_days'] = null;
            }
            if ($ajustes !== []) {
                $user->forceFill($ajustes)->saveQuietly();
            }
        });
    }

    public function daEmpresa(Model|int $empresa): static
    {
        return $this->state(['empresa_id' => self::idEmpresa($empresa)]);
    }

    public function empresa(): static
    {
        return $this->state(fn () => ['tipo' => User::EMPRESA, 'nome' => $this->faker->company()]);
    }

    public function candidato(): static
    {
        return $this->state(['tipo' => User::CANDIDATO]);
    }

    public function gestor(): static
    {
        return $this->state(['tipo' => User::GESTOR]);
    }

    public function inativo(): static
    {
        return $this->state(['ativo' => false]);
    }

    /** Roda depois do `configure()`, que desliga a troca: religa como o hook `creating` deixaria. */
    public function exigeTrocaDeSenha(): static
    {
        return $this->afterCreating(function (User $user) {
            $user->forceFill(['require_password_reset' => true, 'password_reset_days' => 120])->saveQuietly();
        });
    }
}
