<?php

namespace Tests\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tabelas 'ferias', 'aprovacao_extra_configs', 'centro_custos', 'periodos_aquisitivos' com as colunas REAIS do MySQL, para os testes em SQLite.
 *
 * ARQUIVO GERADO por scripts/testes/gerar-esquema-nucleo.php em 2026-11-21. Não edite à mão: rode o
 * script de novo quando uma migration mudar essas tabelas.
 */
trait EsquemaFerias
{
    /** @var list<string> */
    protected static array $tabelasFerias = ['ferias', 'aprovacao_extra_configs', 'centro_custos', 'periodos_aquisitivos'];

    protected function criarEsquemaFerias(): void
    {
        $this->criarEsquemaNotificacaoGrupos();

        foreach (array_reverse(self::$tabelasFerias) as $tabela) {
            Schema::dropIfExists($tabela);
        }

        Schema::create('ferias', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->unsignedBigInteger('empresa_id');
            $t->unsignedInteger('admissao_id');
            $t->unsignedBigInteger('periodo_aquisitivo_id');
            $t->date('data_saida');
            $t->date('data_retorno');
            $t->date('ultima_data');
            $t->unsignedInteger('qnt_dias')->nullable();
            $t->unsignedInteger('dias_saldo')->nullable();
            $t->boolean('tem_faltas');
            $t->unsignedInteger('qnt_faltas')->nullable();
            $t->unsignedBigInteger('solicitante_id');
            $t->text('obs_solicitante')->nullable();
            $t->dateTime('data_solicitacao');
            $t->unsignedBigInteger('gestor_id')->nullable();
            $t->unsignedBigInteger('gestor_aprovacao_id')->nullable();
            $t->unsignedBigInteger('aprovacao_extra_id')->nullable();
            $t->string('status_aprovacao_extra', 250)->nullable();
            $t->text('obs_aprovacao_extra')->nullable();
            $t->dateTime('data_aprovacao_extra')->nullable();
            $t->text('obs_gestor')->nullable();
            $t->string('status_aprovacao_gestor', 250)->nullable();
            $t->dateTime('data_aprovacao_gestor')->nullable();
            $t->unsignedBigInteger('rh_aprovacao_id')->nullable();
            $t->text('obs_rh')->nullable();
            $t->string('status_aprovacao_rh', 250)->nullable();
            $t->dateTime('data_aprovacao_rh')->nullable();
            $t->string('status_ferias', 250)->nullable();
            $t->dateTime('data_status_ferias')->nullable();
            $t->unsignedBigInteger('ferias_prevista_id')->nullable();
            $t->boolean('aprovado_via_script')->default(0);
            $t->timestamp('created_at')->nullable();
            $t->timestamp('updated_at')->nullable();
            $t->unsignedBigInteger('quem_deletou_id')->nullable();
            $t->timestamp('deleted_at')->nullable();
            $t->boolean('abono_pecuniario')->default(0);
            $t->boolean('adiantamento_decimo_terceiro')->default(0);
        });

        Schema::create('aprovacao_extra_configs', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->unsignedBigInteger('empresa_id');
            $t->enum('tipo_processo', ['demissao', 'ferias', 'mudanca_cargo', 'transferencia', 'intermitente_fixo', 'valor_extra', 'requisicao_vaga', 'admissao']);
            $t->string('nome_aprovacao', 250);
            $t->json('usuarios_autorizados')->nullable();
            $t->boolean('ativo')->default(1);
            $t->timestamp('created_at')->nullable();
            $t->timestamp('updated_at')->nullable();
        });

        Schema::create('centro_custos', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->unsignedBigInteger('gestor_id')->nullable();
            $t->unsignedBigInteger('cliente_id')->nullable();
            $t->string('label', 191);
            $t->boolean('ativo');
            $t->timestamp('created_at')->nullable();
            $t->timestamp('updated_at')->nullable();
            $t->unsignedBigInteger('empresa_id')->nullable();
        });

        Schema::create('periodos_aquisitivos', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->string('label', 191);
            $t->string('ano_inicial', 191);
            $t->string('ano_final', 191);
        });
    }

    /** Grupos de destinatários (Configurações › Notificações): sem grupo, nenhum e-mail de RH. */
    protected function criarEsquemaNotificacaoGrupos(): void
    {
        Schema::create('notificacao_tipos', function (Blueprint $table) {
            $table->string('codigo', 64)->primary();
            $table->string('nome', 120);
            $table->string('canal', 32)->default('email');
            $table->string('regra_elegibilidade', 64)->nullable();
            $table->boolean('ativo')->default(true);
            $table->boolean('editavel')->default(false);
            $table->unsignedSmallInteger('ordem')->default(100);
        });
        DB::table('notificacao_tipos')->insert([
            'codigo' => 'aprovacao_rh', 'nome' => 'Aprovação RH', 'regra_elegibilidade' => 'privilegios_rh', 'editavel' => true,
        ]);
        Schema::create('notificacao_grupos', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('empresa_id');
            $table->string('tipo_codigo', 64);
            $table->string('nome', 160);
            $table->boolean('ativo')->default(true);
            $table->string('escopo_cc', 32)->default('todos');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('notificacao_grupo_destinatarios', function (Blueprint $table) {
            $table->unsignedInteger('grupo_id');
            $table->unsignedInteger('user_id');
        });
        Schema::create('notificacao_grupo_centros_custo', function (Blueprint $table) {
            $table->unsignedInteger('grupo_id');
            $table->unsignedInteger('centro_custo_id');
        });
    }
}
