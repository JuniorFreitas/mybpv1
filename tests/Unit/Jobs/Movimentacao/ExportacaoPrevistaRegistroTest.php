<?php

namespace Tests\Unit\Jobs\Movimentacao;

use App\Jobs\Movimentacao\AdmissaoPrevista\JobAdmissaoPrevistaExportaExcel;
use App\Jobs\Movimentacao\DemissaoPrevista\JobDemissaoPrevistaExportaExcel;
use App\Jobs\Movimentacao\FeriasPrevista\JobFeriasPrevistaExportaExcel;
use App\Jobs\Movimentacao\MudaCargoPrevista\JobMudaCargoPrevistaExportaExcel;
use App\Jobs\Movimentacao\MudaIntermitenteFixoPrevista\JobMudaIntermitenteFixoPrevistaExportaExcel;
use App\Jobs\Movimentacao\TransferenciaPrevista\JobTransferenciaPrevistaExportaExcel;
use App\Jobs\Movimentacao\ValorExtraPrevista\JobValorExtraPrevistaExportaExcel;
use App\Models\Exportacao;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Registro de download das exportações prévias.
 *
 * Não usa RefreshDatabase: as migrations do projeto não sobem em SQLite.
 * Cria apenas a tabela necessária, em memória.
 */
class ExportacaoPrevistaRegistroTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('exportacaos')) {
            Schema::create('exportacaos', function ($table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->string('arquivo', 255);
                $table->string('local');
                $table->boolean('removido')->default(false);
                $table->timestamps();
            });
        }

        // O LogsActivity do Exportacao grava no activity_log a cada create.
        if (! Schema::hasTable('activity_log')) {
            // Mesmo schema da migration do projeto (2021_07_05_220855).
            Schema::create('activity_log', function ($table) {
                $table->bigIncrements('id');
                $table->string('log_name')->nullable();
                $table->text('description');
                $table->text('descricao');
                $table->integer('subject_id')->nullable();
                $table->string('subject_type')->nullable();
                $table->integer('causer_id')->nullable();
                $table->string('causer_type')->nullable();
                $table->text('properties')->nullable();
                $table->timestamps();
                $table->string('event')->nullable();
                $table->uuid('batch_uuid')->nullable();
            });
        }

        Exportacao::query()->delete();
    }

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
    public function test_reexecucao_nao_duplica_o_registro_de_download(string $job): void
    {
        $arquivo = 'arquivo-' . md5($job) . '.xlsx';
        $instancia = new $job(1, 'Local', $arquivo, []);
        $metodo = new \ReflectionMethod($instancia, 'createExportRecord');

        $metodo->invoke($instancia);
        $metodo->invoke($instancia);

        $this->assertSame(1, Exportacao::where('arquivo', $arquivo)->count());
    }

    public function test_registro_guarda_usuario_local_e_nao_removido(): void
    {
        $instancia = new JobAdmissaoPrevistaExportaExcel(3, 'Admissão', 'admissoes.xlsx', []);

        (new \ReflectionMethod($instancia, 'createExportRecord'))->invoke($instancia);

        $this->assertDatabaseHas('exportacaos', [
            'user_id' => 3,
            'arquivo' => 'admissoes.xlsx',
            'local' => 'Admissão',
            'removido' => false,
        ]);
    }
}
