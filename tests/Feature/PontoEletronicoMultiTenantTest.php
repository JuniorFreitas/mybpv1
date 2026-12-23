<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\PontoEletronicoController;
use App\Http\Requests\Ponto\StorePontoEletronicoRequest;
use App\Models\Arquivo;
use App\Models\PeriodoPontoEletronico;
use App\Models\PontoEletronico;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PontoEletronicoMultiTenantTest extends TestCase
{
    private PontoEletronicoController $controller;

    protected function setUp(): void
    {
        parent::setUp();

        config(['activitylog.enabled' => false]);
        Auth::logout();
        Storage::fake(Arquivo::DISCO_PONTO_ELETRONICO);
        $this->criarTabelas();

        $this->controller = app(PontoEletronicoController::class);
    }

    #[Test]
    public function store_rejeita_sem_escala_ou_svg_sem_vazar_transacao(): void
    {
        $user = $this->criarUsuario(101, 10, 'Func 10');
        $this->actingAs($user);

        // Sem escala vinculada -> 400 sem vazar transação aberta
        $nivelAntes = DB::transactionLevel();
        $reqSemEscala = new StorePontoEletronicoRequest;
        $reqSemEscala->replace(['foto' => 'data:image/png;base64,abc']);

        $respSemEscala = $this->controller->store($reqSemEscala);
        $this->assertSame(400, $respSemEscala->getStatusCode());
        $this->assertSame($nivelAntes, DB::transactionLevel());
    }

    #[Test]
    public function show_periodo_bloqueia_idor_horizontal_e_cross_tenant(): void
    {
        $func10 = $this->criarUsuario(101, 10, 'Func 10');
        $outroFunc10 = $this->criarUsuario(102, 10, 'Outro 10');
        $func20 = $this->criarUsuario(201, 20, 'Func 20');

        DB::table('ponto_eletronicos')->insert([
            'id' => 1,
            'empresa_id' => 10,
            'funcionario_id' => 101,
            'justificativa' => 'Hora extra aprovada',
        ]);
        DB::table('ponto_eletronicos')->insert([
            'id' => 2,
            'empresa_id' => 10,
            'funcionario_id' => 102,
            'justificativa' => 'Outro usuário',
        ]);
        DB::table('periodo_ponto_eletronicos')->insert([
            'id' => 10,
            'ponto_id' => 1,
            'entrada' => '2026-12-18 08:00:00',
            'minutos' => 0,
        ]);
        DB::table('periodo_ponto_eletronicos')->insert([
            'id' => 20,
            'ponto_id' => 2,
            'entrada' => '2026-12-18 08:00:00',
            'minutos' => 0,
        ]);

        $ponto1 = PontoEletronico::withoutGlobalScopes()->findOrFail(1);
        $periodo1 = PeriodoPontoEletronico::findOrFail(10);
        $periodo2 = PeriodoPontoEletronico::findOrFail(20);

        // Dono acessa próprio ponto + próprio período -> 200
        $this->actingAs($func10);
        $respOk = $this->controller->showPeriodo($ponto1, $periodo1);
        $this->assertSame(200, $respOk->getStatusCode());

        // IDOR horizontal: dono do ponto 1 tentando ler período 20 pertencente ao ponto 2 -> 403
        $respIdorPeriodo = $this->controller->showPeriodo($ponto1, $periodo2);
        $this->assertSame(403, $respIdorPeriodo->getStatusCode());

        // Outro funcionário no mesmo tenant tentando ler ponto 1 -> 403
        $this->actingAs($outroFunc10);
        $respOutroMesmoTenant = $this->controller->showPeriodo($ponto1, $periodo1);
        $this->assertSame(403, $respOutroMesmoTenant->getStatusCode());

        // Cross-tenant tentando ler ponto 1 -> 403
        $this->actingAs($func20);
        $respCrossTenant = $this->controller->showPeriodo($ponto1, $periodo1);
        $this->assertSame(403, $respCrossTenant->getStatusCode());

        // Sem autenticação -> 403
        Auth::logout();
        $respAnonimo = $this->controller->showPeriodo($ponto1, $periodo1);
        $this->assertSame(403, $respAnonimo->getStatusCode());
    }

    #[Test]
    public function foto_show_usa_bounded_context_anexo_e_isola_por_tenant(): void
    {
        $func10 = $this->criarUsuario(101, 10, 'Func 10');
        $func20 = $this->criarUsuario(201, 20, 'Func 20');

        Storage::disk(Arquivo::DISCO_PONTO_ELETRONICO)->put('foto10.png', 'png-10');
        DB::table('arquivos')->insert([
            'id' => 77,
            'quem_enviou' => 101,
            'nome' => 'batida-10',
            'disco' => Arquivo::DISCO_PONTO_ELETRONICO,
            'file' => 'foto10.png',
            'thumb' => 'foto10.png',
            'temporario' => false,
            'imagem' => true,
        ]);

        // Cross-tenant bloqueado com 404
        $this->actingAs($func20);
        $respCross = $this->controller->fotoShow(Request::create('/ponto/foto/foto10.png', 'GET'), 'foto10.png');
        $this->assertSame(404, $respCross->getStatusCode());

        // Sem autenticação bloqueado com 404
        Auth::logout();
        $respAnon = $this->controller->fotoShow(Request::create('/ponto/foto/foto10.png', 'GET'), 'foto10.png');
        $this->assertSame(404, $respAnon->getStatusCode());

        // Path traversal bloqueado com 404
        $this->actingAs($func10);
        $respTraversal = $this->controller->fotoShow(Request::create('/ponto/foto/../../.env', 'GET'), '../../.env');
        $this->assertSame(404, $respTraversal->getStatusCode());

        // Tenant dono recebe 200
        $respOk = $this->controller->fotoShow(Request::create('/ponto/foto/foto10.png', 'GET'), 'foto10.png');
        $this->assertSame(200, $respOk->getStatusCode());
    }

    private function criarUsuario(int $id, int $empresaId, string $nome): User
    {
        DB::table('users')->insert([
            'id' => $id,
            'nome' => $nome,
            'login' => strtolower(str_replace(' ', '.', $nome)).'@tenant.test',
            'empresa_id' => $empresaId,
            'ativo' => true,
        ]);

        return User::withoutGlobalScopes()->findOrFail($id);
    }

    private function criarTabelas(): void
    {
        Schema::dropIfExists('periodo_ponto_eletronicos');
        Schema::dropIfExists('ponto_eletronicos');
        Schema::dropIfExists('funcionario_escalas');
        Schema::dropIfExists('empresa_escalas');
        Schema::dropIfExists('empresa_configuracoes');
        Schema::dropIfExists('cliente_logotipo');
        Schema::dropIfExists('arquivos');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->nullable();
            $table->string('login')->nullable();
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('empresa_configuracoes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->string('tipo_frequencia')->nullable();
            $table->integer('tempo_limite_falta')->nullable();
            $table->integer('tempo_limite_saida')->nullable();
            $table->integer('limite_tolerancia')->nullable();
        });

        Schema::create('empresa_escalas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->string('inicio')->nullable();
            $table->softDeletes();
        });

        Schema::create('funcionario_escalas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('funcionario_id');
            $table->unsignedBigInteger('escala_id')->nullable();
        });

        Schema::create('cliente_logotipo', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('arquivo_id')->nullable();
        });

        Schema::create('arquivos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('quem_enviou')->nullable();
            $table->string('nome')->nullable();
            $table->string('disco')->nullable();
            $table->string('extensao')->nullable();
            $table->string('file')->nullable();
            $table->string('thumb')->nullable();
            $table->boolean('imagem')->default(false);
            $table->boolean('temporario')->default(false);
            $table->string('chave')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('ponto_eletronicos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->unsignedBigInteger('funcionario_id');
            $table->unsignedBigInteger('jornada_id')->nullable();
            $table->unsignedBigInteger('ocorrencia_id')->default(0);
            $table->integer('duracao')->default(0);
            $table->integer('duracao_normal')->nullable();
            $table->integer('duracao_extra')->nullable();
            $table->integer('duracao_noturna')->nullable();
            $table->string('tipo_frequencia')->default('');
            $table->integer('tempo_limite_falta')->default(0);
            $table->integer('tempo_limite_saida')->default(0);
            $table->integer('limite_tolerancia')->default(0);
            $table->string('justificativa')->nullable();
            $table->boolean('verificado')->default(false);
            $table->timestamps();
        });

        Schema::create('periodo_ponto_eletronicos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ponto_id');
            $table->string('autenticacao_entrada')->nullable();
            $table->string('entrada')->nullable();
            $table->boolean('facial_entrada')->default(false);
            $table->unsignedBigInteger('arquivo_id_entrada')->nullable();
            $table->float('lat_entrada')->nullable();
            $table->float('long_entrada')->nullable();
            $table->string('autenticacao_saida')->nullable();
            $table->string('saida')->nullable();
            $table->boolean('facial_saida')->default(false);
            $table->unsignedBigInteger('arquivo_id_saida')->nullable();
            $table->float('lat_saida')->nullable();
            $table->float('long_saida')->nullable();
            $table->integer('minutos')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }
}
