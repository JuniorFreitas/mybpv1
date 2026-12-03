<?php

namespace Tests\Unit\Jobs\Movimentacao;

use App\Events\Notificacoes\NotificacaoEvent;
use App\Jobs\Movimentacao\AdmissaoPrevista\JobAdmissaoPrevistaExportaExcel;
use App\Jobs\Movimentacao\Concerns\ControlaExportacaoPrevista;
use App\Jobs\Movimentacao\DemissaoPrevista\JobDemissaoPrevistaExportaExcel;
use App\Jobs\Movimentacao\FeriasPrevista\JobFeriasPrevistaExportaExcel;
use App\Jobs\Movimentacao\MudaCargoPrevista\JobMudaCargoPrevistaExportaExcel;
use App\Jobs\Movimentacao\MudaIntermitenteFixoPrevista\JobMudaIntermitenteFixoPrevistaExportaExcel;
use App\Jobs\Movimentacao\TransferenciaPrevista\JobTransferenciaPrevistaExportaExcel;
use App\Jobs\Movimentacao\ValorExtraPrevista\JobValorExtraPrevistaExportaExcel;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class ExportacaoPrevistaFilaTest extends TestCase
{
    /** @return array<string, array{0: class-string}> */
    public static function jobsDeExportacao(): array
    {
        return [
            'admissao' => [JobAdmissaoPrevistaExportaExcel::class],
            'demissao' => [JobDemissaoPrevistaExportaExcel::class],
            'ferias' => [JobFeriasPrevistaExportaExcel::class],
            'muda cargo' => [JobMudaCargoPrevistaExportaExcel::class],
            'intermitente fixo' => [JobMudaIntermitenteFixoPrevistaExportaExcel::class],
            'transferencia' => [JobTransferenciaPrevistaExportaExcel::class],
            'valor extra' => [JobValorExtraPrevistaExportaExcel::class],
        ];
    }

    #[DataProvider('jobsDeExportacao')]
    public function test_job_usa_fila_dedicada_com_controle_de_execucao(string $job): void
    {
        $instancia = new $job(1, 'Local', 'arquivo.xlsx', []);

        $this->assertSame('redis-exportacoes', $instancia->connection);
        $this->assertSame('exportacoes', $instancia->queue);
        $this->assertContains(ControlaExportacaoPrevista::class, class_uses($job));
    }

    #[DataProvider('jobsDeExportacao')]
    public function test_retry_after_da_fila_e_maior_que_o_timeout_do_job(string $job): void
    {
        $instancia = new $job(1, 'Local', 'arquivo.xlsx', []);
        $retryAfter = config('queue.connections.redis-exportacoes.retry_after');

        $this->assertGreaterThan($instancia->timeout, $retryAfter);
    }

    public function test_horizon_tem_supervisor_para_a_fila_de_exportacoes(): void
    {
        $supervisor = config('horizon.environments.production.supervisor-exportacoes');

        $this->assertSame('redis-exportacoes', $supervisor['connection']);
        $this->assertSame(['exportacoes'], $supervisor['queue']);
        // Timeout do Horizon: acima do timeout do job e abaixo do retry_after.
        $this->assertGreaterThan(600, $supervisor['timeout']);
        $this->assertLessThan(config('queue.connections.redis-exportacoes.retry_after'), $supervisor['timeout']);
    }

    public function test_falha_no_envio_do_aviso_nao_propaga_para_o_job(): void
    {
        // Ex.: Pusher fora do ar. O arquivo já foi gerado: o job não pode falhar por causa do aviso.
        Event::shouldReceive('dispatch')->andThrow(new RuntimeException('Pusher indisponível'));
        Log::spy();

        $job = new JobAdmissaoPrevistaExportaExcel(7, 'Admissão', 'arquivo.xlsx', []);
        $metodo = new \ReflectionMethod($job, 'notificarUsuario');

        $metodo->invoke($job, NotificacaoEvent::EXPORTACAO_EXCEL);

        Log::shouldHaveReceived('warning')->once();
    }

    public function test_falha_no_aviso_de_falha_definitiva_nao_propaga(): void
    {
        Event::shouldReceive('dispatch')->andThrow(new RuntimeException('Pusher indisponível'));
        Log::spy();

        $job = new JobAdmissaoPrevistaExportaExcel(7, 'Admissão', 'arquivo.xlsx', []);

        $job->failed(new RuntimeException('falha original'));

        Log::shouldHaveReceived('error')->once();
        Log::shouldHaveReceived('warning')->once();
    }

    public function test_falha_definitiva_avisa_o_usuario_sem_expor_a_mensagem_do_erro(): void
    {
        Event::fake([NotificacaoEvent::class]);

        $job = new JobAdmissaoPrevistaExportaExcel(7, 'Admissão', 'arquivo.xlsx', []);
        $job->failed(new RuntimeException('CPF 123.456.789-00 inválido'));

        Event::assertDispatched(NotificacaoEvent::class, function (NotificacaoEvent $evento) {
            return $evento->evento === NotificacaoEvent::EXPORTACAO_FALHOU
                && $evento->dados['user_id'] === 7
                && $evento->dados['local'] === 'Admissão'
                && ! str_contains(json_encode($evento->dados), 'CPF');
        });
    }
}
