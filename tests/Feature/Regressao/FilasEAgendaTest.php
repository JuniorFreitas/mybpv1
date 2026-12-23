<?php

namespace Tests\Feature\Regressao;

use App\Jobs\Admissao\Apontamento\Cih\JobExportaCihCsv;
use App\Jobs\Admissao\Importacao\ImportJob;
use App\Jobs\Admissao\Processo\JobExportarExcel;
use App\Jobs\AssinaturaDigital\JobProcessarEnvioAssinatura;
use App\Jobs\Excel\JobExportaPosAdmissao;
use App\Jobs\Excel\Relatorios\JobExportaEfetivo;
use App\Jobs\JobExportaAdmissoes;
use App\Jobs\JobExportaAvaliacaoExperienciaExcel;
use App\Jobs\JobExportaAvaliacoesCsv;
use App\Jobs\JobExportaCihCsvFinal;
use App\Jobs\JobExportaNpsExcel;
use App\Jobs\JobExportaParecerRota;
use App\Jobs\JobExportaRequisicaoVaga;
use App\Jobs\JobExportaTreinamentos;
use App\Jobs\JobRelatorioTreinamentoVencimento;
use App\Jobs\Movimentacao\AdmissaoPrevista\JobAdmissaoPrevistaExportaExcel;
use App\Jobs\Movimentacao\DemissaoPrevista\JobDemissaoPrevistaExportaExcel;
use App\Jobs\Movimentacao\FeriasPrevista\JobFeriasPrevistaExportaExcel;
use App\Jobs\Movimentacao\MudaCargoPrevista\JobMudaCargoPrevistaExportaExcel;
use App\Jobs\Movimentacao\MudaIntermitenteFixoPrevista\JobMudaIntermitenteFixoPrevistaExportaExcel;
use App\Jobs\Movimentacao\TransferenciaPrevista\JobTransferenciaPrevistaExportaExcel;
use App\Jobs\Movimentacao\ValorExtraPrevista\JobValorExtraPrevistaExportaExcel;
use App\Models\Cliente;
use App\Models\User;
use Illuminate\Console\Scheduling\CallbackEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Tests\Support\BancoCompleto;
use Tests\TestCase;

/**
 * Regressão de filas e agenda: toda exportação e toda tarefa agendada roda, sem dados, no banco completo.
 * Exportação nova (job com `ComoQuemPediu`) precisa entrar em `exportacoes()`, senão o teste falha.
 * O que já falhava fica em `tests/fixtures/regressao/filas.txt`, que só pode diminuir.
 */
// Em processo próprio: as exportações fixam memory_limit, que falha se a suíte já usou mais que isso.
#[RunTestsInSeparateProcesses]
class FilasEAgendaTest extends TestCase
{
    use BancoCompleto;

    /** Jobs que rodam como quem pediu mas não são exportação (têm teste próprio ou exigem arquivo). */
    private const SEM_EXECUCAO = [
        ImportJob::class,
        JobProcessarEnvioAssinatura::class,
    ];

