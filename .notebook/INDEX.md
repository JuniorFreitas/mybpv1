# .notebook
> Project intelligence — read before every mission

Last updated: 2026-12-26

- [foto-3x4-listagem-ready](foto-3x4-listagem-ready.md) — Foto 3x4 some após buscar quando a img já está complete e o @load não dispara | gotcha | foto, listagem, vue, admissao
- [bench-listagens](bench-listagens.md) — mybp:bench-listagens mede mediana/queries/SQL/memória no MySQL local; SQLite não é proxy | perf | bench, listagem, query
- [usuario-autenticado-unico](usuario-autenticado-unico.md) — GET /usuario/autenticado 1x por página; IIFE + Vite reutilizam window.AUTENTICADO | perf | autenticado, frontend, cache
- [mybp-bool-combobox-vazio](mybp-bool-combobox-vazio.md) — Boolean no type do MybpBoolCombobox converte '' em true e marca Sim | gotcha | combobox, recrutamento, vue
- [recrutamento-form-request-modal](recrutamento-form-request-modal.md) — Update de recrutamento valida no Form Request o mesmo contrato do modal | pattern | recrutamento, validacao, form-request
- [recrutamento-listagem-payload](recrutamento-listagem-payload.md) — listagem, editar e PDF do recrutamento só trazem o contrato da tela; tenant por join da empresa logada | perf | recrutamento, query, tenant, pdf
- [admissao-processo-payload](admissao-processo-payload.md) — listagem, editar, PDF formal e anexo 3x4 do processo só com contrato da tela e empresa logada | perf | admissao, processo, query, tenant, pdf

- [portal-vagas-vitrine-exclusoes](portal-vagas-vitrine-exclusoes.md) — Vitrine BFF omite apelidos `_bpservice` e `mybp` | flow | portal, vagas, bff
- [email-candidatura-recrutamento](email-candidatura-recrutamento.md) — Confirmação de candidatura: JobRecrutamento → RecrutamentoMail + layout padrão | flow | email, recrutamento, candidatura

- [remediacao-seguranca-audit](remediacao-seguranca-audit.md) — Inventário findings×rotas ondas 0–4 (BFF portal, ApiToken, XSS, CORS) | security | audit, api, portal

