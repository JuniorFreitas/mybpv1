<?php

namespace Tests\Unit\Models;

use App\Models\Curriculo;
use App\Models\User;
use App\Scopes\ScopeEmpresa;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UserCurriculoEmailSyncTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['activitylog.enabled' => false]);

        Schema::dropIfExists('curriculos');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->nullable();
            $table->string('login')->nullable();
            $table->string('password')->nullable();
            $table->string('tipo')->default(User::FUNCIONARIO);
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->boolean('ativo')->default(true);
            $table->boolean('require_password_reset')->default(true);
            $table->integer('password_reset_days')->nullable();
            $table->string('api_token')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('curriculos', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->nullable();
            $table->string('cpf')->nullable();
            $table->string('email')->nullable();
            $table->string('nascimento')->nullable();
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function test_alterar_login_do_usuario_atualiza_email_do_curriculo_quando_preenchido(): void
    {
        $user = User::create([
            'nome' => 'Maria Silva',
            'login' => 'maria@antigo.com',
            'tipo' => User::FUNCIONARIO,
            'empresa_id' => 1,
        ]);

        $curriculo = new Curriculo();
        $curriculo->id = $user->id;
        $curriculo->nome = 'Maria Silva';
        $curriculo->email = 'maria@antigo.com';
        $curriculo->empresa_id = 1;
        $curriculo->saveQuietly();

        $user->update(['login' => 'maria@novo.com']);

        $curriculoAtualizado = Curriculo::withoutGlobalScope(ScopeEmpresa::class)->find($user->id);
        $this->assertSame('maria@novo.com', $curriculoAtualizado->email);
    }

    public function test_alterar_login_nao_preenche_curriculo_sem_email(): void
    {
        $user = User::create([
            'nome' => 'Joao Souza',
            'login' => 'joao@antigo.com',
            'tipo' => User::FUNCIONARIO,
            'empresa_id' => 1,
        ]);

        $curriculo = new Curriculo();
        $curriculo->id = $user->id;
        $curriculo->nome = 'Joao Souza';
        $curriculo->email = null;
        $curriculo->empresa_id = 1;
        $curriculo->saveQuietly();

        $user->update(['login' => 'joao@novo.com']);

        $curriculoAtualizado = Curriculo::withoutGlobalScope(ScopeEmpresa::class)->find($user->id);
        $this->assertEmpty($curriculoAtualizado->email);
    }

    public function test_alterar_email_do_curriculo_atualiza_login_do_usuario(): void
    {
        $user = User::create([
            'nome' => 'Ana Lima',
            'login' => 'ana@antigo.com',
            'tipo' => User::FUNCIONARIO,
            'empresa_id' => 1,
        ]);

        $curriculo = new Curriculo();
        $curriculo->id = $user->id;
        $curriculo->nome = 'Ana Lima';
        $curriculo->email = 'ana@antigo.com';
        $curriculo->empresa_id = 1;
        $curriculo->saveQuietly();

        $curriculo->update(['email' => 'ana@novo.com']);

        $this->assertSame('ana@novo.com', $user->fresh()->login);
    }

    public function test_alterar_login_sem_curriculo_nao_lanca_erro(): void
    {
        $user = User::create([
            'nome' => 'Sem Curriculo',
            'login' => 'sem@antigo.com',
            'tipo' => User::FUNCIONARIO,
            'empresa_id' => 1,
        ]);

        $user->update(['login' => 'sem@novo.com']);

        $this->assertSame('sem@novo.com', $user->fresh()->login);
    }
}
