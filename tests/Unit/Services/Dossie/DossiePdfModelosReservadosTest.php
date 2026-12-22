<?php

namespace Tests\Unit\Services\Dossie;

use App\Models\Cliente;
use App\Services\Dossie\DossiePdfService;
use App\Services\Dossie\DossieTipoCadastroService;
use DomainException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class DossiePdfModelosReservadosTest extends TestCase
{
    public function test_assert_modelo_bloqueia_apelido_diferente(): void
    {
        $service = app(DossiePdfService::class);
        $cliente = new Cliente(['apelido' => 'outraempresa']);

        $this->expectException(NotFoundHttpException::class);
        $service->assertModeloPermitidoParaCliente('aditivoilscampo', $cliente);
    }

    public function test_assert_modelo_permite_iluminar(): void
    {
        $service = app(DossiePdfService::class);
        $cliente = new Cliente(['apelido' => 'iluminar']);

        $service->assertModeloPermitidoParaCliente('aditivoilscampo', $cliente);
        $service->assertModeloPermitidoParaCliente('aditivoise', $cliente);
        $service->assertModeloPermitidoParaCliente('valetransporte', $cliente);

        $this->assertTrue(true);
    }

    public function test_assert_rejeita_tipo_modelo_com_path_traversal(): void
    {
        $service = app(DossiePdfService::class);
        $cliente = new Cliente(['apelido' => 'outraempresa']);

        $this->expectException(NotFoundHttpException::class);
        $service->assertModeloPermitidoParaCliente('customizado.iluminar.aditivoilscampo', $cliente);
    }

    public function test_cadastro_bloqueia_tipo_modelo_reservado_para_outra_empresa(): void
    {
        $this->garantirClientes();
        $service = app(DossieTipoCadastroService::class);

        $this->expectException(DomainException::class);
        $service->assertModeloNaoReservado('aditivoise', 10);
    }

    public function test_cadastro_permite_tipo_modelo_reservado_para_iluminar(): void
    {
        $this->garantirClientes();
        $service = app(DossieTipoCadastroService::class);

        $service->assertModeloNaoReservado('aditivoilscampo', 57861);
        $this->assertTrue(true);
    }

    private function garantirClientes(): void
    {
        if (! Schema::hasTable('clientes')) {
            Schema::create('clientes', function (Blueprint $table) {
                $table->id();
                $table->string('apelido')->nullable();
            });
        }

        if (! Schema::hasColumn('clientes', 'apelido')) {
            Schema::table('clientes', function (Blueprint $table) {
                $table->string('apelido')->nullable();
            });
        }

        \DB::table('clientes')->updateOrInsert(['id' => 10], ['apelido' => 'outra']);
        \DB::table('clientes')->updateOrInsert(['id' => 57861], ['apelido' => 'iluminar']);
    }
}
