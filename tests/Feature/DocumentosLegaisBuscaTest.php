<?php

namespace Tests\Feature;

use App\Http\Controllers\DocumentosLegaisContratoController;
use App\Http\Controllers\DocumentosLegaisEmpresaController;
use App\Http\Controllers\DocumentosLegaisSsmaController;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Busca das listagens de documentos legais.
 * Banco: SQLite em memória (phpunit.xml). Nenhuma tabela real é tocada.
 */
class DocumentosLegaisBuscaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['activitylog.enabled' => false]);
        $this->garantirTabelas();
        $this->withoutMiddleware();
    }

    public function test_busca_contrato_por_razao_social_nao_quebra_e_encontra_o_registro(): void
    {
        $user = $this->criarUsuario(10);
        $this->actingAs($user);

        $contratoId = $this->inserirContrato(10, [
            'tipo' => 'Pessoa Jurídica',
            'razao_social' => 'Acme Industria Ltda',
            'nome_fantasia' => 'Acme',
            'cnpj' => '11.222.333/0001-44',
        ]);
        $this->inserirContrato(10, [
            'tipo' => 'Pessoa Jurídica',
            'razao_social' => 'Outra Empresa SA',
            'nome_fantasia' => 'Outra',
            'cnpj' => '55.666.777/0001-88',
        ]);

        $ids = $this->idsContrato('Acme');

        $this->assertSame([$contratoId], $ids);
    }

    public function test_busca_contrato_por_cnpj_encontra_o_registro(): void
    {
        $user = $this->criarUsuario(10);
        $this->actingAs($user);

        $contratoId = $this->inserirContrato(10, [
            'tipo' => 'Pessoa Jurídica',
            'razao_social' => 'Acme Industria Ltda',
            'cnpj' => '11.222.333/0001-44',
        ]);
        $this->inserirContrato(10, [
            'tipo' => 'Pessoa Jurídica',
            'razao_social' => 'Outra Empresa SA',
            'cnpj' => '55.666.777/0001-88',
        ]);

        $ids = $this->idsContrato('11.222.333/0001-44');

        $this->assertSame([$contratoId], $ids);
    }

    public function test_busca_contrato_nao_devolve_registro_de_outra_empresa(): void
    {
        $user = $this->criarUsuario(10);
        $this->actingAs($user);

        $this->inserirContrato(10, [
            'tipo' => 'Pessoa Jurídica',
            'razao_social' => 'Empresa Local Ltda',
            'cnpj' => '11.111.111/0001-11',
        ]);
        $this->inserirContrato(20, [
            'tipo' => 'Pessoa Jurídica',
            'razao_social' => 'Empresa Local Ltda',
            'cnpj' => '22.222.222/0001-22',
        ]);

        $ids = $this->idsContrato('Empresa Local');

        $this->assertCount(1, $ids);
        $this->assertSame(10, (int) DB::table('documento_contratos')->where('id', $ids[0])->value('empresa_id'));
    }

    public function test_busca_documento_empresa_pelo_nome_do_contrato_relacionado(): void
    {
        $user = $this->criarUsuario(10);
        $this->actingAs($user);
        $this->inserirCliente(10, 'Minha Empresa Matriz');

        $contratoId = $this->inserirContrato(10, [
            'tipo' => 'Pessoa Física',
            'nome' => 'Joao da Silva',
            'cpf' => '123.456.789-00',
        ]);
        $documentoId = $this->inserirDocumentoEmpresa(10, $contratoId, false);
        $this->inserirDocumentoEmpresa(10, null, true);

        $ids = $this->idsDocumentoEmpresa('Joao da Silva');

        $this->assertSame([$documentoId], $ids);
    }

    public function test_busca_documento_empresa_pelo_nome_da_propria_empresa(): void
    {
        $user = $this->criarUsuario(10);
        $this->actingAs($user);
        $this->inserirCliente(10, 'Minha Empresa Matriz');

        $documentoEmpresaId = $this->inserirDocumentoEmpresa(10, null, true);
        $contratoId = $this->inserirContrato(10, [
            'tipo' => 'Pessoa Jurídica',
            'razao_social' => 'Cliente Parceiro',
        ]);
        $this->inserirDocumentoEmpresa(10, $contratoId, false);

        $ids = $this->idsDocumentoEmpresa('Minha Empresa');

        $this->assertSame([$documentoEmpresaId], $ids);
    }

    public function test_busca_documento_ssma_pelo_nome_do_contrato_relacionado(): void
    {
        $user = $this->criarUsuario(10);
        $this->actingAs($user);
        $this->inserirCliente(10, 'Minha Empresa Matriz');

        $contratoId = $this->inserirContrato(10, [
            'tipo' => 'Pessoa Jurídica',
            'razao_social' => 'Fornecedor Norte',
            'cnpj' => '33.333.333/0001-33',
        ]);
        $documentoId = $this->inserirDocumentoSsma(10, $contratoId, false);
        $this->inserirDocumentoSsma(10, null, true);

        $ids = $this->idsDocumentoSsma('Fornecedor Norte');

        $this->assertSame([$documentoId], $ids);
    }

    public function test_busca_documento_empresa_nao_devolve_registro_de_outra_empresa(): void
    {
        $user = $this->criarUsuario(10);
        $this->actingAs($user);
        $this->inserirCliente(10, 'Minha Empresa Matriz');
        $this->inserirCliente(20, 'Outra Empresa Matriz');

        $contratoLocal = $this->inserirContrato(10, [
            'tipo' => 'Pessoa Jurídica',
            'razao_social' => 'Cliente Compartilhado',
        ]);
        $documentoLocal = $this->inserirDocumentoEmpresa(10, $contratoLocal, false);

        $contratoOutra = $this->inserirContrato(20, [
            'tipo' => 'Pessoa Jurídica',
            'razao_social' => 'Cliente Compartilhado',
        ]);
        $this->inserirDocumentoEmpresa(20, $contratoOutra, false);

        $ids = $this->idsDocumentoEmpresa('Cliente Compartilhado');

        $this->assertSame([$documentoLocal], $ids);
    }

    public function test_busca_documento_ssma_da_propria_empresa_e_isola_tenant(): void
    {
        $user = $this->criarUsuario(10);
        $this->actingAs($user);
        $this->inserirCliente(10, 'Minha Empresa Matriz');
        $this->inserirCliente(20, 'Outra Empresa Matriz');

        $documentoLocal = $this->inserirDocumentoSsma(10, null, true);
        $this->inserirDocumentoSsma(20, null, true);

        $ids = $this->idsDocumentoSsma('Minha Empresa');

        $this->assertSame([$documentoLocal], $ids);
    }

    public function test_busca_pelo_nome_de_outra_empresa_nao_devolve_documentos_sem_contrato(): void
    {
        $user = $this->criarUsuario(10);
        $this->actingAs($user);
        $this->inserirCliente(10, 'Minha Empresa Matriz');
        $this->inserirCliente(20, 'Outra Empresa Matriz');

        $this->inserirDocumentoEmpresa(10, null, true);
        $this->inserirDocumentoSsma(10, null, true);

        $this->assertSame([], $this->idsDocumentoEmpresa('Outra Empresa'));
        $this->assertSame([], $this->idsDocumentoSsma('Outra Empresa'));
    }

    public function test_busca_nao_usa_contrato_de_outra_empresa_mesmo_com_vinculo_cruzado(): void
    {
        $user = $this->criarUsuario(10);
        $this->actingAs($user);
        $this->inserirCliente(10, 'Minha Empresa Matriz');
        $this->inserirCliente(20, 'Outra Empresa Matriz');

        $contratoOutra = $this->inserirContrato(20, [
            'tipo' => 'Pessoa Jurídica',
            'razao_social' => 'Fornecedor Alheio',
        ]);
        $this->inserirDocumentoEmpresa(10, $contratoOutra, false);
        $this->inserirDocumentoSsma(10, $contratoOutra, false);

        $this->assertSame([], $this->idsDocumentoEmpresa('Fornecedor Alheio'));
        $this->assertSame([], $this->idsDocumentoSsma('Fornecedor Alheio'));
    }

    private function idsContrato(string $busca): array
    {
        $request = Request::create('/', 'POST', ['campoBusca' => $busca]);

        return app(DocumentosLegaisContratoController::class)
            ->filtro($request)
            ->orderBy('id')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function idsDocumentoEmpresa(string $busca): array
    {
        $request = Request::create('/', 'POST', ['campoBusca' => $busca]);

        return app(DocumentosLegaisEmpresaController::class)
            ->filtro($request)
            ->orderBy('id')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function idsDocumentoSsma(string $busca): array
    {
        $request = Request::create('/', 'POST', ['campoBusca' => $busca]);

        return app(DocumentosLegaisSsmaController::class)
            ->filtro($request)
            ->orderBy('id')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function criarUsuario(int $empresaId): User
    {
        $id = DB::table('users')->insertGetId([
            'nome' => 'Usuario Teste',
            'login' => 'user' . $empresaId . '@teste.local',
            'password' => bcrypt('secret'),
            'tipo' => User::ADMINISTRADOR,
            'ativo' => 1,
            'temp' => 0,
            'empresa_id' => $empresaId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::query()->findOrFail($id);
    }

    private function inserirCliente(int $id, string $razaoSocial): void
    {
        DB::table('clientes')->insert([
            'id' => $id,
            'razao_social' => $razaoSocial,
            'nome_fantasia' => $razaoSocial,
            'cnpj' => '00.000.000/0001-00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function inserirContrato(int $empresaId, array $dadosCadastrais): int
    {
        return (int) DB::table('documento_contratos')->insertGetId([
            'empresa_id' => $empresaId,
            'dados_cadastrais' => json_encode($dadosCadastrais),
            'ativo' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function inserirDocumentoEmpresa(int $empresaId, ?int $contratoId, bool $tipoEmpresa): int
    {
        return (int) DB::table('documento_empresas')->insertGetId([
            'empresa_id' => $empresaId,
            'contrato_id' => $contratoId,
            'tipo_empresa' => $tipoEmpresa ? 1 : 0,
            'documentos_empresa' => json_encode([]),
            'ativo' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function inserirDocumentoSsma(int $empresaId, ?int $contratoId, bool $tipoSsma): int
    {
        return (int) DB::table('documento_ssmas')->insertGetId([
            'empresa_id' => $empresaId,
            'contrato_id' => $contratoId,
            'tipo_ssma' => $tipoSsma ? 1 : 0,
            'documentos_ssma' => json_encode([]),
            'ativo' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function garantirTabelas(): void
    {
        Schema::dropIfExists('documento_ssmas');
        Schema::dropIfExists('documento_empresas');
        Schema::dropIfExists('documento_contratos');
        Schema::dropIfExists('clientes');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->nullable();
            $table->string('login')->nullable();
            $table->string('password')->nullable();
            $table->string('tipo')->nullable();
            $table->boolean('ativo')->default(true);
            $table->boolean('temp')->default(false);
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('clientes', function (Blueprint $table) {
            $table->id();
            $table->string('razao_social')->nullable();
            $table->string('nome_fantasia')->nullable();
            $table->string('cnpj')->nullable();
            $table->string('nome')->nullable();
            $table->string('cpf')->nullable();
            $table->timestamps();
        });

        Schema::create('documento_contratos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->json('dados_cadastrais');
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        Schema::create('documento_empresas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->unsignedBigInteger('contrato_id')->nullable();
            $table->boolean('tipo_empresa')->default(true);
            $table->json('documentos_empresa');
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        Schema::create('documento_ssmas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->unsignedBigInteger('contrato_id')->nullable();
            $table->boolean('tipo_ssma')->default(true);
            $table->json('documentos_ssma');
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });
    }
}
