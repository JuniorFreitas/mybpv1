<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Movimentacao;

use App\Domain\Movimentacao\Enums\TipoMovimentacao;
use App\Domain\Shared\ValueObjects\TenantId;
use App\Infrastructure\Movimentacao\EloquentAprovacaoExtraConfigRepository;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EloquentAprovacaoExtraConfigRepositoryTest extends TestCase
{
    private EloquentAprovacaoExtraConfigRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        Auth::logout();
        $this->criarTabelas();
        $this->repository = new EloquentAprovacaoExtraConfigRepository;
    }

    #[Test]
    public function busca_config_ativa_isolada_por_tenant_e_normaliza_usuarios_autorizados(): void
    {
        DB::table('aprovacao_extra_configs')->insert([
            [
                'id' => 1,
                'empresa_id' => 10,
                'tipo_processo' => 'demissao',
                'nome_aprovacao' => 'Diretoria 10',
                'usuarios_autorizados' => json_encode(['101', 101, 0, 102]),
                'ativo' => true,
            ],
            [
                'id' => 2,
                'empresa_id' => 20,
                'tipo_processo' => 'demissao',
                'nome_aprovacao' => 'Diretoria 20',
                'usuarios_autorizados' => json_encode([201]),
                'ativo' => true,
            ],
            [
                'id' => 3,
                'empresa_id' => 10,
                'tipo_processo' => 'ferias',
                'nome_aprovacao' => 'Inativa',
                'usuarios_autorizados' => json_encode([101]),
                'ativo' => false,
            ],
        ]);

        $config = $this->repository->buscarAtiva(TenantId::fromInt(10), TipoMovimentacao::DEMISSAO);
        $this->assertNotNull($config);
        $this->assertSame('Diretoria 10', $config->nomeAprovacao);
        $this->assertSame([101, 102], $config->usuariosAutorizados);

        $this->assertNull($this->repository->buscarAtiva(TenantId::fromInt(10), TipoMovimentacao::FERIAS));
        $this->assertNull($this->repository->buscarAtiva(TenantId::fromInt(30), TipoMovimentacao::DEMISSAO));
    }

    #[Test]
    public function verifica_pertencimento_e_privilegio_rh_no_tenant(): void
    {
        DB::table('papeis')->insert([
            ['id' => 1, 'nome' => 'RH', 'empresa_id' => 10],
            ['id' => 2, 'nome' => 'Comum', 'empresa_id' => 10],
        ]);
        DB::table('habilidades')->insert([
            ['id' => 1, 'nome' => 'privilegio_aprovar_por_rh'],
            ['id' => 2, 'nome' => 'outra'],
        ]);
        DB::table('papeis_habilidades')->insert([
            ['papel_id' => 1, 'habilidade_id' => 1],
            ['papel_id' => 2, 'habilidade_id' => 2],
        ]);
        DB::table('users')->insert([
            ['id' => 101, 'empresa_id' => 10, 'grupo_id' => 1, 'ativo' => true, 'tipo' => User::FUNCIONARIO],
            ['id' => 102, 'empresa_id' => 10, 'grupo_id' => 2, 'ativo' => true, 'tipo' => User::FUNCIONARIO],
            ['id' => 103, 'empresa_id' => 10, 'grupo_id' => 1, 'ativo' => true, 'tipo' => User::EMPRESA],
            ['id' => 201, 'empresa_id' => 20, 'grupo_id' => 1, 'ativo' => true, 'tipo' => User::FUNCIONARIO],
        ]);

        $tenant10 = TenantId::fromInt(10);

        $this->assertTrue($this->repository->usuarioPertenceAoTenant(101, $tenant10));
        $this->assertFalse($this->repository->usuarioPertenceAoTenant(201, $tenant10));
        $this->assertFalse($this->repository->usuarioPertenceAoTenant(0, $tenant10));

        $this->assertTrue($this->repository->usuarioPossuiPrivilegioRhNoTenant(101, $tenant10));
        $this->assertFalse($this->repository->usuarioPossuiPrivilegioRhNoTenant(102, $tenant10));
        $this->assertFalse($this->repository->usuarioPossuiPrivilegioRhNoTenant(103, $tenant10));
        $this->assertFalse($this->repository->usuarioPossuiPrivilegioRhNoTenant(201, $tenant10));
        $this->assertFalse($this->repository->usuarioPossuiPrivilegioRhNoTenant(0, $tenant10));
    }

    private function criarTabelas(): void
    {
        foreach (['papeis_habilidades', 'habilidades', 'papeis', 'users', 'aprovacao_extra_configs'] as $tabela) {
            Schema::dropIfExists($tabela);
        }

        Schema::create('aprovacao_extra_configs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->string('tipo_processo');
            $table->string('nome_aprovacao');
            $table->text('usuarios_autorizados')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        Schema::create('papeis', function (Blueprint $table): void {
            $table->id();
            $table->string('nome');
            $table->unsignedBigInteger('empresa_id')->nullable();
        });

        Schema::create('habilidades', function (Blueprint $table): void {
            $table->id();
            $table->string('nome');
        });

        Schema::create('papeis_habilidades', function (Blueprint $table): void {
            $table->unsignedBigInteger('papel_id');
            $table->unsignedBigInteger('habilidade_id');
        });

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->unsignedBigInteger('grupo_id')->nullable();
            $table->boolean('ativo')->default(true);
            $table->string('tipo')->nullable();
            $table->softDeletes();
        });
    }
}
