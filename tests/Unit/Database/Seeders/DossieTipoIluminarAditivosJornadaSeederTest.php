<?php

namespace Tests\Unit\Database\Seeders;

use App\Models\DossieTipo;
use Database\Seeders\DossieTipoIluminarAditivosJornadaSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class DossieTipoIluminarAditivosJornadaSeederTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->garantirTabela();
    }

    public function test_seeder_cria_dois_tipos_somente_para_iluminar(): void
    {
        (new DossieTipoIluminarAditivosJornadaSeeder())->run();

        $tipos = DossieTipo::query()
            ->where('empresa_id', DossieTipoIluminarAditivosJornadaSeeder::EMPRESA_ID)
            ->whereIn('tipo', ['AditivoIlsCampo', 'AditivoIse'])
            ->orderBy('ordem')
            ->get();

        $this->assertCount(2, $tipos);
        $this->assertSame('aditivoilscampo', $tipos[0]->tipo_modelo);
        $this->assertSame('aditivoise', $tipos[1]->tipo_modelo);
        $this->assertTrue((bool) $tipos[0]->tem_modelo);
        $this->assertTrue((bool) $tipos[1]->tem_modelo);
        $this->assertFalse((bool) $tipos[0]->permite_assinatura);
        $this->assertFalse((bool) $tipos[1]->permite_assinatura);

        $ativos = DossieTipo::ativosOrdenados(DossieTipoIluminarAditivosJornadaSeeder::EMPRESA_ID)
            ->pluck('tipo')
            ->all();
        $this->assertContains('AditivoIlsCampo', $ativos);
        $this->assertContains('AditivoIse', $ativos);

        $outros = DossieTipo::ativosOrdenados(999999)->pluck('tipo')->all();
        $this->assertNotContains('AditivoIlsCampo', $outros);
        $this->assertNotContains('AditivoIse', $outros);
    }

    public function test_seeder_e_idempotente(): void
    {
        $seeder = new DossieTipoIluminarAditivosJornadaSeeder();
        $seeder->run();
        $seeder->run();

        $count = DossieTipo::query()
            ->where('empresa_id', DossieTipoIluminarAditivosJornadaSeeder::EMPRESA_ID)
            ->whereIn('tipo', ['AditivoIlsCampo', 'AditivoIse'])
            ->count();

        $this->assertSame(2, $count);
    }

    public function test_views_dos_modelos_existem_com_horarios_distintos(): void
    {
        $this->assertTrue(View::exists('pdf.historico.dossie.customizado.iluminar.aditivoilscampo'));
        $this->assertTrue(View::exists('pdf.historico.dossie.customizado.iluminar.aditivoise'));
        $this->assertTrue(View::exists('pdf.historico.dossie.customizado.iluminar.partials.aditivo_jornada_5x2'));
        $this->assertFalse(View::exists('pdf.historico.dossie.aditivoilscampo'));
        $this->assertFalse(View::exists('pdf.historico.dossie.aditivoise'));

        $ils = file_get_contents(resource_path('views/pdf/historico/dossie/customizado/iluminar/aditivoilscampo.blade.php'));
        $ise = file_get_contents(resource_path('views/pdf/historico/dossie/customizado/iluminar/aditivoise.blade.php'));

        $this->assertNotFalse($ils);
        $this->assertNotFalse($ise);
        $this->assertStringContainsString("'entrada' => '07h00'", $ils);
        $this->assertStringContainsString("'saida' => '16h24'", $ils);
        $this->assertStringContainsString("'entrada' => '08h00'", $ise);
        $this->assertStringContainsString("'saida' => '17h24'", $ise);
    }

    private function garantirTabela(): void
    {
        if (Schema::hasTable('dossie_tipos')) {
            if (!Schema::hasColumn('dossie_tipos', 'modelo_arquivo_id')) {
                Schema::table('dossie_tipos', function (Blueprint $table) {
                    $table->unsignedBigInteger('modelo_arquivo_id')->nullable();
                });
            }
            DossieTipo::query()->delete();

            return;
        }

        Schema::create('dossie_tipos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->string('tipo', 100);
            $table->string('chave', 100);
            $table->string('label', 255);
            $table->string('tipo_modelo', 100)->nullable();
            $table->string('tipo_documento', 100)->nullable();
            $table->boolean('tem_modelo')->default(false);
            $table->boolean('permite_assinatura')->default(false);
            $table->unsignedBigInteger('modelo_arquivo_id')->nullable();
            $table->unsignedInteger('ordem')->default(0);
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });
    }
}
