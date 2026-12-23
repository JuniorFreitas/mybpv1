<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Factories\EmpresaFactory;
use Database\Factories\UserFactory;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\EsquemaNucleo;
use Tests\TestCase;

/**
 * E2-06 — Caracterização do login web (`POST /g/login`): registra o comportamento ATUAL, inclusive o
 * que vai mudar com a conta única (E3). Se um destes testes quebrar numa refatoração, a mudança de
 * comportamento precisa ser intencional e anotada no roadmap.
 *
 * MFA tem teste próprio (MfaLoginWebTest); aqui a empresa não exige MFA.
 */
class LoginCaracterizacaoTest extends TestCase
{
    use EsquemaNucleo;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->criarEsquemaNucleo();
        Schema::dropIfExists('acessos');
        Schema::create('acessos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->string('ip')->nullable();
            $t->timestamps();
        });
    }

    public function test_login_certo_entra_registra_o_acesso_e_vai_para_o_dashboard(): void
    {
        $user = $this->usuario();

        $this->post('/g/login', ['login' => $user->login, 'password' => UserFactory::SENHA])
            ->assertRedirect('/g/dashboard');

        $this->assertAuthenticatedAs($user);
        $this->assertSame(1, DB::table('acessos')->where('user_id', $user->id)->count());
        $this->assertNotNull(DB::table('users')->where('id', $user->id)->value('ultimo_acesso'));
    }

    public function test_senha_errada_nao_entra(): void
    {
        $user = $this->usuario();

        $this->from('/g/login')->post('/g/login', ['login' => $user->login, 'password' => 'outra-senha'])
            ->assertRedirect('/g/login')
            ->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_usuario_inativo_nao_entra(): void
    {
        $user = $this->usuario(['ativo' => false]);

        $this->post('/g/login', ['login' => $user->login, 'password' => UserFactory::SENHA])
            ->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_primeiro_acesso_entra_e_obriga_trocar_a_senha(): void
    {
        $user = $this->usuario(['password_changed_at' => null]);

        $this->post('/g/login', ['login' => $user->login, 'password' => UserFactory::SENHA])
            ->assertRedirect(route('alterar-senha.index'));

        $this->assertAuthenticatedAs($user);
        $user->refresh();
        $this->assertTrue((bool) $user->require_password_reset);
        $this->assertSame(0, (int) $user->password_reset_days);
    }

    public function test_senha_temporaria_obriga_trocar_a_senha(): void
    {
        $user = $this->usuario(['temp' => true]);

        $this->post('/g/login', ['login' => $user->login, 'password' => UserFactory::SENHA])
            ->assertRedirect(route('alterar-senha.index'));
    }

    public function test_login_por_json_responde_204(): void
    {
        $user = $this->usuario();

        $this->postJson('/g/login', ['login' => $user->login, 'password' => UserFactory::SENHA])
            ->assertNoContent();
    }

    /**
     * Doc 12 §4.1: `users.login` não é único (um vínculo por empresa). Hoje o login busca o primeiro
     * vínculo ativo com aquele login, sem ordem, e confere a senha só dele. No SQLite (e em geral no
     * MySQL) vem o de menor id. A conta única (E3) muda isto de propósito.
     */
    public function test_mesmo_login_em_duas_empresas_entra_no_primeiro_vinculo(): void
    {
        $primeiro = $this->usuario(['login' => 'pessoa@exemplo.test']);
        $this->usuario(['login' => 'pessoa@exemplo.test']);

        $this->post('/g/login', ['login' => 'pessoa@exemplo.test', 'password' => UserFactory::SENHA])
            ->assertRedirect('/g/dashboard');

        $this->assertAuthenticatedAs($primeiro);
    }

    public function test_mesmo_login_com_senha_so_do_segundo_vinculo_nao_entra(): void
    {
        $this->usuario(['login' => 'pessoa@exemplo.test']);
        $this->usuario(['login' => 'pessoa@exemplo.test', 'password' => bcrypt('senha-do-segundo')]);

        $this->post('/g/login', ['login' => 'pessoa@exemplo.test', 'password' => 'senha-do-segundo'])
            ->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    /** @param  array<string, mixed>  $atributos */
    private function usuario(array $atributos = []): User
    {
        $empresa = EmpresaFactory::new()->create();

        return UserFactory::new()->daEmpresa($empresa)
            ->state(['password_changed_at' => now()->subDay()])
            ->state($atributos)
            ->create()
            ->fresh();
    }
}
