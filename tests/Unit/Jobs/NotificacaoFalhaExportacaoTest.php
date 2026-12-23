<?php

namespace Tests\Unit\Jobs;

use App\Events\Notificacoes\NotificacaoEvent;
use App\Jobs\Concerns\NotificaFalhaExportacao;
use App\Jobs\JobExportaAdmissoes;
use App\Jobs\JobExportaParecerRota;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * E2-16 — exportação que falha avisa "não foi possível gerar" (antes: "está pronto" ou nenhum aviso),
 * sem levar a mensagem técnica da exceção ao navegador.
 */
class NotificacaoFalhaExportacaoTest extends TestCase
{
    public function test_falha_de_admissoes_nao_avisa_que_esta_pronto(): void
    {
        Event::fake([NotificacaoEvent::class]);

        (new JobExportaAdmissoes(7, [], 'admissoes.xlsx', 'export_admissoes_7'))
            ->failed(new \RuntimeException('SQLSTATE[HY000]: General error'));

        Event::assertNotDispatched(NotificacaoEvent::class, fn (NotificacaoEvent $e) => $e->evento === NotificacaoEvent::EXPORTACAO_EXCEL);
        Event::assertDispatched(NotificacaoEvent::class, function (NotificacaoEvent $e) {
            return $e->evento === NotificacaoEvent::EXPORTACAO_FALHA
                && $e->dados === ['user_id' => 7, 'local' => 'Relatório de Admissões'];
        });
    }

    public function test_falha_de_parecer_rota_usa_evento_que_o_front_escuta(): void
    {
        Event::fake([NotificacaoEvent::class]);

        (new JobExportaParecerRota(9, [], 'parecer.xlsx', 'export_parecer_9'))
            ->failed(new \RuntimeException('Connection refused'));

        Event::assertDispatched(NotificacaoEvent::class, function (NotificacaoEvent $e) {
            return $e->evento === NotificacaoEvent::EXPORTACAO_FALHA
                && ! str_contains(json_encode($e->dados), 'Connection refused');
        });
    }

    public function test_evento_de_falha_grava_aviso_sem_detalhe_tecnico(): void
    {
        $this->criarTabelas();

        $payload = (new NotificacaoEvent(['user_id' => 5, 'local' => 'Parecer Rota'], NotificacaoEvent::EXPORTACAO_FALHA, NotificacaoEvent::TIPO_PADRAO))
            ->broadcastWith();

        $this->assertSame(5, $payload['user_id']);
        $this->assertSame('Não foi possível gerar o arquivo Parecer Rota', $payload['payload']['titulo']);
        $this->assertStringNotContainsString('pronto', $payload['payload']['titulo']);
        $this->assertDatabaseHas('notificacoes', ['user_id' => 5, 'visto' => false]);
    }

    public function test_evento_desconhecido_nao_transmite_os_dados_brutos(): void
    {
        $evento = new NotificacaoEvent(['user_id' => 5, 'error_message' => 'SQLSTATE[42S22]'], 'evento_inexistente');

        $this->assertSame([], $evento->broadcastWith());
    }

    public function test_aviso_ignora_usuario_ausente_e_nao_derruba_o_failed(): void
    {
        $job = new class
        {
            use NotificaFalhaExportacao;

            public function avisar(mixed $userId): void
            {
                $this->notificarFalhaExportacao($userId, 'Teste');
            }
        };

        Event::fake([NotificacaoEvent::class]);
        $job->avisar(null);
        $job->avisar(0);
        Event::assertNotDispatched(NotificacaoEvent::class);

        Event::swap(new class extends Dispatcher
        {
            public function dispatch($event, $payload = [], $halt = false)
            {
                throw new \RuntimeException('Reverb fora do ar');
            }
        });
        Log::spy();

        $job->avisar(3);

        Log::shouldHaveReceived('warning')->once();
    }

    public function test_job_que_avisa_pronto_e_tem_failed_tambem_avisa_a_falha(): void
    {
        $semAviso = [];
        foreach (glob(app_path('Jobs').'/{,*/,*/*/}*.php', GLOB_BRACE) as $arquivo) {
            $codigo = file_get_contents($arquivo);
            $avisaPronto = preg_match("/NotificacaoEvent::EXPORTACAO_(EXCEL|PDF)\\b|'exportacao_(excel|pdf)'/", $codigo) === 1;
            if ($avisaPronto && str_contains($codigo, 'function failed(') && ! str_contains($codigo, 'notificarFalhaExportacao(')) {
                $semAviso[] = substr($arquivo, strlen(base_path()) + 1);
            }
        }

        $this->assertSame([], $semAviso, "Exportação com failed() que não avisa a falha (use NotificaFalhaExportacao):\n".implode("\n", $semAviso));
    }

    private function criarTabelas(): void
    {
        Schema::dropIfExists('notificacoes');
        Schema::create('notificacoes', function (Blueprint $table) {
            $table->id();
            $table->string('tipo');
            $table->json('payload');
            $table->unsignedBigInteger('user_id');
            $table->boolean('visto')->default(false);
            $table->timestamps();
        });
        Schema::dropIfExists('activity_log');
        Schema::create('activity_log', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('log_name')->nullable();
            $table->text('description')->nullable();
            $table->nullableMorphs('subject');
            $table->nullableMorphs('causer');
            $table->json('properties')->nullable();
            $table->uuid('batch_uuid')->nullable();
            $table->string('event')->nullable();
            $table->string('descricao')->nullable();
            $table->timestamps();
        });
    }
}