    private Cliente $empresa;

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();
        config(['activitylog.enabled' => false, 'broadcasting.default' => 'null', 'logging.default' => 'null', 'queue.default' => 'sync']);
        $this->criarBancoCompleto();
        Http::preventStrayRequests();
        Mail::fake();
        Notification::fake();
        foreach (array_keys(config('filesystems.disks')) as $disco) {
            Storage::fake($disco);
        }
        [$this->empresa, $this->usuario] = $this->criarEmpresaEUsuario();
    }

    public function test_toda_exportacao_roda_sem_dados(): void
    {
        $falhas = [];
        foreach ($this->exportacoes() as $classe => $argumentos) {
            try {
                dispatch_sync(new $classe(...$argumentos($this->usuario, $this->empresa)));
            } catch (\Throwable $e) {
                $falhas[$classe] = $classe.' :: '.class_basename($e).' '.substr(explode(' (Connection', $e->getMessage())[0], 0, 120);
            }
            $this->app['auth']->forgetGuards();
        }

        $this->conferir('filas', $falhas);
    }

    public function test_toda_tarefa_agendada_roda_sem_dados(): void
    {
        $falhas = [];
        $schedule = $this->app->make(Schedule::class);
        if ($schedule->events() === []) {
            require base_path('routes/schedule.php');
        }
        $eventos = $schedule->events();
        $this->assertGreaterThan(15, count($eventos), 'A agenda não foi carregada.');

        foreach ($eventos as $evento) {
            $nome = (string) $evento->description;
            if ($nome === 'horizon_snapshot') {
                continue; // precisa de Redis
            }
            try {
                if ($evento instanceof CallbackEvent) {
                    $evento->run($this->app);
                    if (($codigo = $evento->exitCode) !== 0) {
                        $falhas[$nome] = "{$nome} :: saída {$codigo}";
                    }
                } else {
                    $comando = trim((string) preg_replace('/^.*artisan\W+/', '', (string) $evento->command));
                    if (($codigo = Artisan::call($comando)) !== 0) {
                        $falhas[$nome] = "{$nome} :: saída {$codigo}";
                    }
                }
            } catch (\Throwable $e) {
                $falhas[$nome] = $nome.' :: '.class_basename($e).' '.substr(explode(' (Connection', $e->getMessage())[0], 0, 120);
            }
        }

        $this->conferir('agenda', $falhas);
    }

    public function test_exportacao_nova_precisa_de_cobertura(): void
    {
        $comoQuemPediu = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(app_path('Jobs'), \FilesystemIterator::SKIP_DOTS)) as $arquivo) {
            if (str_contains((string) file_get_contents($arquivo->getPathname()), 'new ComoQuemPediu(')) {
                $comoQuemPediu[] = 'App\\'.str_replace('/', '\\', substr($arquivo->getPathname(), strlen(app_path()) + 1, -4));
            }
        }

        $faltando = array_values(array_diff($comoQuemPediu, array_keys($this->exportacoes()), self::SEM_EXECUCAO));
        $this->assertSame([], $faltando, 'Inclua em exportacoes() deste teste: '.implode(', ', $faltando));
    }

    /** @param array<string, string> $falhas */
    private function conferir(string $lista, array $falhas): void
    {
        ksort($falhas);
        $arquivo = base_path("tests/fixtures/regressao/{$lista}.txt");
        if (getenv('ATUALIZAR_REGRESSAO')) {
            file_put_contents($arquivo, implode("\n", $falhas).($falhas ? "\n" : ''));
        }
        $conhecidas = [];
        foreach (is_file($arquivo) ? file($arquivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [] as $linha) {
            $conhecidas[explode(' :: ', $linha)[0]] = $linha;
        }

        $this->assertSame([], array_values(array_diff_key($falhas, $conhecidas)), "Passou a falhar em {$lista}.");
        $this->assertSame([], array_values(array_diff_key($conhecidas, $falhas)), "Já não falha: tire de {$lista}.txt.");
    }

    /** @return array<class-string, \Closure(User, Cliente): array<int, mixed>> */
    private function exportacoes(): array
    {
        return [
            JobAdmissaoPrevistaExportaExcel::class => fn (User $u, Cliente $e) => [$u->id, 'Local', 'a.xlsx', []],
            JobDemissaoPrevistaExportaExcel::class => fn (User $u, Cliente $e) => [$u->id, 'Local', 'a.xlsx', []],
            JobFeriasPrevistaExportaExcel::class => fn (User $u, Cliente $e) => [$u->id, 'Local', 'a.xlsx', []],
            JobMudaCargoPrevistaExportaExcel::class => fn (User $u, Cliente $e) => [$u->id, 'Local', 'a.xlsx', []],
            JobMudaIntermitenteFixoPrevistaExportaExcel::class => fn (User $u, Cliente $e) => [$u->id, 'Local', 'a.xlsx', []],
            JobTransferenciaPrevistaExportaExcel::class => fn (User $u, Cliente $e) => [$u->id, 'Local', 'a.xlsx', []],
            JobValorExtraPrevistaExportaExcel::class => fn (User $u, Cliente $e) => [$u->id, 'Local', 'a.xlsx', []],
            JobExportaAdmissoes::class => fn (User $u, Cliente $e) => [$u->id, [], 'a.xlsx'],
            JobExportaTreinamentos::class => fn (User $u, Cliente $e) => [$u->id, [], 'a.xlsx'],
            JobExportaParecerRota::class => fn (User $u, Cliente $e) => [$u->id, [], 'a.xlsx'],
            JobRelatorioTreinamentoVencimento::class => fn (User $u, Cliente $e) => [$u->id, [], 'a.xlsx', 'chave'],
            JobExportaRequisicaoVaga::class => fn (User $u, Cliente $e) => [$u->id, 'Local', 'a.xlsx', []],
            JobExportaCihCsvFinal::class => fn (User $u, Cliente $e) => [$u->id, 'Local', 'a.csv', [], 'centro_custo'],
            JobExportaAvaliacoesCsv::class => fn (User $u, Cliente $e) => [$u->id, 'Local', 'a.csv', []],
            JobExportaNpsExcel::class => fn (User $u, Cliente $e) => [$u->id, 'a.xlsx', []],
            JobExportaAvaliacaoExperienciaExcel::class => fn (User $u, Cliente $e) => [$u->id, []],
            JobExportaPosAdmissao::class => fn (User $u, Cliente $e) => [$u->id, $e->id, ['selecionados' => []]],
            JobExportaEfetivo::class => fn (User $u, Cliente $e) => [$u->id, $e->id],
            JobExportarExcel::class => fn (User $u, Cliente $e) => [$u->id, 'Local', [], 'a.xlsx'],
            JobExportaCihCsv::class => fn (User $u, Cliente $e) => [$u->id, 'Local', 'a.csv', [], 'centro_custo'],
            \App\Jobs\Relatorios\Ferias\Vencimento\JobExportarExcel::class => fn (User $u, Cliente $e) => [$u->id, 'Local', [], 'a.xlsx'],
            \App\Jobs\Relatorios\VencimentoAso\JobExportarExcel::class => fn (User $u, Cliente $e) => [$u->id, 'Local', [], 'a.xlsx'],
        ];
    }
}
