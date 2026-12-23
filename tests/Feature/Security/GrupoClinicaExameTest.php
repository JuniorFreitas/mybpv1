<?php

namespace Tests\Feature\Security;

use App\Models\Sistema;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * E1-18 — `Sistema::grupoClinicaExame()` roda dentro do cadastro de cliente (requisição HTTP):
 * fazia `echo` do progresso e da exceção (mensagem, linha e arquivo iam para a resposta), e a
 * consulta de habilidades (`like 'acesso_clinica%'` E `= 'alterar-senha'`) nunca encontrava nada.
 */
class GrupoClinicaExameTest extends TestCase
{
    private const EMPRESA_ID = 10;

    protected function setUp(): void
    {
        parent::setUp();
        config(['activitylog.enabled' => false]);

        foreach (['papeis_habilidades', 'papeis', 'habilidades', 'clientes', 'users'] as $tabela) {
            Schema::dropIfExists($tabela);
        }
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('tipo');
            $table->boolean('ativo')->default(true);
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('clientes', function (Blueprint $table) {
            $table->id();
            $table->string('apelido')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('habilidades', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('descricao')->nullable();
        });
        Schema::create('papeis', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('email')->nullable();
            $table->string('descricao')->nullable();
            $table->boolean('ativo')->default(true);
            $table->boolean('master')->default(false);
            $table->unsignedBigInteger('empresa_id')->nullable();
        });
        Schema::create('papeis_habilidades', function (Blueprint $table) {
            $table->unsignedBigInteger('papel_id');
            $table->unsignedBigInteger('habilidade_id');
        });

        DB::table('users')->insert(['id' => self::EMPRESA_ID, 'nome' => 'Empresa Teste', 'tipo' => User::EMPRESA, 'empresa_id' => self::EMPRESA_ID]);
        DB::table('clientes')->insert(['id' => self::EMPRESA_ID, 'apelido' => 'teste']);
        DB::table('habilidades')->insert([
            ['nome' => 'acesso_clinica'],
            ['nome' => 'acesso_clinica_insert'],
            ['nome' => 'cadastro_clientes'],
        ]);
    }

    public function test_cria_o_grupo_com_as_habilidades_da_clinica_sem_escrever_na_resposta(): void
    {
        ob_start();
        Sistema::grupoClinicaExame(self::EMPRESA_ID);
        $saida = ob_get_clean();

        $this->assertSame('', $saida);
        $papel = DB::table('papeis')->where('nome', 'TESTE - Clinica Exame')->first();
        $this->assertNotNull($papel);
        $habilidades = DB::table('papeis_habilidades')
            ->join('habilidades', 'habilidades.id', '=', 'papeis_habilidades.habilidade_id')
            ->where('papel_id', $papel->id)->orderBy('nome')->pluck('nome')->all();
        $this->assertSame(['acesso_clinica', 'acesso_clinica_insert'], $habilidades);
    }

    public function test_grupo_existente_ganha_so_as_habilidades_que_faltam(): void
    {
        $papel = DB::table('papeis')->insertGetId(['nome' => 'TESTE - Clinica Exame', 'empresa_id' => self::EMPRESA_ID]);
        $acessoClinica = DB::table('habilidades')->where('nome', 'acesso_clinica')->value('id');
        $outra = DB::table('habilidades')->where('nome', 'cadastro_clientes')->value('id');
        DB::table('papeis_habilidades')->insert([
            ['papel_id' => $papel, 'habilidade_id' => $acessoClinica],
            ['papel_id' => $papel, 'habilidade_id' => $outra], // dada à mão: fica
        ]);

        $this->assertContains('Acrescentando 1 habilidade(s) ao Grupo Clinica Exame da Empresa Teste...', $this->rodar());

        $this->assertSame(['acesso_clinica', 'acesso_clinica_insert', 'cadastro_clientes'], $this->habilidadesDo($papel));
        $this->assertSame(1, DB::table('papeis')->count());

        // Rodar de novo não duplica.
        $this->assertContains('Grupo Clinica Exame ja existe na Empresa Teste e tem as habilidades...', $this->rodar());
        $this->assertSame(3, DB::table('papeis_habilidades')->where('papel_id', $papel)->count());
    }

    public function test_simular_nao_grava_nada(): void
    {
        $papel = DB::table('papeis')->insertGetId(['nome' => 'TESTE - Clinica Exame', 'empresa_id' => self::EMPRESA_ID]);

        $linhas = $this->rodar(simular: true);
        $this->assertSame('Iniciando (simulação: nada será gravado)...', $linhas[0]);
        $this->assertContains('Acrescentaria 2 habilidade(s) ao Grupo Clinica Exame da Empresa Teste...', $linhas);
        $this->assertSame([], $this->habilidadesDo($papel));

        DB::table('papeis')->delete();
        $this->assertContains('Criaria Grupo Clinica Exame para Empresa Teste...', $this->rodar(simular: true));
        $this->assertSame(0, DB::table('papeis')->count());
    }

    public function test_grupo_de_mesmo_nome_em_outra_empresa_nao_e_alterado(): void
    {
        $papel = DB::table('papeis')->insertGetId(['nome' => 'TESTE - Clinica Exame', 'empresa_id' => 99]);

        $this->assertContains('Grupo TESTE - Clinica Exame pertence a outra empresa; nada alterado para Empresa Teste...', $this->rodar());

        $this->assertSame([], $this->habilidadesDo($papel));
    }

    /**
     * Pelo método, não pelo comando: `routes/MybpCommand.php` entra por `include_once`, que só registra
     * os comandos no primeiro boot do processo de testes.
     *
     * @return list<string>
     */
    private function rodar(bool $simular = false): array
    {
        $linhas = [];
        Sistema::grupoClinicaExame(self::EMPRESA_ID, function (string $linha) use (&$linhas) {
            $linhas[] = $linha;
        }, $simular);

        return $linhas;
    }

    /** @return list<string> */
    private function habilidadesDo(int $papel): array
    {
        return DB::table('papeis_habilidades')
            ->join('habilidades', 'habilidades.id', '=', 'papeis_habilidades.habilidade_id')
            ->where('papel_id', $papel)->orderBy('nome')->pluck('nome')->all();
    }

    public function test_progresso_vai_so_para_quem_pede(): void
    {
        $linhas = [];
        Sistema::grupoClinicaExame(self::EMPRESA_ID, function (string $linha) use (&$linhas) {
            $linhas[] = $linha;
        });

        $this->assertSame('Iniciando...', $linhas[0]);
        $this->assertSame('Fim...', end($linhas));
    }

    public function test_erro_nao_mostra_arquivo_nem_mensagem_tecnica(): void
    {
        Schema::drop('papeis');
        $linhas = [];

        ob_start();
        Sistema::grupoClinicaExame(self::EMPRESA_ID, function (string $linha) use (&$linhas) {
            $linhas[] = $linha;
        });
        $this->assertSame('', ob_get_clean());

        $erro = end($linhas);
        $this->assertStringStartsWith('Não foi possível criar o grupo da clínica.', $erro);
        $this->assertStringNotContainsString('.php', $erro);
        $this->assertStringNotContainsString('papeis', $erro);
    }
}