- [controle-exames-reenvio](controle-exames-reenvio.md) — Reenvio e-mail/WhatsApp na aba Encaminhados | flow | exame, encaminhamento, whatsapp
- [mfa-login-web](mfa-login-web.md) — MFA por empresa + período (padrão 30d) via cookie | flow | auth, mfa, login
- [centro-custo-unicidade-lotacao](centro-custo-unicidade-lotacao.md) — Unicidade CC: empresa+label+ativo+lotação (matriz/filial) | domain | centrocusto, validacao
- [cloud-upload-multipart-s3](cloud-upload-multipart-s3.md) — Cloud: &lt;20MB POST; ≥20MB multipart S3/local + IndexedDB F5 | flow | cloud, upload, s3, multipart
- [documentos-legais-busca](documentos-legais-busca.md) — Busca contrato no JSON dados_cadastrais; empresa/SSMA pelo contrato; /g/cloud redireciona ao slug | gotcha | documentos-legais, cloud, tenant
- [importacao-treinamentos-ui](importacao-treinamentos-ui.md) — Tela download Excel tenant + upload→job→mybp:importa-treinamento --path | flow | treinamento, importacao, excel
- [importacao-treinamento-engeko](importacao-treinamento-engeko.md) — XLSX→JSON→mybp:importa-treinamento empresa 103967 | flow | treinamento, importacao, engeko
- [email-plus-addressing](email-plus-addressing.md) — Regex email aceita `+` (plus addressing) | gotcha | email, validacao
- [dados-bancarios-pix-nao-validacao](dados-bancarios-pix-nao-validacao.md) — Tem PIX=Não bloqueava avulsa (banco_conta + sync select) | gotcha | admissao, pix
- [mudanca-cargo-novo-cargo-validacao](mudanca-cargo-novo-cargo-validacao.md) — Validar `nova_vaga_aberta_id` (não `novo_cargo_id`) | gotcha | mudanca-cargo, validacao
- [ferias-status-em-aberto](ferias-status-em-aberto.md) — Abas de movimentação: card e filtro na etapa atual | flow | ferias, filtro, status
- [aniversariante-mensagem](aniversariante-mensagem.md) — Lista só status ADMITIDO; scopeAdmitidos ≠ ADMITIDO | flow | aniversariante, email
- [recrutamentos-filtros-compactos](recrutamentos-filtros-compactos.md) — Recrutamentos: filtros compactos + período ISO | pattern | curriculo, filtro, compactos
- [form-parecer-rh-modal-padrao](form-parecer-rh-modal-padrao.md) — FormParecerRh mybp + combos + MybpBoolCombobox + validarCampos | pattern | entrevista, modal, combobox
- [resultado-integrado-filtros-modal](resultado-integrado-filtros-modal.md) — RI: filtros compactos + modal validação | pattern | entrevista, filtro, modal, combobox
- [admissao-processo-modal-validacao](admissao-processo-modal-validacao.md) — Avulsa/Admitir: seções flat + col-md-4 + combos estáticos + validação | pattern | admissao, modal, combobox
- [dependentes-ferias-modal-padrao](dependentes-ferias-modal-padrao.md) — Dependentes + Férias adquiridas mybp + combos | pattern | admissao, modal, combobox
- [endereco-modal-padrao](endereco-modal-padrao.md) — Endereco mybp + UF combo + ViaCEP denso | pattern | admissao, modal, combobox, endereco
- [telefones-modal-padrao](telefones-modal-padrao.md) — Telefones mybp + combo tipo + validarCampos | pattern | admissao, modal, combobox, telefone
- [form-resultado-integrado-modal-padrao](form-resultado-integrado-modal-padrao.md) — FormResultadoIntegrado mybp + combos + validarCampos | pattern | admissao, entrevista, modal, combobox
- [dados-bancarios-modal-padrao](dados-bancarios-modal-padrao.md) — DadosBancarios: select nativo PIX (sim/nao) + tipo chave; Combobox Teleport quebrava no modal | gotcha | admissao, modal, pix
- [admissao-processo-filtros-compactos](admissao-processo-filtros-compactos.md) — Filtros compactos em Admissão > Processo | pattern | admissao, filtro, compactos
- [cih-modal-padrao-ux](cih-modal-padrao-ux.md) — Modal CIH no padrão mybp-modal-form + ComboboxValidation | pattern | cih, modal, combobox
- [cih-fluxo-padrao-ux](cih-fluxo-padrao-ux.md) — CIH: card detalhe + MybpFluxoAprovacao + filtro status por etapa | pattern | cih, card-detalhe, fluxo, filtro
- [mobilizacao-padrao-ux](mobilizacao-padrao-ux.md) — Relatório mobilização: filtros compactos + cards mybp | pattern | mobilizacao, filtro, card, relatorio
- [requisicao-vaga-padrao-ux](requisicao-vaga-padrao-ux.md) — Filtros/cards/modal Requisição de Vagas no padrão operacional | pattern | requisicao-vaga, filtro, card-detalhe, modal
- [transferencia-lotacao-cnpj](transferencia-lotacao-cnpj.md) — Modal Lotação→CC origem/destino + cards lotação | flow | transferencia, lotacao, cnpj
- [filtro-status-fluxo-aprovacao](filtro-status-fluxo-aprovacao.md) — Pendente/Aprovado/Reprovado por etapa nas movimentações | pattern | filtro, status, aprovacao
- [combobox-validacao-visual](combobox-validacao-visual.md) — Validar ComboboxAutoComplete sem esmagar layout (`exigirCombobox`) | pattern | combobox, validacao, ux
- [admissao-modal-card-padrao-ux](admissao-modal-card-padrao-ux.md) — Modal + cards admissão no padrão Card detalhe / mybp-modal-form | pattern | admissao, modal, card-detalhe
- [demissao-modal-padrao-ux](demissao-modal-padrao-ux.md) — Modal + cards demissão no padrão Card detalhe (`MybpFluxoAprovacao`) | pattern | demissao, modal, card-detalhe
- [card-detalhe-operacional](card-detalhe-operacional.md) — Card detalhe + fluxo (movimentações + Requisição Vagas) | pattern | card, fluxo, ux
- [modal-operacional-mybp](modal-operacional-mybp.md) — Modal mybp-modal-form (movimentações + Requisição Vagas) | pattern | modal, ux
- [cloud-multi-move-drag](cloud-multi-move-drag.md) — Multi-seleção + drag para pasta no Cloud | flow | cloud, drag, move
- [cih-visibilidade-aprovacao](cih-visibilidade-aprovacao.md) — ver_todas ≠ aprovar; ADM override gestor | domain | cih, permissao, habilidades
- [cih-autocomplete-cnpj](cih-autocomplete-cnpj.md) — Autocomplete colaborador filtra por CNPJ/CC do modal | flow | cih, autocomplete, cnpj
- [cih-dba-payload-enxuto](cih-dba-payload-enxuto.md) — Listagem/edit/autocomplete CIH só com colunas necessárias | perf | cih, query, dba
- [cih-export-query-enxuta](cih-export-query-enxuta.md) — Job Excel CIH via CihQueryBuilder::forExport | perf | cih, export, dba
- [cih-filtro-busca-id](cih-filtro-busca-id.md) — Filtro compacto CIH + busca nome/CÓD + combos | flow | cih, filtro, compactos
- [filtro-compacto-operacional](filtro-compacto-operacional.md) — Filtros densos + DateRange blur + Mais filtros animado | pattern | filtro, ux, daterange
- [notificacao-email-optin](notificacao-email-optin.md) — E-mail só com check + ativo; sistema@ não recebe nem envia | flow | email, notificacao, optin
- [relatorio-ferias](relatorio-ferias.md) — Férias: CNPJ/CC + abas Lista/Gráficos via FeriasController::show | flow | ferias, cnpj, graficos
- [relatorio-vencimento-aso](relatorio-vencimento-aso.md) — Regra única tela/Excel/e-mail via AsoVencimentoRelatorioService | flow | aso, vencimento
- [aso-periodicidade-empresa](aso-periodicidade-empresa.md) — Periodicidade ASO por empresa/tipo (anos−1dia), modos e job em cursor | flow | aso, periodicidade
- [relatorio-treinamento-vencimento](relatorio-treinamento-vencimento.md) — Tela/export vs e-mail: Admitidos≠ADMITIDO, períodos e DIAS_ALERTA=45 | gotcha | treinamento, vencimento
- [weekly-report-kanban](weekly-report-kanban.md) — Kanban Trello + tenant empresa_id + Echo | flow | weekly-report, kanban, multitenant
- [contrato-customizado-apelido](contrato-customizado-apelido.md) — Blade dossiê por apelido (contrato + checklist Coimbra) | flow | dossie, contrato, checklist
- [filial-cache-cnpjs](filial-cache-cnpjs.md) — Filial sem CC entra em `lista_cc` + combo CC | gotcha | filial, cache, centrocusto
- [exame-data-realizacao-whatsapp](exame-data-realizacao-whatsapp.md) — Datepicker ≠ payload; DataHora(null)=hoje | gotcha | exame, whatsapp, data
- [schedule-kernel-laravel12](schedule-kernel-laravel12.md) — Kernel schedule morto; usar withSchedule | gotcha | schedule, aniversariante
- [ocorrencia-setor-tag](ocorrencia-setor-tag.md) — Load Setor/Tag + ScopeEmpresa + Vue3 handlers | gotcha | ocorrencia, setor, tag
- [bp-chamados-widget](bp-chamados-widget.md) — Página CHAMADOS no menu + JWT widget | flow | chamados, widget
- [documentos-preadmissao-catalogo](documentos-preadmissao-catalogo.md) — Catálogo pré-admissão por empresa | flow | preadmissao, documentos
- [cadastro-dossie-tipos](cadastro-dossie-tipos.md) — Catálogo dossiê com override por empresa | flow | dossie, cadastro
- [transferencia-gestor-origem-opcional](transferencia-gestor-origem-opcional.md) — Origem opcional; destino aceita substituto se principal inativo | flow | transferencia, gestor, rh
- [transferencia-notificacao-gestor-origem](transferencia-notificacao-gestor-origem.md) — Flags notificar/exigir aprovação gestor origem por empresa | flow | transferencia, notificacao, cliente_config
- [transferencia-destino-mesmo-gestor-autoaprovacao](transferencia-destino-mesmo-gestor-autoaprovacao.md) — Destino sempre independente (fix RN02/RN03) | flow | transferencia, gestor-destino
- [tinymce-selfhost](tinymce-selfhost.md) — Editor rico via public/tinymce, sem Cloud | gotcha | tinymce, frontend
- [fornecedor-pf-cpf](fornecedor-pf-cpf.md) — Cadastro PF + tipos (incl. Parceiro Externo) | flow | fornecedor, cpf
- [importacao-admissoes-flow](importacao-admissoes-flow.md) — Fluxo de importação de admissões | flow | importacao
- [vaga-vagas-abertas-create](vaga-vagas-abertas-create.md) — Criação de vagas abertas | flow | vagas
