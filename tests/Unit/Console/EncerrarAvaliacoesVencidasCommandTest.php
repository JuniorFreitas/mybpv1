<?php

namespace Tests\Unit\Console;

use App\Models\Avaliacao;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EncerrarAvaliacoesVencidasCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('avaliacoes', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('empresa_id');
            $table->string('titulo')->nullable();
            $table->string('status');
            $table->boolean('ativo')->default(true);
            $table->dateTime('data_fim_prazo')->nullable();
        });
    }

    #[Test]
    public function encerra_aberta_e_aguardando_inicio_vencidas(): void
    {
        $ontem = now()->subDay()->format('Y-m-d') . ' 23:59:59';
        $amanha = now()->addDay()->format('Y-m-d') . ' 23:59:59';

        $idAbertaVencida = DB::table('avaliacoes')->insertGetId([
            'empresa_id' => 10,
            'titulo' => 'Aberta vencida',
            'status' => Avaliacao::STATUS_ABERTA,
            'ativo' => 1,
            'data_fim_prazo' => $ontem,
        ]);

        $idAguardandoVencida = DB::table('avaliacoes')->insertGetId([
            'empresa_id' => 10,
            'titulo' => 'Aguardando vencida',
            'status' => Avaliacao::STATUS_AGUARDANDO_INICIO,
            'ativo' => 1,
            'data_fim_prazo' => $ontem,
        ]);

        $idAguardandoFutura = DB::table('avaliacoes')->insertGetId([
            'empresa_id' => 10,
            'titulo' => 'Aguardando futura',
            'status' => Avaliacao::STATUS_AGUARDANDO_INICIO,
            'ativo' => 1,
            'data_fim_prazo' => $amanha,
        ]);

        $exit = Artisan::call('mybp:encerrar-avaliacoes-vencidas');
        $this->assertSame(0, $exit);

        $this->assertSame(Avaliacao::STATUS_ENCERRADA, DB::table('avaliacoes')->where('id', $idAbertaVencida)->value('status'));
        $this->assertSame(Avaliacao::STATUS_ENCERRADA, DB::table('avaliacoes')->where('id', $idAguardandoVencida)->value('status'));
        $this->assertSame(Avaliacao::STATUS_AGUARDANDO_INICIO, DB::table('avaliacoes')->where('id', $idAguardandoFutura)->value('status'));
    }
}
