<?php

namespace Tests\Feature\Administracao;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * E2-17 — a busca por texto da Ata de Reunião e do Planejamento Diário dava erro 500:
 * filtrava a coluna `assunto` e a relação `Respostas`, que esses models não têm (trecho copiado
 * de Ocorrência). A busca procura no que cada tela mostra.
 */
class BuscaAtaReuniaoPlanejamentoDiarioTest extends TestCase
{
    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();
        config(['activitylog.enabled' => false]);
        Gate::define('administracao_atareuniao', fn () => true);
        Gate::define('administracao_atareuniao_privilegio_adm', fn () => true);
        Gate::define('administracao_planejamentodiario', fn () => true);
        $this->withoutMiddleware();
        $this->criarTabelas();
        $this->usuario = $this->criarUsuario();
        $this->actingAs($this->usuario);
    }

    public function test_ata_de_reuniao_busca_por_local_assunto_e_participante(): void
    {
        $sala = $this->criarAta('Sala de treinamento', 'Revisão do orçamento', 'Fulano Participante');
        $obra = $this->criarAta('Canteiro de obras', 'Cronograma de mobilização', 'Beltrano Convidado');

        $this->assertSame([$sala], $this->buscarAtas('treinamento'));
        $this->assertSame([$obra], $this->buscarAtas('mobilização'));
        $this->assertSame([$obra], $this->buscarAtas('Beltrano'));
        $this->assertSame([], $this->buscarAtas('inexistente'));
    }

    public function test_ata_de_reuniao_sem_busca_lista_todas(): void
    {
        $this->criarAta('Sala 1', 'Assunto 1', 'Pessoa 1');
        $this->criarAta('Sala 2', 'Assunto 2', 'Pessoa 2');

        $this->assertCount(2, $this->buscarAtas(''));
    }

    public function test_planejamento_diario_busca_por_tarefas_importante_e_tarefa(): void
    {
        $segunda = $this->criarPlanejamento('Ligar para fornecedor', 'Prazo do contrato', 'Enviar relatório semanal');
        $terca = $this->criarPlanejamento('Visita técnica', 'Levar EPI', 'Atualizar planilha de custos');

        $this->assertSame([$segunda], $this->buscarPlanejamentos('fornecedor'));
        $this->assertSame([$terca], $this->buscarPlanejamentos('EPI'));
        $this->assertSame([$terca], $this->buscarPlanejamentos('planilha'));
        $this->assertSame([], $this->buscarPlanejamentos('inexistente'));
    }

    public function test_planejamento_diario_busca_so_os_do_proprio_usuario(): void
    {
        $meu = $this->criarPlanejamento('Reunião com a equipe', null, null);
        $outro = $this->criarUsuario();
        $this->criarPlanejamento('Reunião com a diretoria', null, null, $outro->id);

        $this->assertSame([$meu], $this->buscarPlanejamentos('Reunião'));
    }

    /** @return list<int> */
    private function buscarAtas(string $termo): array
    {
        $resposta = $this->postJson('/g/administracao/atareuniao/atualizar', ['campoBusca' => $termo, 'porPagina' => 20])
            ->assertOk();

        return $this->ids($resposta->json('dados.items'));
    }

    /** @return list<int> */
    private function buscarPlanejamentos(string $termo): array
    {
        $resposta = $this->postJson('/g/administracao/planejamentodiario/atualizar', ['campoBusca' => $termo, 'porPagina' => 20])
            ->assertOk();

        return $this->ids($resposta->json('dados.items'));
    }

    /** @return list<int> */
    private function ids(array $itens): array
    {
        $ids = array_map(fn (array $item) => (int) $item['id'], $itens);
        sort($ids);

        return $ids;
    }

    private function criarAta(string $local, string $assunto, string $participante): int
    {
        $id = DB::table('ata_reuniaos')->insertGetId([
            'quem_cadastrou' => $this->usuario->id,
            'local' => $local,
            'data_inicio' => '2026-11-20 09:00:00',
            'data_fim' => '2026-11-20 10:00:00',
            'empresa_id' => $this->usuario->empresa_id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('ata_reuniao_assuntos')->insert(['ata_reuniao_id' => $id, 'assunto' => $assunto]);
        DB::table('ata_reuniao_participantes')->insert(['ata_reuniao_id' => $id, 'nome' => $participante, 'funcao' => 'Analista']);

        return $id;
    }

    private function criarPlanejamento(string $agendadas, ?string $importante, ?string $tarefa, ?int $userId = null): int
    {
        $id = DB::table('planejamento_diarios')->insertGetId([
            'user_id' => $userId ?? $this->usuario->id,
            'data' => '2026-11-20',
            'tarefas_agendadas' => $agendadas,
            'importante' => $importante,
            'empresa_id' => $this->usuario->empresa_id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        if ($tarefa !== null) {
            DB::table('planejamento_diario_tarefas')->insert(['planejamento_id' => $id, 'tarefa' => $tarefa, 'status' => 'pendente']);
        }

        return $id;
    }

    private function criarUsuario(): User
    {
        $id = DB::table('users')->insertGetId([
            'nome' => 'Usuário Teste',
            'login' => 'usuario.'.Str::random(8),
            'password' => bcrypt('senha-padrao'),
            'tipo' => User::FUNCIONARIO,
            'ativo' => true,
            'temp' => false,
            'empresa_id' => 10,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::find($id);
    }

    private function criarTabelas(): void
    {
        foreach (['ata_reuniao_assuntos', 'ata_reuniao_participantes', 'ata_reuniao_tipos', 'ata_reuniao_acaos', 'ata_reuniaos',
            'planejamento_diario_tarefas', 'planejamento_diarios', 'users'] as $tabela) {
            Schema::dropIfExists($tabela);
        }

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('login')->nullable();
            $table->string('password')->nullable();
            $table->string('tipo');
            $table->boolean('ativo')->default(true);
            $table->boolean('temp')->default(false);
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('ata_reuniaos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('quem_cadastrou');
            $table->string('local');
            $table->dateTime('data_inicio');
            $table->dateTime('data_fim');
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->unsignedBigInteger('area_etiqueta_id')->nullable();
            $table->unsignedBigInteger('centro_custo_id')->nullable();
            $table->timestamps();
        });
        Schema::create('ata_reuniao_assuntos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ata_reuniao_id');
            $table->longText('assunto');
        });
        Schema::create('ata_reuniao_participantes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ata_reuniao_id');
            $table->string('nome')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('funcao');
        });
        Schema::create('ata_reuniao_tipos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ata_reuniao_id');
            $table->string('tipo');
            $table->longText('observacao')->nullable();
        });
        Schema::create('ata_reuniao_acaos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ata_reuniao_id');
            $table->string('responsavel');
            $table->string('email');
            $table->longText('acao');
            $table->date('prazo')->nullable();
            $table->boolean('continuo')->nullable();
            $table->string('observacao')->nullable();
            $table->string('status');
        });
        Schema::create('planejamento_diarios', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->date('data');
            $table->longText('tarefas_agendadas')->nullable();
            $table->longText('importante')->nullable();
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->timestamps();
        });
        Schema::create('planejamento_diario_tarefas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('planejamento_id');
            $table->string('tarefa', 255);
            $table->string('status', 15);
        });
    }
}
