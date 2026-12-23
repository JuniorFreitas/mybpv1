<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Admissao\Enums\DecisaoRhCartaOferta;
use App\Domain\Admissao\Enums\StatusCartaOferta;
use App\Http\Controllers\CartaOfertaGerencialController;
use App\Jobs\AssinaturaDigital\JobProcessarEnvioAssinatura;
use App\Models\User;
use App\Services\AssinaturaDigital\AssinaturaCotaService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CartaOfertaGerencialMultiTenantTest extends TestCase
{
    private CartaOfertaGerencialController $controller;

    protected function setUp(): void
    {
        parent::setUp();

        config(['activitylog.enabled' => false]);
        Auth::logout();
        Queue::fake();
        $this->criarTabelas();

        $cotaStub = $this->createStub(AssinaturaCotaService::class);
        $this->app->instance(AssinaturaCotaService::class, $cotaStub);

        $this->controller = app(CartaOfertaGerencialController::class);
    }

    #[Test]
    public function enviar_para_assinatura_e_responder_isolam_tenant_e_validam_estados(): void
    {
        $user10 = $this->criarUsuario(101, 10, 'RH 10');
        $user20 = $this->criarUsuario(201, 20, 'RH 20');

        DB::table('curriculos')->insert([
            'id' => 50,
            'nome' => 'Maria',
            'email' => 'maria@ex.com',
        ]);
        DB::table('curriculos')->insert([
            'id' => 51,
            'nome' => 'Sem Email',
            'email' => '',
        ]);
        DB::table('curriculo_carta_oferta')->insert([
            'id' => 1,
            'empresa_id' => 10,
            'curriculo_id' => 50,
            'token' => 'tok-pendente',
            'status' => StatusCartaOferta::PENDENTE_ANEXO->value,
            'local' => 'MyBPIN',
        ]);
        DB::table('curriculo_carta_oferta')->insert([
            'id' => 2,
            'empresa_id' => 10,
            'curriculo_id' => 51,
            'token' => 'tok-sem-email',
            'status' => StatusCartaOferta::PENDENTE_ANEXO->value,
            'local' => 'MyBPIN',
        ]);
        DB::table('curriculo_carta_oferta')->insert([
            'id' => 3,
            'empresa_id' => 10,
            'curriculo_id' => 50,
            'token' => 'tok-aguardando',
            'status' => StatusCartaOferta::AGUARDANDO_RH->value,
            'local' => 'MyBPIN',
        ]);
        DB::table('curriculo_carta_oferta')->insert([
            'id' => 4,
            'empresa_id' => 10,
            'curriculo_id' => 50,
            'token' => 'tok-expirado',
            'status' => StatusCartaOferta::EXPIRADO->value,
            'local' => 'MyBPIN',
        ]);

        // 1. Cross-tenant não envia nem responde
        $this->actingAs($user20);
        $this->assertSame(404, $this->controller->enviarParaAssinatura(Request::create('/enviar', 'POST', ['carta_oferta_id' => 1]))->getStatusCode());
        $this->assertSame(404, $this->controller->responder(Request::create('/responder', 'POST', ['token' => 'tok-aguardando', 'resposta' => DecisaoRhCartaOferta::RECUSADO_RH->value]))->getStatusCode());

        // 2. Tenant 10: candidato sem email -> 422; válido -> 202 + Job
        $this->actingAs($user10);
        $this->assertSame(422, $this->controller->enviarParaAssinatura(Request::create('/enviar', 'POST', ['carta_oferta_id' => 2]))->getStatusCode());
        $this->assertSame(202, $this->controller->enviarParaAssinatura(Request::create('/enviar', 'POST', ['carta_oferta_id' => 1]))->getStatusCode());
        Queue::assertPushed(JobProcessarEnvioAssinatura::class, 1);

        // 3. Resposta RH: expirada -> 422; inválida -> 422; recusa válida -> 201 com mensagem legada
        $this->assertSame(422, $this->controller->responder(Request::create('/responder', 'POST', ['token' => 'tok-expirado', 'resposta' => DecisaoRhCartaOferta::RECUSADO_RH->value]))->getStatusCode());
        $this->assertSame(422, $this->controller->responder(Request::create('/responder', 'POST', ['token' => 'tok-aguardando', 'resposta' => 'status-forjado']))->getStatusCode());

        $respOk = $this->controller->responder(Request::create('/responder', 'POST', [
            'token' => 'tok-aguardando',
            'resposta' => DecisaoRhCartaOferta::RECUSADO_RH->value,
        ]));
        $this->assertSame(201, $respOk->getStatusCode());
        $this->assertSame('Resposta computada com successo!', $respOk->getData(true)['message']);
        $this->assertSame(DecisaoRhCartaOferta::RECUSADO_RH->value, DB::table('curriculo_carta_oferta')->where('id', 3)->value('status'));

        // 4. Sem autenticação -> 403
        Auth::logout();
        $this->assertSame(403, $this->controller->enviarParaAssinatura(Request::create('/enviar', 'POST', ['carta_oferta_id' => 1]))->getStatusCode());
        $this->assertSame(403, $this->controller->responder(Request::create('/responder', 'POST', ['token' => 'tok-aguardando', 'resposta' => DecisaoRhCartaOferta::RECUSADO_RH->value]))->getStatusCode());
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
        Schema::dropIfExists('curriculo_carta_oferta');
        Schema::dropIfExists('curriculos');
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

        Schema::create('curriculos', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->nullable();
            $table->string('email')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('curriculo_carta_oferta', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id');
            $table->unsignedBigInteger('curriculo_id')->nullable();
            $table->string('token')->nullable();
            $table->string('status');
            $table->string('local')->default('MyBPIN');
            $table->json('logs')->nullable();
            $table->timestamps();
        });
    }
}
