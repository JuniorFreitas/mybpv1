<?php

namespace Tests\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * E2-05 — Tabelas do núcleo (usuários, empresas, currículos, feedbacks, admissões, permissões) com as
 * colunas REAIS do MySQL, para os testes em SQLite.
 *
 * ARQUIVO GERADO por scripts/testes/gerar-esquema-nucleo.php em 2026-11-21. Não edite à mão: rode o
 * script de novo quando uma migration mudar essas tabelas.
 */
trait EsquemaNucleo
{
    /** @var list<string> */
    protected static array $tabelasNucleo = ['users', 'clientes', 'cliente_configs', 'curriculos', 'vagas', 'vagas_abertas', 'feedback_curriculos', 'admissoes', 'papeis', 'habilidades', 'papeis_habilidades', 'activity_log'];

    protected function criarEsquemaNucleo(): void
    {
        foreach (array_reverse(self::$tabelasNucleo) as $tabela) {
            Schema::dropIfExists($tabela);
        }

        Schema::create('users', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->string('nome', 255);
            $t->string('logradouro', 255)->nullable();
            $t->string('complemento', 255)->nullable();
            $t->string('bairro', 255)->nullable();
            $t->string('municipio', 255)->nullable();
            $t->string('uf', 255)->nullable();
            $t->string('cep', 191)->nullable();
            $t->string('login', 191)->nullable();
            $t->string('password', 191)->nullable();
            $t->string('tipo', 191);
            $t->unsignedInteger('grupo_id')->nullable();
            $t->unsignedInteger('grupo_cloud_id')->nullable();
            $t->string('cadastrou', 191)->nullable();
            $t->boolean('ativo');
            $t->boolean('temp')->default(0);
            $t->dateTime('ultimo_acesso')->nullable();
            $t->timestamp('created_at')->nullable();
            $t->timestamp('updated_at')->nullable();
            $t->string('remember_token', 100)->nullable();
            $t->boolean('termos')->nullable()->default(0);
            $t->string('device_token', 191)->nullable();
            $t->char('api_token', 36)->nullable();
            $t->unsignedBigInteger('empresa_id')->nullable();
            $t->boolean('gestor')->nullable();
            $t->unsignedBigInteger('gestor_superior_id')->nullable();
            $t->timestamp('deleted_at')->nullable();
            $t->boolean('privilegio_gestor_area')->default(0);
            $t->boolean('privilegio_gestor_centro_custo')->default(0);
            $t->boolean('require_password_reset')->default(0);
            $t->integer('password_reset_days')->nullable();
            $t->timestamp('password_changed_at')->nullable();
        });

        Schema::create('clientes', function (Blueprint $t) {
            $t->unsignedBigInteger('id')->primary();
            $t->enum('tipo_cliente', ['Prospect', 'Cliente'])->default('Cliente');
            $t->string('cnpj', 191)->nullable();
            $t->string('cpf', 191)->nullable();
            $t->string('nome', 191)->nullable();
            $t->string('apelido', 191)->nullable();
            $t->string('tipo', 191);
            $t->string('razao_social', 191)->nullable();
            $t->string('nome_fantasia', 191)->nullable();
            $t->unsignedInteger('area_id');
            $t->string('ramo', 191)->nullable();
            $t->string('cep', 191)->nullable();
            $t->string('logradouro', 255)->nullable();
            $t->string('numero', 191)->nullable();
            $t->string('complemento', 255)->nullable();
            $t->string('bairro', 255)->nullable();
            $t->string('municipio', 255)->nullable();
            $t->string('uf', 255)->nullable();
            $t->string('contato', 191)->nullable();
            $t->string('email', 191)->nullable();
            $t->string('tel_principal', 191)->nullable();
            $t->date('aniversario')->nullable();
            $t->string('como_conheceu', 191)->nullable();
            $t->string('como_conheceu_outro', 191)->nullable();
            $t->text('politica_ehs')->nullable();
            $t->boolean('ativo');
            $t->timestamp('created_at')->nullable();
            $t->timestamp('updated_at')->nullable();
            $t->longText('missao')->nullable();
            $t->longText('visao')->nullable();
            $t->longText('valores')->nullable();
            $t->longText('politica_gq')->nullable();
        });

