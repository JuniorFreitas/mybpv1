-- Gerado por scripts/testes/gerar-esquema-completo.php. Não editar à mão.
-- ultima-migration: 2026_12_08_214600_create_avaliacoes_prorrogacoes_table
create table "acessos" (
  "id" integer primary key autoincrement,
  "user_id" integer not null,
  "ip" text not null,
  "created_at" text,
  "updated_at" text
);
create table "acessos_publicos_auditorias" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "contexto" text not null,
  "registro_id" integer,
  "curriculo_id" integer,
  "evento" text not null,
  "protocolo" text,
  "ip" text,
  "user_agent" text,
  "cpf_mascarado" text,
  "email_mascarado" text,
  "dados" text,
  "hash_anterior" text,
  "hash" text not null,
  "created_at" text default CURRENT_TIMESTAMP not null
);
create table "activity_log" (
  "id" integer primary key autoincrement,
  "log_name" text,
  "description" text not null,
  "descricao" text not null,
  "subject_id" integer,
  "subject_type" text,
  "causer_id" integer,
  "causer_type" text,
  "batch_uuid" text,
  "event" text,
  "properties" text,
  "created_at" text,
  "updated_at" text
);
create table "admissao_asos" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "admissao_id" integer,
  "user_alterou_id" integer,
  "data_aso" text not null,
  "data_vencimento" text not null,
  "ativo" integer not null,
  "created_at" text,
  "updated_at" text
);
create table "admissao_customs" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "admissao_id" integer not null,
  "customizacao" text,
  "created_at" text,
  "updated_at" text
);
create table "admissoes" (
  "id" integer primary key autoincrement,
  "centro_custo_id" integer,
  "matricula" text,
  "usa_lentes_corretivas" integer default 0 not null,
  "feedback_id" integer,
  "filial" integer default 0 not null,
  "centro_custo_filial_id" integer,
  "contrato" text,
  "funcao" text,
  "cargo" text,
  "salario" numeric,
  "status" text,
  "documento" text,
  "documento_portaria" text,
  "tipo_admissao" text,
  "data_encerramento" text,
  "prazo_experiencia" text,
  "tipo_treinamento" text,
  "treinamento" text,
  "data_treinamento" text,
  "carteira_treinamento" text,
  "nr_trinta_tres" text,
  "data_nr_trinta_tres" text,
  "nr_trinta_cinco" text,
  "data_nr_trinta_cinco" text,
  "trinta_dois_sessenta" text,
  "data_trinta_dois_sessenta" text,
  "numero_cracha" text,
  "data_aso" text,
  "foto_escaneada" integer,
  "status_carteira_treinamento" text,
  "padrao_treinamento_id" integer,
  "usuario_id" integer,
  "editado_usuario_id" integer,
  "created_at" text,
  "updated_at" text,
  "data_admissao" text,
  "data_adm_prevista" text,
  "data_desmobilizacao" text,
  "avaliacao" text,
  "obs_avaliacao" text,
  "user_avaliacao" integer,
  "responsavel_feedback" text,
  "data_avaliacao" text,
  "area_etiqueta_id" integer,
  "deu_baixa_epi" integer,
  "cipa" integer,
  "alternativas" text,
  "data_desmob" text,
  "usuario_desmob" integer,
  "pendencia" integer,
  "pendencias_quais" text,
  "outros" text,
  "preenchido_por_rh" text,
  "preenchido_por_adm" text,
  "preenchido_por_ssma" text,
  "data_entrega_area" text,
  "biometria" integer,
  "data_biometria" text,
  "formulario_id" integer,
  "pis" text,
  "deleted_at" text,
  "acessar_area_porto" text,
  "avaliacao_psicologica" text
);
create table "admissoes_previstas" (
  "id" integer primary key autoincrement,
  "cliente_id" integer,
  "colaborador_id" integer,
  "nome_pessoa" text,
  "centro_custo_id" integer not null,
  "tipo_contrato" text not null,
  "cargo_id" integer not null,
  "data_admissao" text not null,
  "salario" numeric not null,
  "user_id" integer,
  "solicitante" text,
  "obs" text,
  "created_at" text,
  "updated_at" text,
  "user_aprovacao_id" integer,
  "aprovacao_extra_id" integer,
  "status_aprovacao_extra" text,
  "obs_aprovacao_extra" text,
  "data_aprovacao_extra" text,
  "data_aprovacao" text,
  "obs_aprovacao" text,
  "status_aprovacao" text,
  "empresa_id" integer,
  "gestor_id" integer,
  "filial" integer default 0,
  "centro_custo_filial_id" integer,
  "rh_aprovacao_id" integer,
  "obs_rh" text,
  "status_aprovacao_rh" text,
  "data_aprovacao_rh" text,
  "aprovado_via_script" integer default 0 not null,
  "quem_deletou_id" integer,
  "deleted_at" text
);
create table "admissoes_previstas_anexos" (
  "admissoes_prevista_id" integer not null,
  "arquivo_id" integer not null
);
create table "afastamento_anexos" (
  "arquivo_id" integer not null,
  "afastamento_id" integer not null
);
create table "afastamento_feedbacks" (
  "id" integer primary key autoincrement,
  "feedback_id" integer not null,
  "quem_cadastrou" integer not null,
  "data_inicio" text,
  "data_fim" text,
  "created_at" text,
  "updated_at" text
);
create table "afastamentos" (
  "id" integer primary key autoincrement,
  "feedback_id" integer not null,
  "cadastrado_id" integer not null,
  "motivo" text not null,
  "data_inicio" text not null,
  "data_fim" text not null,
  "observacao" text,
  "created_at" text,
  "updated_at" text
);
create table "alternativa_formularios" (
  "id" integer primary key autoincrement,
  "empresa_id" integer,
  "nome" text not null,
  "tipo" text default 'checkbox' not null
);
create table "aniversariante_mensagem_templates" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "conteudo_html" text not null,
  "criado_por" integer,
  "atualizado_por" integer,
  "created_at" text,
  "updated_at" text
);
create table "aniversariante_whatsapp_mensagens" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "dia" integer not null,
  "corpo" text not null,
  "created_at" text,
  "updated_at" text
);
create table "aprovacao_extra_configs" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "tipo_processo" text not null,
  "nome_aprovacao" text not null,
  "usuarios_autorizados" text,
  "ativo" integer default 1 not null,
  "created_at" text,
  "updated_at" text
);
create table "area_etiquetas" (
  "id" integer primary key autoincrement,
  "label" text not null,
  "ativo" integer not null,
  "empresa_id" integer,
  "gestor_id" integer,
  "centro_custo_id" integer
);
create table "areas" (
  "id" integer primary key autoincrement,
  "label" text not null,
  "ativo" integer not null
);
create table "arquivos" (
  "id" integer primary key autoincrement,
  "quem_enviou" integer,
  "nome" text not null,
  "imagem" integer not null,
  "layout" text,
  "extensao" text not null,
  "file" text not null,
  "thumb" text,
  "bytes" integer not null,
  "temporario" integer not null,
  "chave" text,
  "disco" text,
  "created_at" text,
  "updated_at" text
);
create table "assinatura_cota_alerta_envios" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "competencia" text not null,
  "percentual" integer not null,
  "usadas" integer default 0 not null,
  "limite" integer default 0 not null,
  "created_at" text,
  "updated_at" text
);
create table "ata_reuniao_acaos" (
  "id" integer primary key autoincrement,
  "ata_reuniao_id" integer not null,
  "responsavel" text not null,
  "email" text not null,
  "acao" text not null,
  "prazo" text,
  "continuo" integer,
  "observacao" text,
  "status" text not null
);
create table "ata_reuniao_assuntos" (
  "id" integer primary key autoincrement,
  "ata_reuniao_id" integer not null,
  "assunto" text not null
);
create table "ata_reuniao_participantes" (
  "id" integer primary key autoincrement,
  "ata_reuniao_id" integer not null,
  "nome" text,
  "user_id" integer,
  "funcao" text not null
);
create table "ata_reuniao_tipos" (
  "id" integer primary key autoincrement,
  "ata_reuniao_id" integer not null,
  "tipo" text not null,
  "observacao" text
);
create table "ata_reuniaos" (
  "id" integer primary key autoincrement,
  "quem_cadastrou" integer not null,
  "local" text not null,
  "data_inicio" text not null,
  "data_fim" text not null,
  "created_at" text,
  "updated_at" text,
  "empresa_id" integer,
  "area_etiqueta_id" integer,
  "centro_custo_id" integer
);
create table "auditoria_internas" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "usuario_id" integer not null,
  "feedback_id" integer,
  "colaborador_id" integer not null,
  "tipo" text not null,
  "descricao" text not null,
  "dados" text not null,
  "created_at" text,
  "updated_at" text
);
create table "avaliacao_anual_feedback_quantidades" (
  "id" integer primary key autoincrement,
  "feedback_id" integer not null,
  "quantidade_avaliacao" integer not null,
  "gestor_id" integer not null,
  "gestor_imediato" text not null,
  "observacao" text,
  "created_at" text,
  "updated_at" text
);
create table "avaliacao_anual_feedbacks" (
  "id" integer primary key autoincrement,
  "feedback_id" integer not null,
  "pergunta_id" integer not null,
  "nota" integer not null,
  "quantidade_avaliacao" integer not null,
  "created_at" text,
  "updated_at" text
);
create table "avaliacao_avaliadores_tipos" (
  "id" integer primary key autoincrement,
  "tipo_pj" integer default 0 not null,
  "empresa_id" integer not null,
  "label" text not null,
  "descricao" text,
  "ativo" integer default 1 not null
);
create table "avaliacao_noventa_feedback_quantidades" (
  "id" integer primary key autoincrement,
  "feedback_id" integer not null,
  "quantidade_avaliacao" integer not null,
  "definicao_contrato" text,
  "created_at" text,
  "updated_at" text
);
create table "avaliacao_noventa_feedbacks" (
  "id" integer primary key autoincrement,
  "feedback_id" integer not null,
  "pergunta_id" integer not null,
  "gestor_id" integer not null,
  "nota" integer not null,
  "quantidade_avaliacao" integer not null,
  "gestor_imediato" text not null,
  "observacao" text,
  "created_at" text,
  "updated_at" text
);
create table "avaliacao_noventa_vencimentos" (
  "id" integer primary key autoincrement,
  "feedback_id" integer not null,
  "prazo_dez_inicial" text,
  "prazo_cinco_inicial" text,
  "prazo_dia_inicial" text,
  "prazo_dez_final" text,
  "prazo_cinco_final" text,
  "prazo_dia_final" text,
  "token_avaliacao" text,
  "token_expiracao" text,
  "avaliacao_realizada" integer default 0 not null
);
create table "avaliacoes" (
  "id" integer primary key autoincrement,
  "tipo_pj" integer default 0 not null,
  "avaliacao_tipo_id" integer not null,
  "empresa_id" integer not null,
  "titulo" text not null,
  "ano_avaliacao" integer default 2024 not null,
  "data_inicio_prazo" text,
  "data_fim_prazo" text,
  "status" text not null,
  "ativo" integer default 1 not null,
  "auto_avaliacao" integer default 1 not null,
  "fluxo" text,
  "mostrar_notas_avaliador_final" integer default 0 not null
);
create table "avaliacoes_feedbacks" (
  "id" integer primary key autoincrement,
  "tipo_pj" integer default 0 not null,
  "avaliacao_id" integer,
  "empresa_id" integer not null,
  "origem_feedback" text not null,
  "principal" integer default 0 not null,
  "avaliador_id" integer,
  "funcionario_id" integer,
  "nota_final_total" integer,
  "inicio_feedback" text,
  "fim_feedback" text,
  "comentario" text,
  "status" text not null,
  "estado_atual" text,
  "estado_desejado" text,
  "avaliacao_tipo_id" integer
);
create table "avaliacoes_notificacoes" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "avaliacao_id" integer not null,
  "avaliacao_feedback_id" integer not null,
  "funcionario_id" integer not null,
  "avaliador_id" integer not null,
  "usuario_solicitante_id" integer,
  "canal" text default 'email' not null,
  "modo_disparo" text not null,
  "tipo" text not null,
  "status" text default 'pendente' not null,
  "destinatario_nome" text not null,
  "destinatario_email" text,
  "destinatario_telefone" text,
  "assunto" text,
  "payload" text,
  "erro" text,
  "enviado_em" text,
  "created_at" text,
  "updated_at" text
);
create table "avaliacoes_prorrogacoes" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "avaliacao_id" integer not null,
  "user_id" integer not null,
  "status_anterior" text not null,
  "status_novo" text not null,
  "data_fim_prazo_anterior" text,
  "data_fim_prazo_nova" text not null,
  "motivo" text not null,
  "created_at" text,
  "updated_at" text
);
create table "avaliacoes_respostas" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "avaliacao_feedback_id" integer,
  "topico_id" integer,
  "nota" integer not null
);
create table "avaliacoes_resultados" (
  "id" integer primary key autoincrement,
  "tipo_pj" integer default 0 not null,
  "avaliacao_feedback_id" integer,
  "gestor_id" integer,
  "topico_id" integer,
  "plano_de_acao" text not null,
  "responsavel" text,
  "empresa_id" integer not null,
  "inicio" text,
  "termino" text,
  "status" text,
  "dados_extras" text
);
create table "avaliacoes_tipos" (
  "id" integer primary key autoincrement,
  "tipo_pj" integer default 0 not null,
  "nome" text not null,
  "descricao" text not null,
  "empresa_id" integer not null,
  "ativo" integer default 1 not null
);
create table "avaliacoes_topicos" (
  "id" integer primary key autoincrement,
  "tipo_pj" integer default 0 not null,
  "empresa_id" integer not null,
  "avaliacao_tipo_id" integer,
  "topico_pai_id" integer,
  "topico" text not null,
  "topico_explicacao" text,
  "ativo" integer default 1 not null
);
create table "beneficio_feedbacks" (
  "beneficio_id" integer not null,
  "feedback_id" integer not null,
  "created_at" text,
  "updated_at" text
);
create table "beneficios" (
  "id" integer primary key autoincrement,
  "nome" text not null,
  "tipobeneficio_id" integer not null,
  "cliente_id" integer,
  "valor" numeric not null,
  "aplicacao" text not null,
  "periodicidade" text not null,
  "valor_descontado" numeric not null,
  "opcao_desconto" text not null,
  "created_at" text,
  "updated_at" text,
  "empresa_id" integer
);
create table "carta_oferta_templates" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "titulo" text not null,
  "conteudo_html" text not null,
  "status" text default 'publicado' not null,
  "versao" integer default 1 not null,
  "criado_por" integer,
  "atualizado_por" integer,
  "created_at" text,
  "updated_at" text
);
create table "carteira_assinaturas" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "arquivo_id" integer,
  "nome" text not null,
  "tipo" text not null,
  "padrao_treinamento_id" integer,
  "ativo" integer not null,
  "created_at" text,
  "updated_at" text
);
create table "carteira_assinaturas_anexos" (
  "carteira_assinatura_id" integer not null,
  "arquivo_id" integer not null,
  "ordem" integer default 0 not null
);
create table "carteiras_treinamento" (
  "id" integer primary key autoincrement,
  "empresa_id" integer,
  "nome" text not null,
  "slug" text not null,
  "ativo" integer default 1 not null,
  "cabecalho_img" text,
  "verso_img" text,
  "identificador" text default 'chapa' not null,
  "blade" text,
  "created_at" text,
  "updated_at" text
);
create table "categoria_plano_contas" (
  "id" integer primary key autoincrement,
  "descricao" text not null,
  "ativo" integer not null,
  "empresa_id" integer not null
);
create table "categoria_vagas" (
  "id" integer primary key autoincrement,
  "titulo" text not null,
  "ativo" integer not null
);
create table "cbo_familias" (
  "id" integer primary key autoincrement,
  "codigo" text not null,
  "titulo" text,
  "descricao_sumaria" text,
  "fonte" text default 'Ministério do Trabalho e Emprego - CBO' not null,
  "ativo" integer default 1 not null,
  "data_importacao" text,
  "created_at" text,
  "updated_at" text
);
create table "cbos" (
  "id" integer primary key autoincrement,
  "codigo" text not null,
  "titulo" text not null,
  "codigo_familia" text,
  "fonte" text default 'Ministério do Trabalho e Emprego - CBO' not null,
  "ativo" integer default 1 not null,
  "data_importacao" text,
  "created_at" text,
  "updated_at" text
);
create table "centro_custo_filials" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "centro_custo_id" integer not null,
  "cliente_filial_id" integer not null,
  "ativo" integer default 1 not null,
  "deleted_at" text,
  "created_at" text,
  "updated_at" text
);
create table "centro_custo_gestores" (
  "id" integer primary key autoincrement,
  "centro_custo_id" integer not null,
  "usuario_id" integer not null,
  "tipo" text not null,
  "ativo" integer default 1 not null,
  "inicio_vigencia" text,
  "fim_vigencia" text,
  "empresa_id" integer,
  "created_at" text,
  "updated_at" text
);
create table "centro_custos" (
  "id" integer primary key autoincrement,
  "gestor_id" integer,
  "cliente_id" integer,
  "label" text not null,
  "ativo" integer not null,
  "created_at" text,
  "updated_at" text,
  "empresa_id" integer
);
create table "certificado_alumar" (
  "id" integer primary key autoincrement,
  "feedback_id" integer,
  "cliente_id" integer not null,
  "nacional" integer not null,
  "empresa_treinamento_trinta_tres_id" integer,
  "empresa_treinamento_trinta_cinco_id" integer,
  "instrutor_trinta_tres_id" integer,
  "instrutor_trinta_cinco_id" integer,
  "created_at" text,
  "updated_at" text
);
create table "certificado_nrs" (
  "id" integer primary key autoincrement,
  "feedback_id" integer,
  "nr_dez_instituicao" text,
  "nr_dez_emissao" text,
  "nr_dez_validade" text
);
create table "certificado_sgis" (
  "id" integer primary key autoincrement,
  "cliente_id" integer not null,
  "treinamento_evento_id" integer not null,
  "pessoa_evento_id" integer not null,
  "created_at" text,
  "updated_at" text
);
create table "checklists_tarefa_items" (
  "id" integer primary key autoincrement,
  "checklist_id" integer not null,
  "titulo" text not null,
  "concluido" integer default 0 not null,
  "ordem" integer not null,
  "datahora_entrega" text,
  "created_at" text,
  "updated_at" text
);
create table "checklists_tarefa_items_membros" (
  "checklists_tarefa_item_id" integer not null,
  "user_id" integer not null,
  primary key ("checklists_tarefa_item_id", "user_id")
);
create table "checklists_tarefas" (
  "id" integer primary key autoincrement,
  "tarefa_id" integer not null,
  "titulo" text not null,
  "ordem" integer not null,
  "datahora_entrega" text,
  "created_at" text,
  "updated_at" text
);
create table "cih_evidencia" (
  "cih_id" integer not null,
  "arquivo_id" integer not null
);
create table "cih_feedback" (
  "cih_id" integer not null,
  "feedback_id" integer not null
);
create table "cih_tags" (
  "id" integer primary key autoincrement,
  "empresa_id" integer,
  "label" text not null,
  "ativo" integer not null,
  "anexo_obrigatorio" integer default 0 not null,
  "created_at" text,
  "updated_at" text
);
create table "cihs" (
  "id" integer primary key autoincrement,
  "tag_id" integer,
  "gestor_id" integer,
  "outra_tag" text,
  "varios_colaboradores" integer default 0 not null,
  "colaboradores_avulso" text,
  "feedback_id" integer,
  "cliente_id" integer,
  "user_lancamento_id" integer not null,
  "area_id" integer,
  "outra_area" text,
  "obs_lancamento" text,
  "data_lancamento" text not null,
  "acao" text not null,
  "user_aprovacao_id" integer,
  "obs_aprovacao" text,
  "data_aprovacao" text,
  "status" text,
  "user_rh_id" integer,
  "resposta_rh" text,
  "obs_rh" text,
  "data_aprovacao_rh" text,
  "created_at" text,
  "updated_at" text,
  "empresa_id" integer,
  "centro_custo_id" integer,
  "centro_custo_outro" text,
  "deleted_at" text,
  "user_deletou_id" integer
);
create table "classificacao_rescisao" (
  "id" integer primary key autoincrement,
  "classe" text not null,
  "descricao" text not null,
  "periodo" text not null,
  "ativo" integer not null
);
create table "classificacao_rescisao_curriculo" (
  "classificacao_id" integer not null,
  "feedback_id" integer,
  "observacoes" text,
  "quem_classificou" text,
  "data_afastamento" text,
  "preenchido_por" text,
  "user_id" integer
);
create table "cliente_area_etiquetas" (
  "cliente_id" integer not null,
  "area_etiqueta_id" integer not null,
  "numero_supervisor" text
);
create table "cliente_cargo" (
  "cliente_id" integer not null,
  "cargo_id" integer not null
);
create table "cliente_configs" (
  "id" integer primary key autoincrement,
  "verifica_mes_vencimento" integer,
  "cliente_id" integer,
  "envia_whatsapp" integer,
  "mfa_login_habilitado" integer default 0 not null,
  "mfa_login_email" integer default 1 not null,
  "mfa_login_whatsapp" integer default 0 not null,
  "mfa_login_periodo_dias" integer default 30 not null,
  "aniversario_whatsapp" integer default 0 not null,
  "vencimento_aso" integer,
  "modelo_cih" text default 'area' not null,
  "supervisor_etiqueta_bloqueio" integer default 1 not null,
  "assinatura_digital_habilitada" integer default 0 not null,
  "descricao_vaga_ia_habilitada" integer default 0 not null,
  "schedule_avaliacao_experiencia" integer default 1 not null,
  "schedule_treinamento_vencimento" integer default 1 not null,
  "treinamento_permitir_desmarcar_realizado" integer default 0 not null,
  "limite_assinaturas_mensal" integer,
  "assinatura_alerta_user_ids" text,
  "assinatura_alerta_grupo_ids" text,
  "assinatura_exibir_ip_completo" integer,
  "assinatura_exibir_cpf_completo" integer,
  "configuracoes" text
);
create table "cliente_filials" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "dados" text not null,
  "ativo" integer default 1 not null,
  "created_at" text,
  "updated_at" text,
  "deleted_at" text
);
create table "cliente_funcionarios" (
  "cliente_id" integer not null,
  "funcionario_id" integer not null
);
create table "cliente_logo_foto" (
  "arquivo_id" integer not null,
  "cliente_id" integer not null,
  "ordem" integer not null
);
create table "cliente_logo_sites" (
  "id" integer primary key autoincrement,
  "nome" text default 'principal' not null,
  "created_at" text,
  "updated_at" text
);
create table "cliente_logotipo" (
  "cliente_id" integer not null,
  "arquivo_id" integer not null
);
create table "cliente_mascote" (
  "arquivo_id" integer not null,
  "cliente_id" integer not null
);
create table "cliente_servicos_imagens" (
  "servicos_cliente_id" integer not null,
  "arquivo_id" integer not null
);
create table "cliente_telefones" (
  "id" integer primary key autoincrement,
  "tipo" text not null,
  "pais" text default 55 not null,
  "numero" text not null,
  "ramal" text,
  "detalhe" text,
  "cliente_id" integer not null,
  "principal" integer not null
);
create table "clientes" (
  "id" integer not null,
  "tipo_cliente" text default 'Cliente' not null,
  "cnpj" text,
  "cpf" text,
  "nome" text,
  "apelido" text,
  "tipo" text not null,
  "razao_social" text,
  "nome_fantasia" text,
  "area_id" integer not null,
  "ramo" text,
  "cep" text,
  "logradouro" text,
  "numero" text,
  "complemento" text,
  "bairro" text,
  "municipio" text,
  "uf" text,
  "contato" text,
  "email" text,
  "tel_principal" text,
  "aniversario" text,
  "como_conheceu" text,
  "como_conheceu_outro" text,
  "politica_ehs" text,
  "ativo" integer not null,
  "created_at" text,
  "updated_at" text,
  "missao" text,
  "visao" text,
  "valores" text,
  "politica_gq" text
);
create table "clouds" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "nome" text not null,
  "slug" text default '' not null,
  "created_at" text,
  "updated_at" text,
  "ativo" integer not null
);
create table "controle_exame_sesmt_anexos" (
  "arquivo_id" integer not null,
  "examesesmt_id" integer not null
);
create table "curriculo_atualizacaos" (
  "curriculo_id" integer not null,
  "created_at" text,
  "updated_at" text
);
create table "curriculo_carta_oferta" (
  "id" integer primary key autoincrement,
  "token" text,
  "public_id" text,
  "acesso_codigo_hash" text,
  "acesso_codigo_expira_em" text,
  "acesso_codigo_usado_em" text,
  "empresa_id" integer,
  "user_id" integer,
  "curriculo_id" integer,
  "feedback_id" integer,
  "vagas_abertas_id" integer,
  "vaga_projeto_id" integer,
  "arquivo_id" integer,
  "proposta_arquivo_id" integer,
  "proposta_hash" text,
  "status" text default 'Pendente Anexo' not null,
  "local" text default 'MYBP' not null,
  "setor" text,
  "salario" text,
  "data_inicio" text,
  "logs" text,
  "created_at" text,
  "updated_at" text
);
create table "curriculo_carta_oferta_aceites" (
  "id" integer primary key autoincrement,
  "carta_oferta_id" integer not null,
  "empresa_id" integer not null,
  "curriculo_id" integer not null,
  "decisao" text not null,
  "motivo" text,
  "nome" text not null,
  "email" text,
  "cpf" text,
  "ip" text,
  "user_agent" text,
  "geolocalizacao" text,
  "consentimento" integer default 0 not null,
  "consentimento_texto" text,
  "data_decisao_utc" text not null,
  "proposta_arquivo_id" integer,
  "proposta_hash" text,
  "hash_evidencia" text not null,
  "codigo_verificacao" text not null,
  "comprovante_arquivo_id" integer,
  "created_at" text,
  "updated_at" text
);
create table "curriculo_experiencias" (
  "id" integer primary key autoincrement,
  "curriculo_id" integer not null,
  "empresa" text not null,
  "cargo" text not null,
  "principais_atv" text not null,
  "data_inicio" text,
  "data_fim" text,
  "referencia_nome" text,
  "referencia_telefone" text
);
create table "curriculo_qualificacoes" (
  "id" integer primary key autoincrement,
  "curriculo_id" integer not null,
  "nome" text not null,
  "instituicao" text not null,
  "mes_conclusao" text not null,
  "ano_conclusao" integer not null
);
create table "curriculo_telefone" (
  "id" integer primary key autoincrement,
  "tipo" text not null,
  "pais" text default 55 not null,
  "numero" text not null,
  "ramal" text,
  "detalhe" text,
  "curriculo_id" integer not null,
  "principal" integer not null
);
create table "curriculo_vaga_empresa" (
  "curriculo_id" integer,
  "empresa_id" integer,
  "vagas_abertas_id" integer
);
create table "curriculos" (
  "id" integer not null,
  "cpf" text not null,
  "rg" text,
  "rg_data_emissao" text,
  "naturalidade" text,
  "nacionalidade" text default 'Brasileira',
  "orgao_expeditor" text,
  "carteira_trabalho" text,
  "nome" text not null,
  "estado_civil" text,
  "cnh" text,
  "cnh_vencimento" text,
  "nascimento" text not null,
  "logradouro" text,
  "end_numero" text,
  "complemento" text,
  "bairro" text,
  "municipio" text,
  "uf" text,
  "cep" text,
  "email" text,
  "formacao" integer,
  "formacao_instituicao" text,
  "formacao_curso" text,
  "formacao_status" text default 'Concluido',
  "vaga_pretendida" integer,
  "uf_vaga" text default 'MA',
  "municipio_id" integer,
  "pcd" integer,
  "cid" text,
  "viajar" integer,
  "lido" integer default 0,
  "usuario_lido" integer,
  "created_at" text,
  "updated_at" text,
  "datalido" text,
  "filiacao_pai" text,
  "filiacao_mae" text,
  "disponibilidade_sabado" integer default 0,
  "disponibilidade_domingo" integer default 0,
  "sexo" text,
  "deleted_at" text
);
create table "curso_formacao_rh" (
  "id" integer primary key autoincrement,
  "feedback_id" integer,
  "curso" text not null,
  "instituicao" text not null,
  "emissao" text not null,
  "validade" text,
  "certificado" integer
);
create table "dados_admissaos" (
  "id" integer primary key autoincrement,
  "admissao_id" integer,
  "ctps_numero" text,
  "ctps_serie" text,
  "ctps_uf" text,
  "ctps_data_emissao" text,
  "titulo_eleitor_numero" text,
  "titulo_eleitor_sessao" text,
  "titulo_eleitor_zona" text,
  "cert_reservista_num" text,
  "cert_reservista_categoria" text
);
create table "demissao_previstas" (
  "id" integer primary key autoincrement,
  "cliente_id" integer,
  "colaborador_id" integer not null,
  "centro_custo_id" integer,
  "aviso" text,
  "data_demissao" text not null,
  "tipo_aviso" text,
  "valor" numeric not null,
  "user_id" integer,
  "solicitante" text,
  "status" text,
  "obs" text,
  "created_at" text,
  "updated_at" text,
  "user_aprovacao_id" integer,
  "data_aprovacao" text,
  "obs_aprovacao" text,
  "status_aprovacao" text,
  "empresa_id" integer,
  "gestor_id" integer,
  "filial" integer default 0,
  "centro_custo_filial_id" integer,
  "rh_aprovacao_id" integer,
  "obs_rh" text,
  "status_aprovacao_rh" text,
  "data_aprovacao_rh" text,
  "aprovacao_extra_id" integer,
  "status_aprovacao_extra" text,
  "obs_aprovacao_extra" text,
  "data_aprovacao_extra" text,
  "aprovado_via_script" integer default 0 not null,
  "quem_deletou_id" integer,
  "deleted_at" text
);
create table "demissao_previstas_anexos" (
  "demissao_prevista_id" integer not null,
  "arquivo_id" integer not null
);
create table "demissaos" (
  "id" integer primary key autoincrement,
  "feedback_id" integer not null,
  "cipa" integer not null,
  "data_desmobilizacao" text not null,
  "motivo_rescisao_id" integer not null,
  "outro_motivo" text,
  "tipo_aviso_id" integer not null,
  "solicitado_por" text not null,
  "comentario" text,
  "user_id" integer not null,
  "created_at" text,
  "updated_at" text
);
create table "departamentos" (
  "id" integer primary key autoincrement,
  "label" text not null,
  "cliente_id" integer,
  "ativo" integer not null,
  "created_at" text,
  "updated_at" text,
  "empresa_id" integer
);
create table "documento_assinatura_eventos" (
  "id" integer primary key autoincrement,
  "documento_para_assinatura_id" integer not null,
  "evento" text not null,
  "payload" text,
  "created_at" text,
  "updated_at" text
);
create table "documento_assinatura_signatarios" (
  "id" integer primary key autoincrement,
  "documento_para_assinatura_id" integer not null,
  "user_id" integer,
  "email" text not null,
  "nome" text not null,
  "cpf" text,
  "ordem" integer default 1 not null,
  "token" text not null,
  "status" text default 'pendente' not null,
  "ip" text,
  "user_agent" text,
  "data_assinatura_utc" text,
  "geolocalizacao" text,
  "hash_evidencia" text,
  "recusa_motivo" text,
  "consentimento_assinatura" integer default 0 not null,
  "consentimento_em" text,
  "created_at" text,
  "updated_at" text
);
create table "documento_contratos" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "dados_cadastrais" text not null,
  "ativo" integer default 1 not null,
  "created_at" text,
  "updated_at" text
);
create table "documento_empresas" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "contrato_id" integer,
  "tipo_empresa" integer default 1 not null,
  "documentos_empresa" text not null,
  "ativo" integer default 1 not null,
  "created_at" text,
  "updated_at" text
);
create table "documento_legais" (
  "id" integer primary key autoincrement,
  "dados_cadastrais" text not null,
  "created_at" text,
  "updated_at" text
);
create table "documento_legais_contratos_anexos" (
  "id" integer not null,
  "arquivo_id" integer not null
);
create table "documento_legais_empresas_anexos" (
  "id" integer not null,
  "arquivo_id" integer not null
);
create table "documento_legais_ssmas_anexos" (
  "id" integer not null,
  "arquivo_id" integer not null
);
create table "documento_legais_tipos" (
  "id" integer primary key autoincrement,
  "label" text not null,
  "ativo" integer default 1 not null
);
create table "documento_para_assinatura" (
  "id" integer primary key autoincrement,
  "token" text,
  "empresa_id" integer not null,
  "tipo_documento" text not null,
  "documentable_type" text not null,
  "documentable_id" integer not null,
  "arquivo_id" integer,
  "arquivo_assinado_id" integer,
  "hash_sha256" text,
  "status" text default 'rascunho' not null,
  "data_expiracao" text,
  "solicitante_id" integer,
  "ordem_assinatura" text default 'sequencial' not null,
  "consentimento_ultimo_em" text,
  "consentimento_ultimo_signatario_id" integer,
  "created_at" text,
  "updated_at" text
);
create table "documento_ssmas" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "contrato_id" integer,
  "tipo_ssma" integer default 1 not null,
  "documentos_ssma" text not null,
  "ativo" integer default 1 not null,
  "created_at" text,
  "updated_at" text
);
create table "documentos_curriculos" (
  "curriculo_id" integer not null,
  "arquivo_id" integer not null,
  "tipo" text default 'foto3x4' not null
);
create table "documentos_curriculos_adm_empresa" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "categoria_id" integer,
  "label" text not null,
  "metodo" text,
  "descricao" text,
  "tipo" text not null,
  "url_arquivo" text,
  "configuracoes" text,
  "ordem" integer default 0 not null,
  "ativo" integer default 1 not null
);
create table "documentos_curriculos_cat_adm_empresa" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "label" text not null,
  "ativo" integer default 1 not null
);
create table "documentos_legais_forma_contrato" (
  "id" integer primary key autoincrement,
  "titulo" text not null,
  "ativo" integer not null,
  "empresa_id" integer not null
);
create table "dossie" (
  "arquivo_id" integer not null,
  "curriculo_id" integer not null,
  "feedback_id" integer not null,
  "tipo" text not null,
  "label" text not null
);
create table "dossie_tipos" (
  "id" integer primary key autoincrement,
  "empresa_id" integer,
  "tipo" text not null,
  "chave" text not null,
  "label" text not null,
  "tipo_modelo" text,
  "tipo_documento" text,
  "tem_modelo" integer default 0 not null,
  "permite_assinatura" integer default 0 not null,
  "modelo_arquivo_id" integer,
  "ordem" integer default 0 not null,
  "ativo" integer default 1 not null,
  "created_at" text,
  "updated_at" text
);
create table "emails_pre_admissao" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "curriculo_id" integer not null,
  "quem_enviou_id" integer not null,
  "observacao" text,
  "email_atual" integer default 1 not null,
  "email_padrao" integer default 0 not null,
  "created_at" text,
  "updated_at" text
);
create table "empresa_api_credenciais" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "user_id" integer not null,
  "client_id" text not null,
  "client_secret_hash" text not null,
  "scopes" text not null,
  "ativo" integer default 1 not null,
  "last_used_at" text,
  "created_at" text,
  "updated_at" text,
  "deleted_at" text
);
create table "empresa_clientes" (
  "empresa_id" integer not null,
  "cliente_id" integer not null
);
create table "empresa_configuracoes" (
  "empresa_id" integer not null,
  "tipo_frequencia" text default 'hora_extra' not null,
  "tempo_limite_falta" integer default 60 not null,
  "tempo_limite_saida" integer default 60 not null,
  "dia_nova_frequencia" integer default 1 not null,
  "limite_tolerancia" integer default 15 not null
);
create table "empresa_dispositivos" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "descricao" text not null,
  "lat" numeric not null,
  "long" numeric not null,
  "distancia" integer,
  "PIN" integer not null,
  "created_at" text,
  "updated_at" text
);
create table "empresa_escalas" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "descricao" text not null,
  "inicio" text not null,
  "deleted_at" text,
  "user_deletou_id" integer
);
create table "empresa_exames" (
  "id" integer primary key autoincrement,
  "user_id" integer,
  "empresa_id" integer,
  "nome" text not null,
  "dados" text not null,
  "ativo" integer not null,
  "created_at" text,
  "updated_at" text
);
create table "empresa_fornecedores" (
  "empresa_id" integer not null,
  "fornecedor_id" integer not null
);
create table "empresa_funcionarios" (
  "empresa_id" integer not null,
  "funcionario_id" integer not null
);
create table "empresa_perimetros" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "descricao" text not null,
  "lat" numeric not null,
  "long" numeric not null,
  "perimetro" integer not null,
  "obrigatorio" integer not null,
  "created_at" text,
  "updated_at" text,
  "deleted_at" text,
  "user_deletou_id" integer
);
create table "empresa_temporarias" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "razao_social" text not null,
  "dados" text not null,
  "ativo" integer not null,
  "created_at" text,
  "updated_at" text
);
create table "empresa_treinamentos" (
  "id" integer primary key autoincrement,
  "nome" text not null,
  "endereco" text not null,
  "ativo" integer not null,
  "created_at" text,
  "updated_at" text,
  "empresa_id" integer
);
create table "empresa_whatsapp_configs" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "nome_exibicao" text,
  "telefone_contato" text,
  "endereco_completo" text,
  "texto_assinatura" text,
  "modulos_habilitados" text,
  "incluir_rodape_mybp" integer default 1 not null,
  "created_at" text,
  "updated_at" text
);
create table "empresa_whatsapp_templates" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "tipo_mensagem" text not null,
  "corpo" text not null,
  "ativo" integer default 1 not null,
  "created_at" text,
  "updated_at" text
);
create table "empresas_exame_tipos_periodicidades" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "exame_tipo_id" integer not null,
  "unidade" text not null,
  "valor" integer not null,
  "created_at" text,
  "updated_at" text
);
create table "empresas_exame_tipos_periodicidades_historicos" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "user_id" integer not null,
  "modo_aplicacao" text not null,
  "data_aplicacao" text,
  "job_despachado" integer default 0 not null,
  "alteracoes" text not null,
  "descricao" text not null,
  "created_at" text,
  "updated_at" text
);
create table "entrevista_desligamentos" (
  "id" integer primary key autoincrement,
  "feedback_id" integer,
  "superior_imediato" text,
  "motivo" text,
  "trabalharia_novamente" text,
  "contr_melhoria" text,
  "relacao_interpessoal" text,
  "recursos_fisicos" text,
  "valores_normas" text,
  "planejamento" text,
  "sob_superior_imediato" text,
  "direcao_empresa" text,
  "oportunidades" text,
  "salario_beneficio" text,
  "atividade" text,
  "comentarios" text,
  "parecer_entrevistador" text,
  "pode_voltar" integer not null,
  "porque_pode_voltar" text,
  "quem_entrevistou" text not null,
  "user_entrevista" integer not null,
  "data_entrevista" text,
  "preenchido_por" text,
  "created_at" text,
  "updated_at" text,
  "formulario_id" integer
);
create table "entrevista_rhs" (
  "id" integer primary key autoincrement,
  "feedback_id" integer,
  "parecer" text,
  "indicado_para" text,
  "nota" integer,
  "entrevistado_por" text,
  "user_id" integer,
  "comentario" text,
  "created_at" text,
  "updated_at" text
);
create table "escala_jornadas" (
  "id" integer primary key autoincrement,
  "escala_id" integer not null,
  "ocorrencia_id" integer not null,
  "tipo" text default 'dia_trabalhado' not null,
  "repetir" integer not null,
  "deleted_at" text,
  "user_deletou_id" integer
);
create table "escolaridades" (
  "id" integer primary key autoincrement,
  "tipo" text not null
);
create table "etapa_tipos" (
  "id" integer primary key autoincrement,
  "cliente_id" integer not null,
  "nome" text not null,
  "ativo" integer not null,
  "created_at" text,
  "updated_at" text
);
create table "etapas" (
  "id" integer primary key autoincrement,
  "feedback_id" integer,
  "user_id" integer not null,
  "vaga_id" integer not null,
  "etapa" text not null,
  "enviado_email" integer,
  "text_email" text,
  "observacao" text,
  "status" text not null,
  "preenchido_por" text,
  "created_at" text,
  "updated_at" text,
  "passo_id" integer
);
create table "etiquetas_bloqueio" (
  "id" integer primary key autoincrement,
  "empresa_id" integer,
  "nome" text not null,
  "slug" text not null,
  "ativo" integer default 1 not null,
  "ramal_emergencia" text,
  "bloqueio_texto_nao_use" text,
  "bloqueio_texto_demissao" text,
  "bloqueio_texto_cuidado" text,
  "bloqueio_texto_homens_trabalhando" text,
  "identificador" text default 'chapa' not null,
  "blade" text,
  "created_at" text,
  "updated_at" text
);
create table "exame_empresas" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "razao_social" text not null,
  "cnpj" text,
  "cep" text,
  "logradouro" text,
  "numero" text,
  "complemento" text,
  "bairro" text,
  "municipio" text,
  "uf" text,
  "telefone" text,
  "email" text,
  "ativo" integer not null,
  "created_at" text,
  "updated_at" text
);
create table "exame_funcionarios" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "formulario_id" integer not null,
  "feedback_id" integer not null,
  "respostas" text not null,
  "empresa_exame_id" integer not null,
  "user_encaminhou_id" integer not null,
  "token" text not null,
  "created_at" text,
  "updated_at" text,
  "pcmso" integer,
  "pcmso_id" integer,
  "exame_tipo_id" integer,
  "encaminhamento_data" text
);
create table "exame_risco_tipos" (
  "id" integer primary key autoincrement,
  "label" text not null,
  "ativo" integer not null,
  "created_at" text,
  "updated_at" text
);
create table "exame_riscos" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "risco_tipo" integer,
  "label" text not null,
  "ativo" integer not null,
  "created_at" text,
  "updated_at" text
);
create table "exame_tipos" (
  "id" integer primary key autoincrement,
  "label" text not null,
  "ativo" integer not null,
  "created_at" text,
  "updated_at" text
);
create table "exame_treinamentos" (
  "id" integer primary key autoincrement,
  "feedback_id" integer not null,
  "exame_realizado" integer not null,
  "data_realizado" text,
  "tipo_exame" text,
  "trabalho_altura" integer,
  "espaco_confinado" integer,
  "user_id" integer not null,
  "created_at" text,
  "updated_at" text
);
create table "exames" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "exame_tipo_id" integer,
  "label" text not null,
  "ativo" integer not null,
  "created_at" text,
  "updated_at" text
);
create table "examesesmts" (
  "id" integer primary key autoincrement,
  "feedback_id" integer,
  "exame_funcionario_id" integer not null,
  "empresa_id" integer not null,
  "exame_realizado" integer not null,
  "resultado" text,
  "data_realizacao" text,
  "data_vencimento" text,
  "vencido" integer not null,
  "atual" integer default 0 not null,
  "user_id" integer not null,
  "created_at" text,
  "updated_at" text
);
create table "exportacaos" (
  "id" integer primary key autoincrement,
  "user_id" integer not null,
  "arquivo" text not null,
  "local" text not null,
  "removido" integer default 0 not null,
  "created_at" text,
  "updated_at" text
);
create table "failed_jobs" (
  "id" integer primary key autoincrement,
  "uuid" text not null,
  "connection" text not null,
  "queue" text not null,
  "payload" text not null,
  "exception" text not null,
  "failed_at" text default CURRENT_TIMESTAMP not null
);
create table "feedback_curriculos" (
  "curriculo_id" integer not null,
  "id" integer primary key autoincrement,
  "selecionado" text,
  "vaga_id" integer,
  "usuario_entrevista_marcado" integer,
  "cliente_id" integer,
  "contato_realizado" integer,
  "interesse" integer,
  "data_entrevista" text,
  "local_entrevista" text,
  "telefone_id" integer,
  "obs" text,
  "created_at" text,
  "updated_at" text,
  "status" text,
  "envia_mail_provas" integer,
  "data_envia_mail_provas" text,
  "user_envia_mail_provas" integer,
  "envia_mail_proxima_etapa" integer,
  "data_envia_mail_proxima_etapa" text,
  "user_envia_mail_proxima_etapa" integer,
  "envia_mail_desclassificacao" integer,
  "data_envia_mail_desclassificacao" text,
  "user_envia_mail_desclassificacao" integer,
  "envia_whatsapp" integer,
  "data_envia_whatsapp" text,
  "user_envia_whatsapp" integer,
  "empresa_id" integer,
  "vagas_abertas_id" integer,
  "vaga_projeto_id" integer,
  "deleted_at" text
);
create table "feedback_historicos" (
  "id" integer primary key autoincrement,
  "feedback_id" integer not null,
  "situacao" text not null,
  "descricao" text not null,
  "compromisso" text not null,
  "data" text not null,
  "user_id" integer not null,
  "created_at" text,
  "updated_at" text
);
create table "feedback_preadmissao" (
  "id" integer primary key autoincrement,
  "feedback_id" integer not null,
  "user_finalizou_id" integer not null,
  "created_at" text,
  "updated_at" text
);
create table "feriados" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "descricao" text not null,
  "data" text not null,
  "ativo" integer not null
);
create table "ferias" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "admissao_id" integer not null,
  "periodo_aquisitivo_id" integer not null,
  "data_saida" text not null,
  "data_retorno" text not null,
  "ultima_data" text not null,
  "qnt_dias" integer,
  "dias_saldo" integer,
  "tem_faltas" integer not null,
  "qnt_faltas" integer,
  "solicitante_id" integer not null,
  "obs_solicitante" text,
  "data_solicitacao" text not null,
  "gestor_id" integer,
  "gestor_aprovacao_id" integer,
  "aprovacao_extra_id" integer,
  "status_aprovacao_extra" text,
  "obs_aprovacao_extra" text,
  "data_aprovacao_extra" text,
  "obs_gestor" text,
  "status_aprovacao_gestor" text,
  "data_aprovacao_gestor" text,
  "rh_aprovacao_id" integer,
  "obs_rh" text,
  "status_aprovacao_rh" text,
  "data_aprovacao_rh" text,
  "status_ferias" text,
  "data_status_ferias" text,
  "ferias_prevista_id" integer,
  "aprovado_via_script" integer default 0 not null,
  "created_at" text,
  "updated_at" text,
  "quem_deletou_id" integer,
  "deleted_at" text,
  "abono_pecuniario" integer default 0 not null,
  "adiantamento_decimo_terceiro" integer default 0 not null
);
create table "ferias_adquiridas" (
  "id" integer primary key autoincrement,
  "admissao_id" integer not null,
  "periodo_gozado" text not null,
  "qnt_dias" integer not null,
  "data_saida" text not null,
  "data_retorno" text not null,
  "proximo_periodo" text not null,
  "data_limite" text not null,
  "user_cadastrou_id" integer not null,
  "user_alterou_id" integer,
  "created_at" text,
  "updated_at" text,
  "status" text,
  "ferias_prevista_id" integer
);
create table "ferias_calculo_avos" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "admissao_id" integer not null,
  "periodo_aquisitivo_id" integer not null,
  "total_avos" numeric default 0.00 not null,
  "historico" text,
  "atualizado_via_script" integer default 0 not null,
  "ultima_atualizacao" text not null
);
create table "ferias_feedbacks" (
  "id" integer primary key autoincrement,
  "feedback_id" integer not null,
  "quem_cadastrou" integer not null,
  "ano" integer not null,
  "comprada" integer,
  "dias_comprados" integer,
  "data_inicio" text,
  "data_fim" text,
  "valor" numeric not null,
  "created_at" text,
  "updated_at" text
);
create table "ferias_prevista_dados" (
  "id" integer primary key autoincrement,
  "ferias_prevista_id" integer not null,
  "centro_custo_id" integer,
  "solicitante_id" integer,
  "data_saida" text,
  "qnt_dias" integer,
  "data_retorno" text,
  "dias_saldo" integer,
  "status" text,
  "obs" text,
  "periodo_aquisitivo_id" integer,
  "ultima_data" text,
  "created_at" text,
  "updated_at" text,
  "user_aprovacao_id" integer,
  "data_aprovacao" text,
  "obs_aprovacao" text,
  "status_aprovacao" text,
  "tem_faltas" integer not null,
  "qnt_faltas" integer,
  "user_rh_id" integer,
  "resposta_rh" text,
  "obs_rh" text,
  "data_aprovacao_rh" text,
  "gestor_id" integer
);
create table "ferias_prevista_movs" (
  "id" integer primary key autoincrement,
  "colaborador_id" integer not null,
  "dias_saldo" integer not null,
  "empresa_id" integer,
  "ultimo_periodo_aquisitivo_id" integer,
  "ultima_data" text,
  "created_at" text,
  "updated_at" text
);
create table "ferias_previstas" (
  "id" integer primary key autoincrement,
  "cliente_id" integer,
  "colaborador_id" integer not null,
  "centro_custo_id" integer not null,
  "data_saida" text not null,
  "qnt_dias" integer not null,
  "data_retorno" text not null,
  "dias_saldo" integer not null,
  "user_id" integer,
  "solicitante" text,
  "status" text,
  "obs" text,
  "created_at" text,
  "updated_at" text,
  "user_aprovacao_id" integer,
  "data_aprovacao" text,
  "obs_aprovacao" text,
  "status_aprovacao" text,
  "tem_faltas" integer not null,
  "qnt_faltas" integer,
  "user_rh_id" integer,
  "resposta_rh" text,
  "obs_rh" text,
  "data_aprovacao_rh" text,
  "aprovacao_extra_id" integer,
  "status_aprovacao_extra" text,
  "obs_aprovacao_extra" text,
  "data_aprovacao_extra" text,
  "empresa_id" integer,
  "gestor_id" integer,
  "periodo_aquisitivo" text,
  "ultima_data" text,
  "mes" text,
  "periodo_aquisitivo_id" integer
);
create table "ferias_previstas_anexos" (
  "ferias_prevista_id" integer not null,
  "arquivo_id" integer not null
);
create table "formas_pagamento" (
  "id" integer primary key autoincrement,
  "descricao" text not null,
  "ativo" integer default 1 not null,
  "created_at" text,
  "updated_at" text,
  "empresa_id" integer not null
);
create table "formulario_avaliacao_anuals" (
  "id" integer primary key autoincrement,
  "pergunta" text not null,
  "topicos_id" integer not null
);
create table "formulario_avaliacao_noventa" (
  "id" integer primary key autoincrement,
  "pergunta" text not null,
  "created_at" text,
  "updated_at" text
);
create table "formulario_respostas" (
  "id" integer primary key autoincrement,
  "formulario_id" integer not null,
  "user_id" integer not null,
  "respostas" text not null,
  "created_at" text,
  "updated_at" text
);
create table "formulario_setores" (
  "formulario_id" integer not null,
  "setores_id" integer not null,
  "ordem" integer not null
);
create table "formularios" (
  "id" integer primary key autoincrement,
  "empresa_id" integer,
  "titulo" text not null,
  "descricao" text
);
create table "fornecedor_anexos" (
  "fornecedor_id" integer not null,
  "arquivo_id" integer not null
);
create table "fornecedor_servico" (
  "id" integer primary key autoincrement,
  "fornecedor_id" integer not null,
  "tipo_servico_fornecedor_id" integer,
  "vencimento" text,
  "data_inicio" text,
  "data_encerramento" text,
  "escopo" text,
  "valor" text,
  "tipo_faturamento" text,
  "status" text,
  "feedback" text,
  "ativo" integer not null
);
create table "fornecedor_servico_anexos" (
  "fornecedor_servico_id" integer not null,
  "arquivo_id" integer not null
);
create table "fornecedores" (
  "id" integer not null,
  "empresa_id" integer,
  "tipo" text not null,
  "cnpj" text,
  "cpf" text,
  "nome" text,
  "tipo_pessoa" text not null,
  "razao_social" text,
  "nome_fantasia" text,
  "cep" text,
  "logradouro" text,
  "numero" text,
  "complemento" text,
  "bairro" text,
  "municipio" text,
  "uf" text,
  "contato" text,
  "email" text,
  "aniversario" text,
  "ativo" integer not null,
  "created_at" text,
  "updated_at" text
);
create table "foto_galerias" (
  "arquivo_id" integer not null,
  "galeria_id" integer not null,
  "ordem" integer not null
);
create table "funcionario_escalas" (
  "funcionario_id" integer not null,
  "escala_id" integer not null
);
create table "funcionario_perimetros" (
  "funcionario_id" integer not null,
  "perimetro_id" integer not null
);
create table "galerias" (
  "id" integer primary key autoincrement,
  "titulo" text not null,
  "descricao" text,
  "ordem" integer,
  "ativo" integer not null,
  "created_at" text,
  "updated_at" text
);
create table "gestor_aprovacao_configs" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "tipo_processo" text not null,
  "gestor_aprovacao_id" integer not null,
  "ativo" integer default 1 not null,
  "created_at" text,
  "updated_at" text
);
create table "gestor_rhs" (
  "id" integer primary key autoincrement,
  "feedback_id" integer,
  "parecer" text,
  "indicado_para" text,
  "nota" integer,
  "entrevistado_por" text,
  "user_id" integer,
  "comentario" text,
  "created_at" text,
  "updated_at" text,
  "formulario_id" integer
);
create table "grupo_chat_usuarios" (
  "grupo_id" integer not null,
  "user_id" integer not null,
  "admin" integer default 0 not null
);
create table "grupo_clouds" (
  "id" integer primary key autoincrement,
  "nome" text not null,
  "descricao" text not null,
  "ativo" integer not null,
  "empresa_id" integer
);
create table "grupo_habilidade_cloud" (
  "grupo_cloud_id" integer not null,
  "habilidade_cloud_id" integer not null
);
create table "grupos_chat" (
  "id" integer primary key autoincrement,
  "nome" text not null,
  "empresa_id" integer not null,
  "criou_id" integer not null,
  "created_at" text,
  "updated_at" text
);
create table "habilidade_clouds" (
  "id" integer primary key autoincrement,
  "nome" text not null
);
create table "habilidades" (
  "id" integer primary key autoincrement,
  "nome" text not null,
  "descricao" text not null
);
create table "horario_acesso" (
  "id" integer primary key autoincrement,
  "abertura" text not null,
  "fechamento" text not null,
  "ativo" integer default 1 not null
);
create table "importacao_treinamentos" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "user_id" integer,
  "uuid" text not null,
  "status" text default 'processando' not null,
  "total" integer default 0 not null,
  "sucesso" integer default 0 not null,
  "erros" integer default 0 not null,
  "arquivo_sucesso" text,
  "arquivo_erro" text,
  "mensagem_erro" text,
  "created_at" text,
  "updated_at" text
);
create table "individual_rhs" (
  "id" integer primary key autoincrement,
  "feedback_id" integer,
  "parecer" text,
  "nota" integer,
  "entrevistado_por" text,
  "user_id" integer,
  "comentario" text,
  "created_at" text,
  "updated_at" text,
  "avaliacao_psicologica" text,
  "formulario_id" integer
);
create table "instrutor_anexos" (
  "instrutor_id" integer not null,
  "arquivo_id" integer not null
);
create table "instrutor_treinamento_evento" (
  "instrutor_id" integer not null,
  "treinamento_evento_id" integer not null
);
create table "instrutores" (
  "id" integer primary key autoincrement,
  "nome" text not null,
  "arquivo_id" integer,
  "assinatura" text,
  "cargo" text,
  "registro" text,
  "ativo" integer not null,
  "created_at" text,
  "updated_at" text,
  "empresa_id" integer
);
create table "integration_connections" (
  "id" integer primary key autoincrement,
  "tenant_id" integer not null,
  "provider_id" integer not null,
  "enabled" integer default 0 not null,
  "credential_ref" text,
  "credential_version" integer default 0 not null,
  "config_version" integer default 1 not null,
  "status" text default 'not_configured' not null,
  "settings" text,
  "last_test_at" text,
  "last_test_status" text,
  "last_test_error" text,
  "last_success_at" text,
  "scheduling_suspended_until" text,
  "created_at" text,
  "updated_at" text
);
create table "integration_executions" (
  "id" text not null,
  "tenant_id" integer not null,
  "connection_id" integer not null,
  "provider_code" text not null,
  "operation" text not null,
  "trigger" text not null,
  "status" text default 'pending' not null,
  "config_version" integer default 1 not null,
  "idempotency_key" text not null,
  "attempt" integer default 0 not null,
  "max_attempts" integer default 5 not null,
  "correlation_id" text not null,
  "fencing_token" text,
  "lease_until" text,
  "started_at" text,
  "finished_at" text,
  "items_received" integer default 0 not null,
  "items_created" integer default 0 not null,
  "items_updated" integer default 0 not null,
  "items_failed" integer default 0 not null,
  "error_code" text,
  "error_category" text,
  "error_message" text,
  "retry_eligible" integer default 0 not null,
  "retry_after_at" text,
  "metadata" text,
  "created_at" text,
  "updated_at" text
);
create table "integration_features" (
  "id" integer primary key autoincrement,
  "tenant_id" integer not null,
  "connection_id" integer not null,
  "operation" text not null,
  "enabled" integer default 0 not null,
  "direction" text default 'pull' not null,
  "interval_minutes" integer default 30 not null,
  "next_run_at" text,
  "last_run_at" text,
  "created_at" text,
  "updated_at" text
);
create table "integration_import_items" (
  "id" integer primary key autoincrement,
  "tenant_id" integer not null,
  "connection_id" integer not null,
  "execution_id" text not null,
  "batch_id" text not null,
  "resource_type" text not null,
  "external_id" text not null,
  "source_origin" text not null,
  "display_name" text,
  "document_masked" text,
  "normalized_payload" text not null,
  "mapping_status" text default 'pending_review' not null,
  "internal_id" integer,
  "expires_at" text not null,
  "created_at" text,
  "updated_at" text
);
create table "integration_mappings" (
  "id" integer primary key autoincrement,
  "tenant_id" integer not null,
  "connection_id" integer not null,
  "resource_type" text not null,
  "external_id" text not null,
  "internal_id" integer,
  "status" text default 'pending_review' not null,
  "external_hash" text,
  "resolved_by" integer,
  "resolved_at" text,
  "notes" text,
  "created_at" text,
  "updated_at" text
);
create table "integration_outbox" (
  "id" integer primary key autoincrement,
  "tenant_id" integer not null,
  "execution_id" text not null,
  "payload" text not null,
  "status" text default 'pending' not null,
  "attempts" integer default 0 not null,
  "available_at" text not null,
  "published_at" text,
  "last_error" text,
  "created_at" text,
  "updated_at" text
);
create table "integration_providers" (
  "id" integer primary key autoincrement,
  "code" text not null,
  "name" text not null,
  "description" text,
  "enabled" integer default 1 not null,
  "homologation_status" text default 'pending_discovery' not null,
  "allowed_hosts" text,
  "capabilities" text not null,
  "created_at" text,
  "updated_at" text
);
create table "integration_sync_states" (
  "id" integer primary key autoincrement,
  "tenant_id" integer not null,
  "connection_id" integer not null,
  "operation" text not null,
  "cursor" text,
  "last_success_at" text,
  "last_execution_id" text,
  "created_at" text,
  "updated_at" text
);
create table "intermitente_evidencias" (
  "intermitente_id" integer not null,
  "arquivo_id" integer not null
);
create table "intermitente_fixo_previstas" (
  "id" integer primary key autoincrement,
  "cliente_id" integer,
  "colaborador_id" integer not null,
  "centro_custo_id" integer not null,
  "cargo_anterior_id" integer,
  "salario_anterior" numeric,
  "novo_cargo_id" integer,
  "novo_salario" numeric,
  "user_id" integer,
  "data_modificacao" text,
  "autorizado_por" text,
  "motivos" text,
  "created_at" text,
  "updated_at" text,
  "user_aprovacao_id" integer,
  "aprovacao_extra_id" integer,
  "status_aprovacao_extra" text,
  "obs_aprovacao_extra" text,
  "data_aprovacao_extra" text,
  "data_aprovacao" text,
  "obs_aprovacao" text,
  "status_aprovacao" text,
  "empresa_id" integer,
  "gestor_id" integer,
  "filial" integer,
  "centro_custo_filial_id" integer,
  "anterior_vaga_aberta_id" integer,
  "nova_vaga_aberta_id" integer,
  "area_etiqueta_id" integer,
  "rh_aprovacao_id" integer,
  "obs_rh" text,
  "status_aprovacao_rh" text,
  "data_aprovacao_rh" text,
  "aprovado_via_script" integer default 0 not null,
  "quem_deletou_id" integer,
  "deleted_at" text
);
create table "intermitente_fixo_previstas_anexos" (
  "intermitente_fixo_prevista_id" integer not null,
  "arquivo_id" integer not null
);
create table "intermitente_prorrogacaos" (
  "id" integer primary key autoincrement,
  "intermitente_id" integer not null,
  "data_inicio" text not null,
  "data_fim" text not null,
  "solicitante" text not null,
  "created_at" text,
  "updated_at" text
);
create table "intermitente_tipos" (
  "id" integer primary key autoincrement,
  "label" text not null,
  "ativo" integer not null,
  "created_at" text,
  "updated_at" text,
  "empresa_id" integer
);
create table "intermitentes" (
  "id" integer primary key autoincrement,
  "feedback_id" integer not null,
  "cliente_id" integer,
  "user_lancamento_id" integer not null,
  "area_id" integer,
  "tipo_id" integer,
  "obs_lancamento" text,
  "data_lancamento" text not null,
  "encerramento_previsto" text not null,
  "acao" text,
  "user_aprovacao_id" integer,
  "obs_aprovacao" text,
  "data_aprovacao" text,
  "status" text,
  "devolve_epi" integer,
  "devolve_cracha" integer,
  "created_at" text,
  "updated_at" text,
  "empresa_id" integer not null,
  "hash_colaborador" text not null,
  "resposta_colaborador" text,
  "data_resposta_colaborador" text,
  "centro_custo_id" integer,
  "prazo_resposta" integer,
  "prazo_resposta_expiracao" text
);
create table "itens_cloud" (
  "id" integer primary key autoincrement,
  "cloud_id" integer not null,
  "arquivo_id" integer,
  "label" text not null,
  "tipo" text not null,
  "pertence" integer,
  "quem_criou" integer not null,
  "aprovado" integer default 0 not null,
  "quem_aprovou" integer,
  "data_aprovacao" text,
  "revisado" integer default 0 not null,
  "quem_revisou" integer,
  "data_revisao" text,
  "quem_editou" integer,
  "quem_excluiu" integer,
  "created_at" text,
  "updated_at" text,
  "deleted_at" text,
  "movido" integer default 0 not null,
  "quem_moveu" integer,
  "data_movido" text,
  "pertence_anterior" integer
);
create table "jobs" (
  "id" integer primary key autoincrement,
  "queue" text not null,
  "payload" text not null,
  "attempts" integer not null,
  "reserved_at" integer,
  "available_at" integer not null,
  "created_at" integer not null
);
create table "lancamento_formas" (
  "id" integer primary key autoincrement,
  "lancamento_id" integer not null,
  "forma_pagamento_id" integer not null,
  "valor" numeric not null,
  "observacoes" text
);
create table "lancamentos" (
  "id" integer primary key autoincrement,
  "quem_cadastrou" integer not null,
  "quem_alterou" integer,
  "plano_id" integer not null,
  "descricao" text,
  "valor" numeric not null,
  "saldo" numeric not null,
  "operacao" text not null,
  "data_hora" text not null,
  "data_pendente" text,
  "data_hora_concluido" text,
  "concluido" integer default 1 not null,
  "created_at" text,
  "updated_at" text,
  "empresa_id" integer not null
);
create table "lista_tarefas" (
  "id" integer primary key autoincrement,
  "quadro_id" integer not null,
  "user_id" integer not null,
  "titulo" text not null,
  "ordem" integer not null,
  "created_at" text,
  "updated_at" text
);
create table "log_historico" (
  "id" integer primary key autoincrement,
  "feedback_id" integer not null,
  "empresa_id" integer not null,
  "acao" text not null,
  "user_id" integer not null,
  "data" text not null
);
create table "log_tarefas" (
  "id" integer primary key autoincrement,
  "tarefa_id" integer not null,
  "lista_anterior" integer not null,
  "lista_atual" integer not null,
  "created_at" text,
  "updated_at" text
);
create table "log_weekly" (
  "id" integer primary key autoincrement,
  "quadro_id" integer not null,
  "tarefa_id" integer,
  "user_id" integer not null,
  "descricao" text not null,
  "created_at" text,
  "updated_at" text
);
create table "manutencao_programada" (
  "id" integer primary key autoincrement,
  "datahora" text not null,
  "ativo" integer default 1 not null
);
create table "medida_administrativas" (
  "id" integer primary key autoincrement,
  "feedback_id" integer not null,
  "user_id" integer not null,
  "solicitante" text,
  "tipo" text not null,
  "definicao" text,
  "motivo" text,
  "created_at" text,
  "updated_at" text,
  "causa" text,
  "data_solicitacao" text not null,
  "data_retorno" text,
  "quem_deletou_id" integer,
  "deleted_at" text
);
create table "medida_evidencia" (
  "medida_id" integer not null,
  "arquivo_id" integer not null
);
create table "membros_tarefa" (
  "tarefa_id" integer not null,
  "user_id" integer not null,
  primary key ("tarefa_id", "user_id")
);
create table "mensagem_chats" (
  "id" integer primary key autoincrement,
  "de_id" integer not null,
  "para_id" integer,
  "grupo_id" integer,
  "tipo" text default 'txt' not null,
  "mensagem" text,
  "arquivo_id" integer,
  "visto" integer default 0 not null,
  "datahora_visto" text,
  "created_at" text,
  "updated_at" text
);
create table "metas_feedbacks" (
  "id" integer primary key autoincrement,
  "feedback_id" integer not null,
  "nome" text not null,
  "descricao" text not null,
  "data_inicio" text not null,
  "data_fim" text not null,
  "created_at" text,
  "updated_at" text
);
create table "migrations" (
  "id" integer primary key autoincrement,
  "migration" text not null,
  "batch" integer not null
);
create table "motivo_rescisao" (
  "id" integer primary key autoincrement,
  "descricao" text not null,
  "ativo" integer not null,
  "nome_pdf" text
);
create table "motivo_rescisao_curriculo" (
  "motivo_id" integer not null,
  "feedback_id" integer,
  "outro" text
);
create table "muda_cargo_previstas" (
  "id" integer primary key autoincrement,
  "cliente_id" integer,
  "colaborador_id" integer not null,
  "centro_custo_id" integer not null,
  "cargo_anterior_id" integer,
  "salario_anterior" numeric,
  "novo_cargo_id" integer,
  "novo_salario" numeric,
  "user_id" integer,
  "autorizado_por" text,
  "obs" text,
  "created_at" text,
  "updated_at" text,
  "user_aprovacao_id" integer,
  "aprovacao_extra_id" integer,
  "status_aprovacao_extra" text,
  "obs_aprovacao_extra" text,
  "data_aprovacao_extra" text,
  "data_aprovacao" text,
  "obs_aprovacao" text,
  "status_aprovacao" text,
  "empresa_id" integer,
  "gestor_id" integer
);
create table "muda_cargo_previstas_anexos" (
  "muda_cargo_prevista_id" integer not null,
  "arquivo_id" integer not null
);
create table "mudanca_cargo" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "admissao_id" integer not null,
  "colaborador_id" integer not null,
  "mantem_centro_custo" integer default 1 not null,
  "anterior_centro_custo_id" integer,
  "anterior_filial" integer,
  "anterior_centro_custo_filial_id" integer,
  "novo_centro_custo_id" integer,
  "novo_filial" integer,
  "novo_centro_custo_filial_id" integer,
  "mantem_cargo" integer default 0 not null,
  "anterior_vaga_aberta_id" integer,
  "nova_vaga_aberta_id" integer,
  "mantem_funcao" integer,
  "anterior_funcao" text,
  "nova_funcao" text,
  "treinamento_funcao" integer default 0 not null,
  "treinamento_data_inicio" text,
  "treinamento_data_fim" text,
  "mantem_salario" integer default 0 not null,
  "anterior_salario" numeric not null,
  "novo_salario" numeric not null,
  "solicitante_id" integer not null,
  "obs_solicitante" text,
  "data_solicitacao" text not null,
  "gestor_id" integer,
  "gestor_aprovacao_id" integer,
  "obs_gestor_aprovacao" text,
  "status_aprovacao_gestor" text,
  "aprovacao_extra_id" integer,
  "status_aprovacao_extra" text,
  "obs_aprovacao_extra" text,
  "data_aprovacao_extra" text,
  "data_aprovacao_gestor" text,
  "rh_aprovacao_id" integer,
  "obs_rh" text,
  "status_aprovacao_rh" text,
  "data_aprovacao_rh" text,
  "aprovado_via_script" integer default 0 not null,
  "created_at" text,
  "updated_at" text,
  "quem_deletou_id" integer,
  "deleted_at" text
);
create table "mudanca_cargo_anexos" (
  "mudanca_cargo_id" integer not null,
  "arquivo_id" integer not null,
  "tipo_anexo" text default 'anexo_default' not null
);
create table "municipios" (
  "id" integer primary key autoincrement,
  "nome" text not null,
  "uf" text not null,
  "capital" integer default 0 not null
);
create table "notificacao_grupo_centros_custo" (
  "grupo_id" integer not null,
  "centro_custo_id" integer not null,
  primary key ("grupo_id", "centro_custo_id")
);
create table "notificacao_grupo_destinatarios" (
  "grupo_id" integer not null,
  "user_id" integer not null,
  primary key ("grupo_id", "user_id")
);
create table "notificacao_grupos" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "tipo_codigo" text not null,
  "nome" text not null,
  "ativo" integer default 1 not null,
  "escopo_cc" text default 'todos' not null,
  "created_at" text,
  "updated_at" text,
  "deleted_at" text
);
create table "notificacao_tipos" (
  "codigo" text not null,
  "nome" text not null,
  "canal" text default 'email' not null,
  "regra_elegibilidade" text,
  "ativo" integer default 1 not null,
  "editavel" integer default 0 not null,
  "ordem" integer default 100 not null
);
create table "notificacao_whats" (
  "id" integer primary key autoincrement,
  "feedback_id" integer,
  "vaga_id" integer not null,
  "etapa_id" integer not null,
  "messageid" integer not null,
  "user_id" integer not null,
  "mensagem" text,
  "created_at" text,
  "updated_at" text
);
create table "notificacao_whatsapps" (
  "id" integer primary key autoincrement,
  "user_id" integer not null,
  "telefone" text not null,
  "messageid" integer not null,
  "enviado_id" integer not null,
  "mensagem" text not null,
  "created_at" text,
  "updated_at" text
);
create table "notificacoes" (
  "id" integer primary key autoincrement,
  "tipo" text not null,
  "user_id" integer not null,
  "payload" text not null,
  "visto" integer default 0 not null,
  "created_at" text,
  "updated_at" text
);
create table "nps_ciclos" (
  "id" integer primary key autoincrement,
  "nome" text not null,
  "data_inicio" text not null,
  "data_fim" text not null,
  "ativo" integer default 1 not null,
  "created_at" text,
  "updated_at" text
);
create table "nps_perguntas" (
  "id" integer primary key autoincrement,
  "empresa_id" integer,
  "texto" text not null,
  "ordem" integer default 0 not null,
  "ativo" integer default 1 not null,
  "created_at" text,
  "updated_at" text
);
create table "nps_resposta_itens" (
  "id" integer primary key autoincrement,
  "nps_resposta_id" integer not null,
  "nps_pergunta_id" integer not null,
  "nota" integer not null,
  "created_at" text,
  "updated_at" text
);
create table "nps_respostas" (
  "id" integer primary key autoincrement,
  "user_id" integer not null,
  "empresa_id" integer not null,
  "nps_ciclo_id" integer,
  "created_at" text,
  "updated_at" text
);
create table "ocorrencias" (
  "id" integer primary key autoincrement,
  "cliente_id" integer,
  "usuario_id" integer,
  "setor_id" integer,
  "assunto" text not null,
  "quem_criou" integer not null,
  "quem_atualizou" integer,
  "datahora_finalizou" text,
  "quem_finalizou" integer,
  "status" text not null,
  "tipo" text not null,
  "created_at" text,
  "updated_at" text,
  "empresa_id" integer
);
create table "ocorrencias_anexos" (
  "arquivo_id" integer not null,
  "resposta_id" integer not null
);
create table "ocorrencias_jornada" (
  "id" integer primary key autoincrement,
  "empresa_id" integer,
  "descricao" text not null,
  "trabalhado" integer not null,
  "conta_horas" integer not null,
  "ativo" integer default 1 not null,
  "created_at" text,
  "updated_at" text
);
create table "ocorrencias_respostas" (
  "id" integer primary key autoincrement,
  "ocorrencia_id" integer not null,
  "user_id" integer not null,
  "resposta" text not null,
  "created_at" text,
  "updated_at" text
);
create table "ocorrencias_setores" (
  "id" integer primary key autoincrement,
  "nome" text not null,
  "empresa_id" integer
);
create table "ocorrencias_tags" (
  "ocorrencia_id" integer not null,
  "tag_id" integer not null
);
create table "opcao_alternativas" (
  "id" integer primary key autoincrement,
  "alternativa_id" integer not null,
  "label" text not null,
  "selecionado" integer default 0 not null,
  "created_at" text,
  "updated_at" text
);
create table "padrao_treinamento_lotacao" (
  "id" integer primary key autoincrement,
  "padrao_treinamento_id" integer not null,
  "is_matriz" integer default 0 not null,
  "cliente_filial_id" integer,
  "lotacao_key" text not null,
  "created_at" text,
  "updated_at" text
);
create table "padrao_treinamento_vencimento" (
  "padrao_treinamento_id" integer not null,
  "vencimento_id" integer not null,
  primary key ("padrao_treinamento_id", "vencimento_id")
);
create table "padroes_treinamento" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "nome" text not null,
  "slug" text not null,
  "ativo" integer default 1 not null,
  "tem_carteira" integer default 0 not null,
  "carteira_treinamento_id" integer,
  "tem_etiqueta_bloqueio" integer default 0 not null,
  "etiqueta_bloqueio_id" integer,
  "created_at" text,
  "updated_at" text
);
create table "papeis" (
  "id" integer primary key autoincrement,
  "nome" text not null,
  "descricao" text not null,
  "email" text,
  "empresa_id" integer,
  "ativo" text default 's' not null,
  "master" integer default 0
);
create table "papeis_habilidades" (
  "papel_id" integer not null,
  "habilidade_id" integer not null
);
create table "parabens_enviados" (
  "id" integer primary key autoincrement,
  "curriculo_id" integer,
  "empresa_id" integer,
  "ano" integer not null,
  "status" text,
  "whatsapp_status" text
);
create table "parecer_entrevista_tecnica" (
  "id" integer primary key autoincrement,
  "feedback_id" integer,
  "tempo_funcao" text,
  "trabalhou_alumar" integer,
  "indicado" integer,
  "indicado_por" text,
  "rota" integer,
  "ssma" integer,
  "ssma_ex" text,
  "roupa_pvc" integer,
  "roupa_pvc_ex" text,
  "roupa_pvc_dificuldade" integer,
  "turno" integer,
  "trabalhou_mecanico_manutencao" integer,
  "trabalhou_mecanico_manutencao_ex" text,
  "trabalhou_raquete_produto_quimico" integer,
  "trabalhou_raquete_produto_quimico_ex" text,
  "tipos_de_talha" text,
  "fechamento_flange" integer,
  "fechamento_flange_ex" text,
  "milimetros_polegada" text,
  "manuseio_macarico" integer,
  "manuseio_macarico_ex" text,
  "trocou_valvulas" integer,
  "trocou_valvulas_ex" text,
  "ferramentas_elevacao_carga" text,
  "opera_plat_movel" text,
  "opera_plat_movel_ex" text,
  "opera_plat_ponte" text,
  "opera_plat_onte_ex" text,
  "experiencia_cargas_rigger" text,
  "experiencia_cargas_rigger_ex" text,
  "trabalhou_overhaul" integer,
  "trabalhou_overhaul_ex" text,
  "abertura_tubo_seis_polegada" integer,
  "vareta_seis_polegada" integer,
  "filete_acabemento" integer,
  "observacao" text,
  "indicado_area" text,
  "resultado_final" text,
  "nota" integer default 1,
  "entrevistado_por" integer,
  "quem_entrevistou" text,
  "created_at" text,
  "updated_at" text,
  "tipo_contratacao" text,
  "texto_livre" text,
  "tipo_entrevista" text default 'Parada' not null,
  "formulario_id" integer
);
create table "parecer_entrevistas" (
  "id" integer primary key autoincrement,
  "curriculo" integer not null,
  "rota_bairro" text not null,
  "rota_bairro_op" integer not null,
  "composicao_familiar" text not null,
  "experiencia_alumar" integer not null,
  "disponibilidade_horaextra" integer not null,
  "disponibilidade_turno" text not null,
  "acidente_trabalho" integer not null,
  "acidente_trabalho_desc" text not null,
  "afastamento_inss_trabalho" integer not null,
  "afastamento_inss_desc" text not null,
  "situacoes_saude" text not null,
  "parada" integer not null,
  "fixo" integer not null,
  "obs" text not null,
  "comportamento_seguro" text not null,
  "energia_trabalho" text not null,
  "postura" text not null,
  "tec_adequacao_vaga" text not null,
  "tec_obs" text not null,
  "rota_transporte" integer not null,
  "parecer_final_rh" text not null,
  "parecer_final_tecnico" text not null,
  "entrevistador_rh" integer not null,
  "entrevistador_tecnico" integer not null,
  "created_at" text,
  "updated_at" text
);
create table "parecer_rh" (
  "id" integer primary key autoincrement,
  "feedback_id" integer,
  "cnh" integer,
  "ex_funcionario" integer,
  "cnh_tipo" text,
  "rota_bairro" text,
  "calca" integer,
  "bota" integer,
  "camisa_protecao" integer,
  "camisa_meia" text,
  "mora_com_quem" text,
  "casado" integer,
  "tempodeconvivencia" text,
  "filhos" integer,
  "qnt_filhos" integer,
  "conjuge_trabalha" integer,
  "trabalho_conjuge" text,
  "religioso" integer,
  "religiao_praticante" text,
  "fuma" integer,
  "frequencia_fuma" text,
  "bebe" integer,
  "frequencia_bebe" text,
  "indicacao" integer,
  "indicado_por" text,
  "alumar_experiencia" integer,
  "alumar_experiencia_area" text,
  "outra_industria_experiencia" integer,
  "outra_industria_nome" text,
  "grau_instrucao" text,
  "horaextra" integer,
  "turnos_seis_por_dois" integer,
  "noturno" integer,
  "acidente_trabalho" integer,
  "acidente_trabalho_qual" text,
  "afastamento_inss" integer,
  "afastamento_inss_qual" text,
  "situacao_saude" text,
  "nr_dez" text,
  "comportamento_seguro" text,
  "energia_para_trabalho" text,
  "postura" text,
  "historico_profissional" text,
  "historico_educacional" text,
  "objetivos_expectativas" text,
  "auto_imagem" text,
  "competencias" integer,
  "comportamento_etico" integer,
  "comprometimento" integer,
  "comunicacao" integer,
  "cultura_qualidade" integer,
  "foco_cliente" integer,
  "iniciativa" integer,
  "orientacao_resultados" integer,
  "trabalho_equipe" integer,
  "parecer_final" text,
  "parecer_final_um" text,
  "nota" integer default 1,
  "comentarios" text,
  "entrevistador" integer,
  "quem_entrevistou" text,
  "created_at" text,
  "updated_at" text,
  "destro" text,
  "tipo_entrevista" text default 'Parada' not null,
  "nota_digitacao" integer,
  "dinamicadegrupo" text,
  "obs_dinamicadegrupo" text,
  "experiencia_callcenter" integer,
  "disponibilidade_horarios" text,
  "turnos_seis_por_um" integer,
  "horario_preferencial" text,
  "obs_call" text,
  "obs_horario" text,
  "formulario_id" integer
);
create table "parecer_rotas" (
  "id" integer primary key autoincrement,
  "feedback_id" integer,
  "tem_rota" integer,
  "qual" text,
  "bairro_rota" text,
  "ponto_referencia_rota" text,
  "bairro_residencia" text,
  "ponto_referencia_residencia" text,
  "pega_onibus" integer,
  "pega_onibus_qual_ponto" text,
  "vale_transporte" integer,
  "rota_disponivel_turno_a" integer,
  "rota_disponivel_turno_b" integer,
  "rota_disponivel_turno_c" integer,
  "rota_disponivel_turno_o" integer,
  "rota_disponivel_outros" text,
  "rota_atende" integer,
  "rota_tipo" text,
  "aprovado_por" integer,
  "quem_entrevistou" text,
  "observacao" text,
  "whatsapp_enviado_em" text,
  "whatsapp_enviado_por" integer,
  "created_at" text,
  "updated_at" text,
  "formulario_id" integer
);
create table "parecer_teste_pratico" (
  "id" integer primary key autoincrement,
  "feedback_id" integer,
  "fez_teste" integer,
  "data_horario_realizacao" text,
  "responsavel_pelo_teste" text,
  "qual_teste" text,
  "resultado_teste" integer,
  "nota_teste" integer,
  "parecer_final_teste" text,
  "entrevistador" integer,
  "quem_entrevistou" text,
  "created_at" text,
  "updated_at" text,
  "formulario_id" integer
);
create table "password_resets" (
  "email" text not null,
  "token" text not null,
  "created_at" text
);
create table "pcmsos" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "label" text not null,
  "ativo" integer not null
);
create table "periodo_jornadas" (
  "id" integer primary key autoincrement,
  "jornada_id" integer not null,
  "entrada" text not null,
  "saida" text not null,
  "deleted_at" text,
  "user_deletou_id" integer
);
create table "periodo_ponto_eletronicos" (
  "id" integer primary key autoincrement,
  "ponto_id" integer not null,
  "autenticacao_entrada" text,
  "entrada" text not null,
  "facial_entrada" integer not null,
  "arquivo_id_entrada" integer,
  "lat_entrada" numeric,
  "long_entrada" numeric,
  "autenticacao_saida" text,
  "saida" text,
  "facial_saida" integer,
  "arquivo_id_saida" integer,
  "lat_saida" numeric,
  "long_saida" numeric,
  "minutos" integer not null,
  "created_at" text,
  "updated_at" text,
  "deleted_at" text,
  "user_deletou_id" integer
);
create table "periodos_aquisitivos" (
  "id" integer primary key autoincrement,
  "label" text not null,
  "ano_inicial" text not null,
  "ano_final" text not null
);
create table "permissoes_itens_clouds" (
  "item_id" integer not null,
  "grupo_cloud_id" integer not null
);
create table "personal_access_tokens" (
  "id" integer primary key autoincrement,
  "tokenable_type" text not null,
  "tokenable_id" integer not null,
  "name" text not null,
  "token" text not null,
  "abilities" text,
  "last_used_at" text,
  "expires_at" text,
  "created_at" text,
  "updated_at" text
);
create table "pesquisa_clima_clientes" (
  "tipo_id" integer not null,
  "cliente_id" integer not null
);
create table "pesquisa_clima_pergunta_resposta_candidatos" (
  "id" integer primary key autoincrement,
  "feedback_id" integer not null,
  "pergunta_id" integer not null,
  "resposta_id" integer,
  "respostadigitada" text,
  "created_at" text,
  "updated_at" text,
  "cliente_id" integer
);
create table "pesquisa_clima_pergunta_respostas" (
  "id" integer primary key autoincrement,
  "pergunta_id" integer not null,
  "resposta" text not null,
  "ativo" integer not null
);
create table "pesquisa_clima_perguntas" (
  "id" integer primary key autoincrement,
  "tipo_id" integer not null,
  "pergunta" text not null,
  "ativo" integer not null
);
create table "pesquisa_clima_tipos" (
  "id" integer primary key autoincrement,
  "nome" text not null,
  "ativo" integer not null
);
create table "pessoa_evento" (
  "pessoa_treinamento_id" integer not null,
  "treinamento_evento_id" integer not null,
  "nota" integer
);
create table "pessoas_empresas" (
  "id" integer primary key autoincrement,
  "cliente_id" integer not null,
  "nome" text not null,
  "cpf" text,
  "email" text,
  "telefone" text,
  "created_at" text,
  "updated_at" text
);
create table "pivot_testemunhals" (
  "testemunhal_id" integer not null,
  "arquivo_id" integer not null
);
create table "planejamento_diario_tarefas" (
  "id" integer primary key autoincrement,
  "planejamento_id" integer not null,
  "tarefa" text not null,
  "status" text not null
);
create table "planejamento_diarios" (
  "id" integer primary key autoincrement,
  "user_id" integer not null,
  "data" text not null,
  "tarefas_agendadas" text,
  "importante" text,
  "created_at" text,
  "updated_at" text,
  "empresa_id" integer
);
create table "plano_contas" (
  "id" integer primary key autoincrement,
  "categoria_plano_id" integer,
  "descricao" text not null,
  "operacao" text not null,
  "ativo" integer not null,
  "empresa_id" integer not null
);
create table "ponto_eletronicos" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "funcionario_id" integer not null,
  "jornada_id" integer,
  "ocorrencia_id" integer not null,
  "duracao" integer not null,
  "duracao_normal" integer,
  "duracao_extra" integer,
  "duracao_noturna" integer,
  "tipo_frequencia" text default 'hora_extra' not null,
  "tempo_limite_falta" integer default 60 not null,
  "tempo_limite_saida" integer default 60 not null,
  "limite_tolerancia" integer default 15 not null,
  "justificativa" text,
  "verificado" integer default 0 not null,
  "created_at" text,
  "updated_at" text
);
create table "projetos" (
  "id" integer primary key autoincrement,
  "nome" text not null,
  "qnt_total" integer not null,
  "qnt_total_restante" integer not null,
  "preenchidas" integer not null,
  "empresa_id" integer not null,
  "created_at" text,
  "updated_at" text
);
create table "promocao_feedbacks" (
  "id" integer primary key autoincrement,
  "feedback_id" integer not null,
  "novo_cargo" text not null,
  "novo_salario" numeric not null,
  "motivo" text not null,
  "percentual" numeric not null,
  "tipo" text not null,
  "created_at" text,
  "updated_at" text
);
create table "prospect_servicos_imagens" (
  "servicos_prospect_id" integer not null,
  "arquivo_id" integer not null
);
create table "quadros" (
  "id" integer primary key autoincrement,
  "user_id" integer not null,
  "quem_deletou_id" integer,
  "titulo" text not null,
  "created_at" text,
  "updated_at" text,
  "empresa_id" integer not null,
  "deleted_at" text
);
create table "quadros_membros" (
  "id" integer primary key autoincrement,
  "quadro_id" integer not null,
  "user_id" integer not null,
  "papel" text default 'membro' not null,
  "created_at" text,
  "updated_at" text
);
create table "recrutamento_historicos" (
  "id" integer primary key autoincrement,
  "curriculo_id" integer,
  "feedback_id" integer,
  "empresa_id" integer not null,
  "user_id" integer not null,
  "acao" text not null,
  "modulo" text not null,
  "descricao" text,
  "dados_anteriores" text,
  "dados_novos" text,
  "request_completo" text,
  "ip_address" text,
  "user_agent" text,
  "session_id" text,
  "data_acao" text default CURRENT_TIMESTAMP not null,
  "created_at" text,
  "updated_at" text
);
create table "recuperacao_senhas" (
  "id" integer primary key autoincrement,
  "user_id" integer not null,
  "token" text not null,
  "ip_solicitacao" text not null,
  "solicitacao" text not null,
  "expiracao" text not null,
  "ip_recuperacao" text,
  "recuperacao" text,
  "recuperado" integer not null
);
create table "requisicao_vaga_custom_campos" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "label" text not null,
  "tipo" text not null,
  "opcoes" text,
  "obrigatorio" integer default 0 not null,
  "ordem" integer default 0 not null,
  "created_at" text,
  "updated_at" text
);
create table "requisicao_vagas" (
  "id" integer primary key autoincrement,
  "cliente_id" integer,
  "centro_custo_id" integer not null,
  "cargo_id" integer not null,
  "area_id" integer,
  "quantidade" integer not null,
  "tipo_contratacao" text not null,
  "prioridade" text not null,
  "imediata" integer not null,
  "previsao_inicio" text,
  "solicitante" text,
  "user_id" integer not null,
  "observacao" text,
  "created_at" text,
  "updated_at" text,
  "empresa_id" integer,
  "user_aprovacao_id" integer,
  "data_aprovacao" text,
  "obs_aprovacao" text,
  "status_aprovacao" text,
  "aprovacao_extra_id" integer,
  "status_aprovacao_extra" text,
  "rh_aprovacao_id" integer,
  "data_aprovacao_rh" text,
  "obs_rh" text,
  "status_aprovacao_rh" text,
  "obs_aprovacao_extra" text,
  "data_aprovacao_extra" text
);
create table "requisicao_vagas_movimentacao" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "cliente_id" integer,
  "centro_custo_id" integer not null,
  "cargo_id" integer not null,
  "area_id" integer not null,
  "quantidade" integer not null,
  "tipo_contratacao" text not null,
  "prioridade" text not null,
  "imediata" integer default 0 not null,
  "previsao_inicio" text,
  "solicitante" text,
  "observacao" text,
  "posicao" text,
  "processo" text,
  "nome_indicacao" text,
  "contrato" text,
  "local_trabalho" text,
  "horario" text,
  "gestor_id" integer,
  "gestor" text,
  "ppra" integer,
  "salario" text,
  "salario_valor" numeric,
  "beneficio" text,
  "beneficio_excecao" text,
  "treinamento" text,
  "treinamento_excecao" text,
  "custom_values" text,
  "user_id" integer not null,
  "user_aprovacao_id" integer,
  "data_aprovacao" text,
  "obs_aprovacao" text,
  "status_aprovacao" text default 'pendente',
  "aprovacao_extra_id" integer,
  "data_aprovacao_extra" text,
  "obs_aprovacao_extra" text,
  "status_aprovacao_extra" text,
  "rh_aprovacao_id" integer,
  "data_aprovacao_rh" text,
  "obs_rh" text,
  "status_aprovacao_rh" text,
  "aprovado_via_script" integer default 0 not null,
  "created_at" text,
  "updated_at" text,
  "deleted_at" text
);
create table "resposta_alternativas" (
  "id" integer primary key autoincrement,
  "alternativa_id" integer not null,
  "label" text not null,
  "selecionado" integer,
  "link_id" integer,
  "ordem" integer not null,
  "value" integer
);
create table "resultado_integrados" (
  "id" integer primary key autoincrement,
  "feedback_id" integer,
  "public_id" text,
  "acesso_codigo_hash" text,
  "acesso_codigo_expira_em" text,
  "acesso_codigo_usado_em" text,
  "documentos_entregue" integer not null,
  "documentos_entregue_data" text,
  "encaminhado_exame" integer not null,
  "encaminhado_exame_data" text,
  "pcmso_id" integer,
  "empresa_exame_id" integer,
  "encaminhado_treinamento" integer not null,
  "encaminhado_treinamento_data" text,
  "excessao" integer,
  "autorizado_por" text,
  "usuario_id" integer not null,
  "responsavel_envio" text not null,
  "obs" text,
  "created_at" text,
  "updated_at" text,
  "formulario_id" integer,
  "centro_custo_id" integer,
  "filial" integer default 0 not null,
  "centro_custo_filial_id" integer
);
create table "servicos" (
  "id" integer primary key autoincrement,
  "titulo" text not null,
  "ativo" integer not null,
  "empresa_id" integer default 104
);
create table "servicos_clientes" (
  "id" integer primary key autoincrement,
  "cliente_id" integer,
  "servico_id" integer,
  "data_inicio" text not null,
  "data_encerramento" text not null,
  "escopo" text,
  "valor" numeric not null,
  "tipo_faturamento" text not null,
  "status" text not null,
  "feedback" text,
  "ativo" integer not null,
  "tipo_contrato" text default 'FIXO' not null
);
create table "servicos_prospects" (
  "id" integer primary key autoincrement,
  "cliente_id" integer,
  "servico_id" integer,
  "data_envio_proposta" text not null,
  "escopo" text,
  "status" text not null,
  "feedback" text
);
create table "setor_alternativas" (
  "setor_id" integer not null,
  "alternativa_id" integer not null,
  "obrigatorio" integer default 0 not null,
  "min" integer,
  "max" integer,
  "ordem" integer not null,
  "class_especial" text
);
create table "setores_formularios" (
  "id" integer primary key autoincrement,
  "empresa_id" integer,
  "nome" text not null
);
create table "simulado_candidato_respostas" (
  "simulado_vaga_id" integer not null,
  "feedback_id" integer,
  "simulado_pergunta_id" integer not null,
  "simulado_resposta_id" integer not null
);
create table "simulado_candidatos" (
  "id" integer primary key autoincrement,
  "simulado_vaga_id" integer not null,
  "feedback_id" integer,
  "duracao_segundos" integer not null,
  "finalizado" integer not null,
  "data_finalizacao" text,
  "acertos" integer default 0,
  "created_at" text,
  "updated_at" text,
  "status" text,
  "empresa_id" integer
);
create table "simulado_perguntas" (
  "id" integer primary key autoincrement,
  "simulado_id" integer not null,
  "enunciado" text not null,
  "qnt_linhas" integer
);
create table "simulado_respostas" (
  "id" integer primary key autoincrement,
  "simulado_pergunta_id" integer not null,
  "resposta" text not null,
  "correto" integer not null
);
create table "simulado_vagas" (
  "id" integer primary key autoincrement,
  "simulado_id" integer not null,
  "vaga_id" integer not null,
  "data_inicio" text not null,
  "data_fim" text not null,
  "duracao" integer not null,
  "online" integer default 1,
  "empresa_id" integer,
  "vagas_abertas_id" integer,
  "ativo" integer default 0 not null
);
create table "simulados" (
  "id" integer primary key autoincrement,
  "titulo" text not null,
  "ativo" integer not null,
  "created_at" text,
  "updated_at" text,
  "empresa_id" integer,
  "tipo_prova" text
);
create table "table_requisicaovaga_treinamentos" (
  "requisicao_vaga_id" integer not null,
  "treinamento_id" integer not null
);
create table "tags" (
  "id" integer primary key autoincrement,
  "nome" text not null,
  "empresa_id" integer
);
create table "tarefa_anexos" (
  "tarefa_id" integer not null,
  "arquivo_id" integer not null
);
create table "tarefas" (
  "id" integer primary key autoincrement,
  "lista_id" integer not null,
  "user_id" integer not null,
  "quem_deletou_id" integer,
  "titulo" text not null,
  "descricao" text,
  "ordem" integer not null,
  "datahora_inicio" text,
  "datahora_entrega" text,
  "lembrete" text,
  "concluido" integer default 0 not null,
  "created_at" text,
  "updated_at" text,
  "deleted_at" text
);
create table "tarefas_comentarios" (
  "id" integer primary key autoincrement,
  "tarefa_id" integer not null,
  "user_id" integer not null,
  "comentario" text not null,
  "tipo" text default 'comentario' not null,
  "created_at" text,
  "updated_at" text,
  "deleted_at" text
);
create table "telefone_fornecedores" (
  "id" integer primary key autoincrement,
  "tipo" text not null,
  "pais" text default 55 not null,
  "numero" text not null,
  "ramal" text,
  "detalhe" text,
  "fornecedor_id" integer not null,
  "principal" integer not null
);
create table "testemunhals" (
  "id" integer primary key autoincrement,
  "nome" text not null,
  "subtitulo" text,
  "texto" text not null,
  "ativo" integer not null,
  "created_at" text,
  "updated_at" text
);
create table "tipo_aviso" (
  "id" integer primary key autoincrement,
  "descricao" text not null,
  "ativo" integer not null
);
create table "tipo_aviso_curriculo" (
  "tipo_aviso_id" integer not null,
  "feedback_id" integer
);
create table "tipo_beneficios" (
  "id" integer primary key autoincrement,
  "nome" text not null,
  "cliente_id" integer,
  "ativo" integer not null,
  "created_at" text,
  "updated_at" text,
  "empresa_id" integer
);
create table "tipo_contratacaos" (
  "id" integer primary key autoincrement,
  "requisicao_vaga_id" integer not null,
  "posicao" text not null,
  "processo" text not null,
  "nome_indicacao" text,
  "contrato" text not null,
  "local_trabalho" text,
  "horario" text not null,
  "gestor_id" integer,
  "gestor" text,
  "ppra" text,
  "salario" text,
  "salario_valor" numeric,
  "beneficio" text,
  "beneficio_excecao" text,
  "treinamento" text,
  "treinamento_excecao" text,
  "created_at" text,
  "updated_at" text
);
create table "tipo_documento_servicos" (
  "id" integer primary key autoincrement,
  "nome" text not null,
  "tipo" text not null,
  "ativo" integer default 1 not null,
  "empresa_id" integer not null
);
create table "tipo_documentos" (
  "id" integer primary key autoincrement,
  "nome" text not null,
  "tipo" text not null,
  "ativo" integer default 1 not null,
  "empresa_id" integer not null
);
create table "tipo_recebe_email" (
  "id" integer primary key autoincrement,
  "nome" text not null
);
create table "tipo_servico_fornecedor" (
  "id" integer primary key autoincrement,
  "label" text not null,
  "ativo" integer not null,
  "created_at" text,
  "updated_at" text
);
create table "tipo_servicos" (
  "id" integer primary key autoincrement,
  "label" text not null,
  "ativo" integer not null
);
create table "topicos" (
  "id" integer primary key autoincrement,
  "nome" text not null,
  "ativo" integer not null
);
create table "transferencia_previstas" (
  "id" integer primary key autoincrement,
  "colaborador_id" integer,
  "centro_custo_origem_id" integer,
  "centro_custo_destino_id" integer not null,
  "data_transferencia" text not null,
  "user_id" integer,
  "solicitante" text,
  "obs" text,
  "user_aprovacao_id" integer,
  "aprovacao_extra_id" integer,
  "user_rh_id" integer,
  "resposta_rh" text,
  "status_aprovacao_extra" text,
  "obs_aprovacao_extra" text,
  "data_aprovacao_extra" text,
  "data_aprovacao" text,
  "obs_aprovacao" text,
  "status_aprovacao" text,
  "empresa_id" integer,
  "created_at" text,
  "updated_at" text,
  "gestor_id" integer,
  "exige_aprovacao_gestor_destino" integer default 0 not null,
  "gestor_destino_id" integer,
  "user_aprovacao_gestor_destino_id" integer,
  "status_aprovacao_gestor_destino" text,
  "obs_aprovacao_gestor_destino" text,
  "data_aprovacao_gestor_destino" text,
  "fluxo_gestores_automatico" integer default 0 not null,
  "modo_aprovacao" text default 'padrao' not null,
  "gestor_aprovacao_id" integer,
  "status_aprovacao_gestor_unico" text,
  "user_aprovacao_gestor_unico_id" integer,
  "data_aprovacao_gestor_unico" text,
  "obs_aprovacao_gestor_unico" text,
  "rh_aprovacao_id" integer,
  "status_aprovacao_rh" text,
  "obs_rh" text,
  "data_aprovacao_rh" text
);
create table "transferencia_previstas_anexos" (
  "transferencia_prevista_id" integer not null,
  "arquivo_id" integer not null
);
create table "treinamento_evento_anexos" (
  "treinamento_evento_id" integer not null,
  "arquivo_id" integer not null
);
create table "treinamento_eventos" (
  "id" integer primary key autoincrement,
  "cliente_id" integer not null,
  "treinamento_sgi_id" integer not null,
  "empresa_treinamento_id" integer not null,
  "data_inicio" text not null,
  "data_fim" text not null,
  "created_at" text,
  "updated_at" text
);
create table "treinamento_sgi" (
  "id" integer primary key autoincrement,
  "nome" text not null,
  "titulo_certificado" text not null,
  "conteudo_abordado" text,
  "conteudo_programatico" text,
  "carga_horaria" integer not null,
  "validade" integer,
  "created_at" text,
  "updated_at" text,
  "empresa_id" integer
);
create table "treinamento_vencimento" (
  "treinamento_id" integer not null,
  "vencimento_id" integer not null,
  "data_vencimento" text not null,
  "data_treinamento" text,
  "numero_fat" text,
  "arquivo_id" integer
);
create table "treinamento_vencimento_anexos" (
  "treinamento_id" integer not null,
  "vencimento_id" integer not null,
  "arquivo_id" integer not null,
  "ordem" integer default 0 not null,
  primary key ("treinamento_id", "vencimento_id", "arquivo_id")
);
create table "treinamento_vencimento_historicos" (
  "id" integer primary key autoincrement,
  "feedback_id" integer not null,
  "empresa_id" integer not null,
  "treinamento_id" integer not null,
  "vencimento_id" integer,
  "removido" integer default 0 not null,
  "user_id" integer not null,
  "treinamentos_vencimentos" text not null,
  "created_at" text,
  "updated_at" text
);
create table "treinamentos" (
  "id" integer primary key autoincrement,
  "feedback_id" integer,
  "cadastrou" integer,
  "tipo" text,
  "gerou_id" integer,
  "data_envio" text,
  "enviado_email" integer,
  "enviou_id" integer,
  "email_envio" text,
  "email_aberto" integer,
  "data_email_aberto" text,
  "created_at" text,
  "updated_at" text
);
create table "user_anexos" (
  "user_id" integer not null,
  "arquivo_id" integer not null
);
create table "user_clouds" (
  "user_id" integer not null,
  "cloud_id" integer not null
);
create table "user_grupo_cloud" (
  "user_id" integer not null,
  "grupo_cloud_id" integer not null
);
create table "user_recebe_email" (
  "user_id" integer not null,
  "tipo_email_id" integer not null,
  "ativo" integer not null
);
create table "users" (
  "id" integer primary key autoincrement,
  "nome" text not null,
  "logradouro" text,
  "complemento" text,
  "bairro" text,
  "municipio" text,
  "uf" text,
  "cep" text,
  "login" text,
  "password" text,
  "tipo" text not null,
  "grupo_id" integer,
  "grupo_cloud_id" integer,
  "cadastrou" text,
  "ativo" integer not null,
  "temp" integer default 0 not null,
  "ultimo_acesso" text,
  "created_at" text,
  "updated_at" text,
  "remember_token" text,
  "termos" integer default 0,
  "device_token" text,
  "api_token" text,
  "empresa_id" integer,
  "gestor" integer,
  "gestor_superior_id" integer,
  "deleted_at" text,
  "privilegio_gestor_area" integer default 0 not null,
  "privilegio_gestor_centro_custo" integer default 0 not null,
  "require_password_reset" integer default 0 not null,
  "password_reset_days" integer,
  "password_changed_at" text
);
create table "usuario_clouds" (
  "usuario_id" integer not null,
  "grupo_cloud_id" integer not null
);
create table "usuario_contas" (
  "id" integer primary key autoincrement,
  "user_id" integer not null,
  "banco" text,
  "agencia" text,
  "conta" text,
  "pix" integer default 0 not null,
  "tipochavepix" text,
  "chavepix" text
);
create table "usuario_dependentes" (
  "id" integer primary key autoincrement,
  "user_id" integer not null,
  "tipo" text not null,
  "outro_tipo" text,
  "nome" text not null,
  "cpf" text,
  "nascimento" text,
  "observacao" text
);
create table "usuario_whatsapp_preferencias" (
  "id" integer primary key autoincrement,
  "user_id" integer not null,
  "modulo" text not null,
  "receber" integer default 1 not null,
  "created_at" text,
  "updated_at" text
);
create table "usuarios_papeis" (
  "usuario_id" integer not null,
  "papel_id" integer not null
);
create table "usuarios_telefone" (
  "id" integer primary key autoincrement,
  "tipo" text not null,
  "pais" text default 55 not null,
  "numero" text not null,
  "ramal" text,
  "detalhe" text,
  "user_id" integer not null,
  "principal" integer not null
);
create table "vaga_projetos" (
  "id" integer primary key autoincrement,
  "empresa_id" integer not null,
  "projeto_id" integer not null,
  "vaga_aberta_id" integer not null,
  "qnt_total" integer not null,
  "qnt_preenchida" integer not null
);
create table "vagas" (
  "id" integer primary key autoincrement,
  "categoria_id" integer,
  "nome" text not null,
  "ativo" integer not null,
  "empresa_id" integer,
  "cbo_id" integer
);
create table "vagas_abertas" (
  "id" integer primary key autoincrement,
  "vaga_id" integer not null,
  "titulo" text,
  "descricao" text,
  "municipio_id" integer,
  "ativo" integer not null,
  "ativo_sistema" integer default 1 not null,
  "created_at" text,
  "updated_at" text,
  "empresa_id" integer
);
create table "vagas_vencimentos" (
  "id" integer primary key autoincrement,
  "vaga_id" integer not null,
  "vencimento_id" integer not null,
  "created_at" text,
  "updated_at" text
);
create table "valor_extra_previstas" (
  "id" integer primary key autoincrement,
  "cliente_id" integer,
  "colaborador_id" integer,
  "centro_custo_id" integer not null,
  "tipo" text not null,
  "periodo_dias" numeric,
  "user_id" integer,
  "solicitante" text,
  "obs" text,
  "created_at" text,
  "updated_at" text,
  "user_aprovacao_id" integer,
  "aprovacao_extra_id" integer,
  "status_aprovacao_extra" text,
  "obs_aprovacao_extra" text,
  "data_aprovacao_extra" text,
  "data_aprovacao" text,
  "obs_aprovacao" text,
  "status_aprovacao" text,
  "empresa_id" integer,
  "gestor_id" integer,
  "filial" integer default 0,
  "centro_custo_filial_id" integer,
  "rh_aprovacao_id" integer,
  "obs_rh" text,
  "status_aprovacao_rh" text,
  "data_aprovacao_rh" text,
  "aprovado_via_script" integer default 0 not null,
  "quem_deletou_id" integer,
  "deleted_at" text
);
create table "valor_extra_previstas_anexos" (
  "valor_extra_prevista_id" integer not null,
  "arquivo_id" integer not null
);
create table "vencimentos" (
  "id" integer primary key autoincrement,
  "label" text not null,
  "descricao" text,
  "prazo_parada" integer,
  "prazo_fixo" integer,
  "ordem" integer,
  "ativo" integer default 1 not null,
  "empresa_id" integer,
  "vinculo_todos_cargos" integer default 1 not null,
  "label_reduzida" text,
  "exibir_na_carteira" integer
);
create table "vinculos" (
  "id" integer primary key autoincrement,
  "feedback_id" integer,
  "vaga_id" integer not null,
  "parente" integer not null,
  "nome" text,
  "funcao" text,
  "grau_parentesco" text,
  "foi_empregado" integer,
  "local_empregado" text,
  "outra_empresa_parceira" text,
  "created_at" text,
  "updated_at" text
);
create table "websockets_statistics_entries" (
  "id" integer primary key autoincrement,
  "app_id" text not null,
  "peak_connection_count" integer not null,
  "websocket_message_count" integer not null,
  "api_message_count" integer not null,
  "created_at" text,
  "updated_at" text
);
create table "zap_numeros" (
  "id" integer primary key autoincrement,
  "telefone" text not null,
  "ativo" integer default 0 not null
);
create unique index "aniversariante_mensagem_templates_aniversariante_msg_empresa_uidx" on "aniversariante_mensagem_templates" ("empresa_id");
create unique index "aniversariante_whatsapp_mensagens_aniversariante_wpp_msg_empresa_dia_uidx" on "aniversariante_whatsapp_mensagens" ("empresa_id", "dia");
create unique index "assinatura_cota_alerta_envios_assinatura_cota_alerta_unq" on "assinatura_cota_alerta_envios" ("empresa_id", "competencia", "percentual");
create unique index "avaliacao_avaliadores_tipos_avaliacao_avaliadores_tipos_empresa_id_label_unique" on "avaliacao_avaliadores_tipos" ("empresa_id", "label");
create unique index "avaliacao_noventa_vencimentos_avaliacao_noventa_vencimentos_token_avaliacao_unique" on "avaliacao_noventa_vencimentos" ("token_avaliacao");
create unique index "carteiras_treinamento_carteiras_treinamento_empresa_slug_unique" on "carteiras_treinamento" ("empresa_id", "slug");
create unique index "cbo_familias_cbo_familias_codigo_unique" on "cbo_familias" ("codigo");
create unique index "cbos_cbos_codigo_unique" on "cbos" ("codigo");
create unique index "clouds_clouds_empresa_id_slug_unique" on "clouds" ("empresa_id", "slug");
create unique index "curriculo_carta_oferta_aceites_curriculo_carta_oferta_aceites_carta_oferta_id_unique" on "curriculo_carta_oferta_aceites" ("carta_oferta_id");
create unique index "curriculo_carta_oferta_aceites_curriculo_carta_oferta_aceites_codigo_verificacao_unique" on "curriculo_carta_oferta_aceites" ("codigo_verificacao");
create unique index "demissaos_demissaos_pk" on "demissaos" ("feedback_id");
create unique index "documento_assinatura_signatarios_documento_assinatura_signatarios_token_unique" on "documento_assinatura_signatarios" ("token");
create unique index "documento_para_assinatura_documento_para_assinatura_token_unique" on "documento_para_assinatura" ("token");
create unique index "documentos_curriculos_adm_empresa_doc_adm_empresa_tipo_unique" on "documentos_curriculos_adm_empresa" ("empresa_id", "tipo");
create unique index "documentos_curriculos_cat_adm_empresa_doc_adm_cat_empresa_label_unique" on "documentos_curriculos_cat_adm_empresa" ("empresa_id", "label");
create unique index "empresa_api_credenciais_empresa_api_credenciais_client_id_uq" on "empresa_api_credenciais" ("client_id");
create unique index "empresa_whatsapp_configs_empresa_whatsapp_configs_empresa_id_unique" on "empresa_whatsapp_configs" ("empresa_id");
create unique index "empresa_whatsapp_templates_empresa_whatsapp_templates_empresa_id_tipo_mensagem_unique" on "empresa_whatsapp_templates" ("empresa_id", "tipo_mensagem");
create unique index "empresas_exame_tipos_periodicidades_emp_exame_tipo_period_unique" on "empresas_exame_tipos_periodicidades" ("empresa_id", "exame_tipo_id");
create unique index "etiquetas_bloqueio_etiquetas_bloqueio_empresa_slug_unique" on "etiquetas_bloqueio" ("empresa_id", "slug");
create unique index "failed_jobs_failed_jobs_uuid_unique" on "failed_jobs" ("uuid");
create unique index "gestor_aprovacao_configs_uk_gestor_aprovacao_config_empresa_tipo" on "gestor_aprovacao_configs" ("empresa_id", "tipo_processo");
create unique index "importacao_treinamentos_importacao_treinamentos_uuid_unique" on "importacao_treinamentos" ("uuid");
create unique index "integration_connections_ih_connections_id_tenant_uq" on "integration_connections" ("id", "tenant_id");
create unique index "integration_connections_ih_connections_tenant_provider_uq" on "integration_connections" ("tenant_id", "provider_id");
create unique index "integration_executions_ih_exec_tenant_op_idem_uq" on "integration_executions" ("tenant_id", "operation", "idempotency_key");
create unique index "integration_features_ih_features_conn_op_uq" on "integration_features" ("connection_id", "operation");
create unique index "integration_import_items_ih_import_exec_batch_ext_uq" on "integration_import_items" ("execution_id", "batch_id", "external_id");
create unique index "integration_mappings_ih_mappings_unique_ext" on "integration_mappings" ("tenant_id", "connection_id", "resource_type", "external_id");
create unique index "integration_providers_integration_providers_code_unique" on "integration_providers" ("code");
create unique index "integration_sync_states_ih_sync_state_tenant_conn_op_uq" on "integration_sync_states" ("tenant_id", "connection_id", "operation");
create unique index "membros_tarefa_idx_wr_membros_tarefa_unique" on "membros_tarefa" ("tarefa_id", "user_id");
create unique index "padrao_treinamento_lotacao_ptl_padrao_lotacao_unique" on "padrao_treinamento_lotacao" ("padrao_treinamento_id", "lotacao_key");
create unique index "padroes_treinamento_padroes_treinamento_empresa_slug_unique" on "padroes_treinamento" ("empresa_id", "slug");
create unique index "personal_access_tokens_personal_access_tokens_token_unique" on "personal_access_tokens" ("token");
create unique index "quadros_membros_quadros_membros_quadro_user_unique" on "quadros_membros" ("quadro_id", "user_id");
create unique index "resultado_integrados_resultado_integrados_public_id_unique" on "resultado_integrados" ("public_id");
create unique index "usuario_whatsapp_preferencias_usuario_whatsapp_preferencias_user_id_modulo_unique" on "usuario_whatsapp_preferencias" ("user_id", "modulo");
create unique index "vagas_vencimentos_vagas_vencimentos_vaga_id_vencimento_id_unique" on "vagas_vencimentos" ("vaga_id", "vencimento_id");
