<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Application\Avaliacao\UseCases\AtualizarAvaliacaoUseCase;
use App\Application\Avaliacao\UseCases\CriarAvaliacaoUseCase;
use App\Application\Avaliacao\UseCases\ReabrirProrrogarAvaliacaoUseCase;
use App\Domain\Avaliacao\Contracts\AvaliacaoRepository;
use App\Domain\Avaliacao\Enums\StatusAvaliacao;
use App\Domain\Shared\Contracts\TenantContext;
use App\Http\Controllers\AvaliacaoController;
use App\Http\Requests\Avaliacao\ReabrirAvaliacaoRequest;
use App\Http\Requests\Avaliacao\StoreAvaliacaoRequest;
use App\Http\Requests\Avaliacao\UpdateAvaliacaoRequest;
use App\Models\Avaliacao;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AvaliacaoMultiTenantTest extends TestCase
{
    private AvaliacaoController $controller;

    protected function setUp(): void
    {
        parent::setUp();

        config(['activitylog.enabled' => false]);
        Auth::logout();
        Cache::flush();

        Gate::before(static fn () => true);

        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('nome');
            $table->string('login')->nullable();
            $table->string('tipo')->nullable();
            $table->boolean('ativo')->default(true);
            $table->unsignedInteger('empresa_id')->nullable();
            $table->boolean('require_password_reset')->default(false);
            $table->integer('password_reset_days')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('avaliacoes_tipos', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('empresa_id');
            $table->string('titulo')->nullable();
            $table->boolean('ativo')->default(true);
            $table->boolean('tipo_pj')->default(false);
        });

        Schema::create('avaliacoes', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('empresa_id');
            $table->unsignedInteger('avaliacao_tipo_id')->nullable();
            $table->string('titulo')->nullable();
            $table->string('status')->default(StatusAvaliacao::AGUARDANDO_INICIO->value);
            $table->boolean('ativo')->default(true);
            $table->boolean('auto_avaliacao')->default(true);
            $table->boolean('tipo_pj')->default(false);
            $table->boolean('mostrar_notas_avaliador_final')->default(false);
            $table->integer('ano_avaliacao')->nullable();
            $table->dateTime('data_inicio_prazo')->nullable();
            $table->dateTime('data_fim_prazo')->nullable();
            $table->json('fluxo')->nullable();
        });

        Schema::create('avaliacoes_prorrogacoes', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('empresa_id');
            $table->unsignedInteger('avaliacao_id');
            $table->unsignedInteger('user_id');
            $table->string('status_anterior', 40);
            $table->string('status_novo', 40);
            $table->dateTime('data_fim_prazo_anterior')->nullable();
            $table->dateTime('data_fim_prazo_nova');
            $table->text('motivo');
            $table->timestamps();
        });

        $this->controller = app(AvaliacaoController::class);
    }

    #[Test]
    public function store_update_reabrir_e_historico_isolam_tenant_e_validam_regras(): void
    {
        $user10 = $this->criarUsuario(101, 10, 'RH 10');
        $user20 = $this->criarUsuario(201, 20, 'RH 20');
        $tenantContext = app(TenantContext::class);
        $repository = app(AvaliacaoRepository::class);

        $this->actingAs($user10);

        // 1. Store ignora empresa_id forjado no request
        $storeReq = StoreAvaliacaoRequest::create('/avaliacao', 'POST', [
            'titulo' => 'Ciclo 2026 Empresa 10',
            'empresa_id' => 20,
            'ano_avaliacao' => 2026,
            'status' => StatusAvaliacao::ENCERRADA->value,
            'data_inicio_prazo' => now()->subDays(5)->format('d/m/Y'),
            'data_fim_prazo' => now()->subDays(1)->format('d/m/Y'),
        ]);
        $storeResp = $this->controller->store(
            $storeReq,
            app(CriarAvaliacaoUseCase::class),
            $tenantContext,
        );
        $this->assertSame(201, $storeResp->getStatusCode());

        $avaliacao = Avaliacao::withoutGlobalScopes()->firstOrFail();
        $this->assertSame(10, (int) $avaliacao->empresa_id);

        // 2. Update em avaliação Encerrada tentando alterar status manualmente -> 422
        $updateInvalidoReq = UpdateAvaliacaoRequest::create('/avaliacao/'.$avaliacao->id, 'PUT', [
            'titulo' => 'Ciclo 2026 Empresa 10',
            'status' => StatusAvaliacao::ABERTA->value,
        ]);
        $updateInvalidoResp = $this->controller->update(
            $updateInvalidoReq,
            $avaliacao,
            app(AtualizarAvaliacaoUseCase::class),
            $tenantContext,
        );
        $this->assertSame(422, $updateInvalidoResp->getStatusCode());
        $this->assertSame(
            'Avaliação encerrada não pode ter o status alterado manualmente. Use Reabrir / Prorrogar.',
            $updateInvalidoResp->getData(true)['msg']
        );

        // 3. Reabrir com motivo curto -> 422
        $reabrirCurtoReq = $this->criarReabrirRequest([
            'motivo' => 'curto',
            'data_fim_prazo' => now()->addDays(10)->format('d/m/Y'),
        ]);
        $reabrirCurtoResp = $this->controller->reabrir(
            $reabrirCurtoReq,
            $avaliacao,
            app(ReabrirProrrogarAvaliacaoUseCase::class),
            $tenantContext,
        );
        $this->assertSame(422, $reabrirCurtoResp->getStatusCode());

        // 4. Tenant 20 recebe 404 em update, reabrir e historicoProrrogacoes
        $this->actingAs($user20);
        $updateCrossResp = $this->controller->update(
            $updateInvalidoReq,
            $avaliacao,
            app(AtualizarAvaliacaoUseCase::class),
            $tenantContext,
        );
        $this->assertSame(404, $updateCrossResp->getStatusCode());

        $reabrirValidoReq = $this->criarReabrirRequest([
            'motivo' => 'Prorrogação autorizada pela diretoria.',
            'data_fim_prazo' => now()->addDays(10)->format('d/m/Y'),
        ]);
        $reabrirCrossResp = $this->controller->reabrir(
            $reabrirValidoReq,
            $avaliacao,
            app(ReabrirProrrogarAvaliacaoUseCase::class),
            $tenantContext,
        );
        $this->assertSame(404, $reabrirCrossResp->getStatusCode());

        $historicoCrossResp = $this->controller->historicoProrrogacoes($avaliacao, $tenantContext, $repository);
        $this->assertSame(404, $historicoCrossResp->getStatusCode());

        // 5. Tenant 10 reabre com sucesso e consulta histórico
        $this->actingAs($user10);
        $reabrirOkResp = $this->controller->reabrir(
            $reabrirValidoReq,
            $avaliacao,
            app(ReabrirProrrogarAvaliacaoUseCase::class),
            $tenantContext,
        );
        $this->assertSame(200, $reabrirOkResp->getStatusCode());
        $payload = $reabrirOkResp->getData(true);
        $this->assertSame('Avaliação reaberta/prorrogada com sucesso.', $payload['msg']);
        $this->assertSame(StatusAvaliacao::ABERTA->value, $payload['avaliacao']['status']);
        $this->assertSame(1, $payload['avaliacao']['prorrogacoes_count']);
        $this->assertSame(10, (int) $payload['historico']['empresa_id']);

        $historicoOkResp = $this->controller->historicoProrrogacoes($avaliacao, $tenantContext, $repository);
        $this->assertSame(200, $historicoOkResp->getStatusCode());
        $this->assertCount(1, $historicoOkResp->getData(true)['itens']);
    }

    /**
     * @param  array<string, string>  $dados
     */
    private function criarReabrirRequest(array $dados): ReabrirAvaliacaoRequest
    {
        $request = ReabrirAvaliacaoRequest::create('/avaliacao/reabrir', 'POST', $dados);
        $request->setContainer($this->app);
        $request->setRedirector($this->app->make('redirect'));
        $request->setValidator($this->app['validator']->make($dados, [
            'motivo' => ['required', 'string'],
            'data_fim_prazo' => ['required', 'string'],
        ]));

        return $request;
    }

    private function criarUsuario(int $id, int $empresaId, string $nome): User
    {
        DB::table('users')->insert([
            'id' => $id,
            'nome' => $nome,
            'login' => "user{$id}@teste.local",
            'tipo' => User::ADMINISTRADOR,
            'ativo' => 1,
            'empresa_id' => $empresaId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::query()->findOrFail($id);
    }
}