        Schema::create('cliente_configs', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->integer('verifica_mes_vencimento')->nullable();
            $t->unsignedBigInteger('cliente_id')->nullable();
            $t->boolean('envia_whatsapp')->nullable();
            $t->boolean('mfa_login_habilitado')->default(0);
            $t->boolean('mfa_login_email')->default(1);
            $t->boolean('mfa_login_whatsapp')->default(0);
            $t->unsignedInteger('mfa_login_periodo_dias')->default(30);
            $t->boolean('aniversario_whatsapp')->default(0);
            $t->integer('vencimento_aso')->nullable();
            $t->string('modelo_cih', 191)->default('area');
            $t->boolean('supervisor_etiqueta_bloqueio')->default(1);
            $t->boolean('assinatura_digital_habilitada')->default(0);
            $t->boolean('descricao_vaga_ia_habilitada')->default(0);
            $t->boolean('schedule_avaliacao_experiencia')->default(1);
            $t->boolean('schedule_treinamento_vencimento')->default(1);
            $t->boolean('treinamento_permitir_desmarcar_realizado')->default(0);
            $t->unsignedInteger('limite_assinaturas_mensal')->nullable();
            $t->json('assinatura_alerta_user_ids')->nullable();
            $t->json('assinatura_alerta_grupo_ids')->nullable();
            $t->boolean('assinatura_exibir_ip_completo')->nullable();
            $t->boolean('assinatura_exibir_cpf_completo')->nullable();
            $t->json('configuracoes')->nullable();
        });

        Schema::create('curriculos', function (Blueprint $t) {
            $t->unsignedBigInteger('id')->primary();
            $t->string('cpf', 191);
            $t->string('rg', 191)->nullable();
            $t->date('rg_data_emissao')->nullable();
            $t->string('naturalidade', 191)->nullable();
            $t->string('nacionalidade', 250)->nullable()->default('Brasileira');
            $t->string('orgao_expeditor', 191)->nullable();
            $t->string('carteira_trabalho', 191)->nullable();
            $t->string('nome', 191);
            $t->string('estado_civil', 191)->nullable();
            $t->string('cnh', 191)->nullable();
            $t->date('cnh_vencimento')->nullable();
            $t->date('nascimento');
            $t->string('logradouro', 255)->nullable();
            $t->string('end_numero', 191)->nullable();
            $t->string('complemento', 255)->nullable();
            $t->string('bairro', 255)->nullable();
            $t->string('municipio', 255)->nullable();
            $t->string('uf', 2)->nullable();
            $t->string('cep', 191)->nullable();
            $t->string('email', 191)->nullable();
            $t->unsignedInteger('formacao')->nullable();
            $t->string('formacao_instituicao', 191)->nullable();
            $t->string('formacao_curso', 191)->nullable();
            $t->string('formacao_status', 191)->nullable()->default('Concluido');
            $t->unsignedBigInteger('vaga_pretendida')->nullable();
            $t->string('uf_vaga', 191)->nullable()->default('MA');
            $t->unsignedInteger('municipio_id')->nullable();
            $t->boolean('pcd')->nullable();
            $t->string('cid', 191)->nullable();
            $t->boolean('viajar')->nullable();
            $t->boolean('lido')->nullable()->default(0);
            $t->unsignedBigInteger('usuario_lido')->nullable();
            $t->timestamp('created_at')->nullable();
            $t->timestamp('updated_at')->nullable();
            $t->dateTime('datalido')->nullable();
            $t->string('filiacao_pai', 191)->nullable();
            $t->string('filiacao_mae', 191)->nullable();
            $t->boolean('disponibilidade_sabado')->nullable()->default(0);
            $t->boolean('disponibilidade_domingo')->nullable()->default(0);
            $t->string('sexo', 191)->nullable();
            $t->timestamp('deleted_at')->nullable();
        });

        Schema::create('vagas', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('categoria_id')->nullable();
            $t->string('nome', 191);
            $t->boolean('ativo');
            $t->unsignedBigInteger('empresa_id')->nullable();
            $t->unsignedBigInteger('cbo_id')->nullable();
        });

        Schema::create('vagas_abertas', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->unsignedInteger('vaga_id');
            $t->string('titulo', 191)->nullable();
            $t->text('descricao')->nullable();
            $t->unsignedInteger('municipio_id')->nullable();
            $t->boolean('ativo');
            $t->boolean('ativo_sistema')->default(1);
            $t->timestamp('created_at')->nullable();
            $t->timestamp('updated_at')->nullable();
            $t->unsignedBigInteger('empresa_id')->nullable();
        });

        Schema::create('feedback_curriculos', function (Blueprint $t) {
            $t->unsignedBigInteger('curriculo_id');
            $t->bigIncrements('id');
            $t->enum('selecionado', ['sim', 'nao', 'standby'])->nullable();
            $t->unsignedInteger('vaga_id')->nullable();
            $t->unsignedBigInteger('usuario_entrevista_marcado')->nullable();
            $t->unsignedBigInteger('cliente_id')->nullable();
            $t->boolean('contato_realizado')->nullable();
            $t->boolean('interesse')->nullable();
            $t->dateTime('data_entrevista')->nullable();
            $t->string('local_entrevista', 255)->nullable();
            $t->unsignedInteger('telefone_id')->nullable();
            $t->text('obs')->nullable();
            $t->timestamp('created_at')->nullable();
            $t->timestamp('updated_at')->nullable();
            $t->string('status', 191)->nullable();
            $t->boolean('envia_mail_provas')->nullable();
            $t->dateTime('data_envia_mail_provas')->nullable();
            $t->unsignedBigInteger('user_envia_mail_provas')->nullable();
            $t->boolean('envia_mail_proxima_etapa')->nullable();
            $t->dateTime('data_envia_mail_proxima_etapa')->nullable();
            $t->unsignedBigInteger('user_envia_mail_proxima_etapa')->nullable();
            $t->boolean('envia_mail_desclassificacao')->nullable();
            $t->dateTime('data_envia_mail_desclassificacao')->nullable();
            $t->unsignedBigInteger('user_envia_mail_desclassificacao')->nullable();
            $t->boolean('envia_whatsapp')->nullable();
            $t->dateTime('data_envia_whatsapp')->nullable();
            $t->unsignedBigInteger('user_envia_whatsapp')->nullable();
            $t->unsignedBigInteger('empresa_id')->nullable();
            $t->unsignedBigInteger('vagas_abertas_id')->nullable();
            $t->unsignedBigInteger('vaga_projeto_id')->nullable();
            $t->timestamp('deleted_at')->nullable();
        });

        Schema::create('admissoes', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedBigInteger('centro_custo_id')->nullable();
            $t->string('matricula', 191)->nullable();
            $t->boolean('usa_lentes_corretivas')->default(0);
            $t->unsignedBigInteger('feedback_id')->nullable();
            $t->boolean('filial')->default(0);
            $t->unsignedBigInteger('centro_custo_filial_id')->nullable();
            $t->string('contrato', 191)->nullable();
            $t->string('funcao', 191)->nullable();
            $t->string('cargo', 191)->nullable();
            $t->decimal('salario', 11, 2)->nullable();
            $t->string('status', 191)->nullable();
            $t->string('documento', 200)->nullable();
            $t->string('documento_portaria', 200)->nullable();
            $t->string('tipo_admissao', 200)->nullable();
            $t->date('data_encerramento')->nullable();
            $t->string('prazo_experiencia', 191)->nullable();
            $t->string('tipo_treinamento', 200)->nullable();
            $t->string('treinamento', 200)->nullable();
            $t->date('data_treinamento')->nullable();
            $t->string('carteira_treinamento', 200)->nullable();
            $t->string('nr_trinta_tres', 200)->nullable();
            $t->date('data_nr_trinta_tres')->nullable();
            $t->string('nr_trinta_cinco', 200)->nullable();
            $t->date('data_nr_trinta_cinco')->nullable();
            $t->string('trinta_dois_sessenta', 200)->nullable();
            $t->date('data_trinta_dois_sessenta')->nullable();
            $t->string('numero_cracha', 191)->nullable();
            $t->date('data_aso')->nullable();
            $t->boolean('foto_escaneada')->nullable();
            $t->string('status_carteira_treinamento', 191)->nullable();
            $t->unsignedBigInteger('padrao_treinamento_id')->nullable();
            $t->unsignedBigInteger('usuario_id')->nullable();
            $t->unsignedBigInteger('editado_usuario_id')->nullable();
            $t->timestamp('created_at')->nullable();
            $t->timestamp('updated_at')->nullable();
            $t->date('data_admissao')->nullable();
            $t->date('data_adm_prevista')->nullable();
            $t->date('data_desmobilizacao')->nullable();
            $t->string('avaliacao', 191)->nullable();
            $t->text('obs_avaliacao')->nullable();
            $t->unsignedBigInteger('user_avaliacao')->nullable();
            $t->string('responsavel_feedback', 191)->nullable();
            $t->dateTime('data_avaliacao')->nullable();
            $t->unsignedInteger('area_etiqueta_id')->nullable();
            $t->boolean('deu_baixa_epi')->nullable();
            $t->boolean('cipa')->nullable();
            $t->longText('alternativas')->nullable();
            $t->dateTime('data_desmob')->nullable();
            $t->unsignedBigInteger('usuario_desmob')->nullable();
            $t->boolean('pendencia')->nullable();
            $t->text('pendencias_quais')->nullable();
            $t->text('outros')->nullable();
            $t->string('preenchido_por_rh', 191)->nullable();
            $t->string('preenchido_por_adm', 191)->nullable();
            $t->string('preenchido_por_ssma', 191)->nullable();
            $t->date('data_entrega_area')->nullable();
            $t->boolean('biometria')->nullable();
            $t->date('data_biometria')->nullable();
            $t->unsignedInteger('formulario_id')->nullable();
            $t->string('pis', 255)->nullable();
            $t->timestamp('deleted_at')->nullable();
            $t->string('acessar_area_porto', 250)->nullable();
            $t->string('avaliacao_psicologica', 250)->nullable();
        });

        Schema::create('papeis', function (Blueprint $t) {
            $t->increments('id');
            $t->string('nome', 150);
            $t->string('descricao', 150);
            $t->string('email', 150)->nullable();
            $t->unsignedBigInteger('empresa_id')->nullable();
            $t->string('ativo', 1)->default('s');
            $t->boolean('master')->nullable()->default(0);
        });

        Schema::create('habilidades', function (Blueprint $t) {
            $t->increments('id');
            $t->string('nome', 150);
            $t->string('descricao', 150);
        });

        Schema::create('papeis_habilidades', function (Blueprint $t) {
            $t->unsignedInteger('papel_id');
            $t->unsignedInteger('habilidade_id');
        });

        Schema::create('activity_log', function (Blueprint $t) {
            $t->increments('id');
            $t->string('log_name', 191)->nullable();
            $t->text('description');
            $t->text('descricao');
            $t->integer('subject_id')->nullable();
            $t->string('subject_type', 191)->nullable();
            $t->integer('causer_id')->nullable();
            $t->string('causer_type', 191)->nullable();
            $t->char('batch_uuid', 36)->nullable();
            $t->string('event', 250)->nullable();
            $t->text('properties')->nullable();
            $t->timestamp('created_at')->nullable();
            $t->timestamp('updated_at')->nullable();
        });
    }
}
