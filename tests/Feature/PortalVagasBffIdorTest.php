<?php

namespace Tests\Feature;

use App\Http\Controllers\PortalVagasBffController;
use App\Models\Cliente;
use App\Models\Curriculo;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class PortalVagasBffIdorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['activitylog.enabled' => false]);
        $this->garantirTabelas();
    }

    public function testCadastraCurriculoExistenteSemSessaoRetorna403(): void
    {
        $this->seedEmpresa(10);
        $this->seedCandidato(50, 10, '529.982.247-25');

        $request = Request::create('/publico/portal-vagas/10/cadastra-curriculo', 'POST', [
            'cpf' => '529.982.247-25',
            'nome' => 'Atacante',
            'email' => 'atacante@example.com',
            'id' => 0,
        ]);
        $request->setLaravelSession(app('session')->driver());

        try {
            app(PortalVagasBffController::class)->cadastraCurriculo($request, 10);
            $this->fail('Esperava 403 sem sessão portal_vagas');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
    }

    public function testCadastraCurriculoExistenteComSessaoValidaNaoDa403DeSessao(): void
    {
        $this->seedEmpresa(10);
        $this->seedCandidato(50, 10, '529.982.247-25');

        $request = Request::create('/publico/portal-vagas/10/cadastra-curriculo', 'POST', [
            'cpf' => '529.982.247-25',
            'nome' => 'Candidato',
            'email' => 'candidato@example.com',
            'id' => 0,
        ]);
        $session = app('session')->driver();
        $session->put('portal_vagas', [
            'empresa_id' => 10,
            'curriculo_id' => 50,
        ]);
        $request->setLaravelSession($session);

        try {
            app(PortalVagasBffController::class)->cadastraCurriculo($request, 10);
            $this->fail('Esperava falha posterior de validação/store, não 403 de sessão');
        } catch (HttpException $e) {
            $this->assertNotSame(403, $e->getStatusCode(), 'Sessão válida não deve gerar 403 de BOLA');
        } catch (\Throwable $e) {
            // StoreCurriculo / validação pode falhar por payload incompleto — ok para este teste.
            $this->assertTrue(true);
        }
    }

    private function seedEmpresa(int $id): void
    {
        DB::table('clientes')->insert([
            'id' => $id,
            'ativo' => true,
            'razao_social' => "Empresa {$id}",
            'nome_fantasia' => "Empresa {$id}",
        ]);
    }

    private function seedCandidato(int $id, int $empresaId, string $cpf): void
    {
        DB::table('users')->insert([
            'id' => $id,
            'nome' => 'Candidato',
            'login' => 'candidato@example.com',
            'password' => bcrypt('x'),
            'tipo' => User::CANDIDATO,
            'ativo' => true,
            'temp' => false,
            'empresa_id' => $empresaId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('curriculos')->insert([
            'id' => $id,
            'cpf' => $cpf,
            'nome' => 'Candidato',
            'email' => 'candidato@example.com',
            'nascimento' => '1990-01-01',
        ]);
    }

    private function garantirTabelas(): void
    {
        Schema::dropIfExists('curriculos');
        Schema::dropIfExists('users');
        Schema::dropIfExists('clientes');

        Schema::create('clientes', function (Blueprint $table) {
            $table->id();
            $table->boolean('ativo')->default(true);
            $table->string('razao_social')->nullable();
            $table->string('nome_fantasia')->nullable();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('login')->nullable();
            $table->string('password')->nullable();
            $table->string('tipo')->nullable();
            $table->boolean('ativo')->default(true);
            $table->boolean('temp')->default(false);
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('curriculos', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();
            $table->string('cpf')->nullable();
            $table->string('nome')->nullable();
            $table->string('email')->nullable();
            $table->date('nascimento')->nullable();
        });
    }
}
