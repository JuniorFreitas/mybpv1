<?php

namespace Tests\Unit\Controllers;

use App\Models\Admissao;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Regra: demitido não aparece; ADMITIDO aparece.
 * Scope elegivelAvaliacaoPorAdmissao usa EXISTS (sem whereHas + ORDER BY).
 */
class UsuariosAtivosAvaliadorQueryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('nome');
            $table->string('login')->nullable();
            $table->string('password')->nullable();
            $table->string('tipo');
            $table->boolean('ativo')->default(true);
            $table->unsignedInteger('empresa_id');
            $table->boolean('require_password_reset')->default(false);
            $table->integer('password_reset_days')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('curriculos', function (Blueprint $table) {
            $table->unsignedInteger('id')->primary();
            $table->string('nome')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('feedback_curriculos', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('curriculo_id');
            $table->unsignedInteger('empresa_id');
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('admissoes', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('feedback_id');
            $table->string('status');
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('fornecedores', function (Blueprint $table) {
            $table->unsignedInteger('id')->primary();
            $table->unsignedInteger('empresa_id')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });
    }

    #[Test]
    public function gestor_demitido_nao_aparece_e_admitido_aparece(): void
    {
        $empresaId = 63122;

        $auth = new User();
        $auth->forceFill([
            'nome' => 'RH Montisol',
            'login' => 'rh@teste',
            'tipo' => User::ADMINISTRADOR,
            'ativo' => true,
            'empresa_id' => $empresaId,
        ]);
        $auth->id = 1;
        Auth::login($auth);

        $admitidoId = $this->criarGestorComAdmissao('GESTORA ADMITIDA', Admissao::STATUS_ADMISSAO_ADMITIDO, $empresaId);
        $demitidoId = $this->criarGestorComAdmissao('GESTORA DEMITIDA', Admissao::STATUS_DEMITIDO, $empresaId);

        $ids = User::select(['id', 'nome', 'login', 'tipo', 'ativo'])
            ->TiposGerenciais()
            ->whereEmpresaId($empresaId)
            ->whereAtivo(true)
            ->elegivelAvaliacaoPorAdmissao($empresaId, true)
            ->where('nome', 'like', '%GESTORA%')
            ->pluck('id');

        $this->assertTrue($ids->contains($admitidoId));
        $this->assertFalse($ids->contains($demitidoId));
    }

    private function criarGestorComAdmissao(string $nome, string $statusAdmissao, int $empresaId): int
    {
        $userId = (int) DB::table('users')->insertGetId([
            'nome' => $nome,
            'login' => strtolower(str_replace(' ', '.', $nome)) . '@teste',
            'tipo' => User::GESTOR,
            'ativo' => 1,
            'empresa_id' => $empresaId,
            'require_password_reset' => 0,
            'password_reset_days' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('curriculos')->insert([
            'id' => $userId,
            'nome' => $nome,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $feedbackId = (int) DB::table('feedback_curriculos')->insertGetId([
            'curriculo_id' => $userId,
            'empresa_id' => $empresaId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('admissoes')->insert([
            'feedback_id' => $feedbackId,
            'status' => $statusAdmissao,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $userId;
    }
}
