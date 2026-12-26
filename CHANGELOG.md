# Changelog

Todas as mudanças notáveis neste projeto serão documentadas neste arquivo.

O formato é baseado em [Keep a Changelog](https://keepachangelog.com/pt-BR/1.0.0/),
e este projeto adere ao [Semantic Versioning](https://semver.org/lang/pt-BR/).

## [Unreleased]

## [2.5.0] - 2026-12-26

### Adicionado

- Comando `mybp:bench-listagens` para medir mediana de tempo, queries, SQL e memória das listagens no MySQL local e comparar snapshots antes/depois. Referencias: `app/Console/Commands/BenchListagensCommand.php`, `app/Support/Bench/`, `docs/BENCH_LISTAGENS.md`, `.cursor/skills/mybp-bench-listagens/SKILL.md`.

### Modificado

- Listagem de Pós-admissão deixa de recarregar a admissão completa e de resolver vaga/município por linha; o payload fica restrito aos campos da tela. Referencias: `app/Http/Controllers/PosAdmissaoController.php`, `app/Services/PosAdmissao/PosAdmissaoListagemPresenter.php`, `tests/Feature/PosAdmissao/PosAdmissaoListagemTest.php`.
- Listagem de Recrutamento (`POST /g/curriculos/recrutamentos/atualizar`) passa a buscar só os campos do card/tabela, sem descrição da vaga nem dados pessoais da exportação. Referencias: `app/Http/Controllers/RecrutamentoController.php`, `app/Services/Recrutamento/RecrutamentoListagemPresenter.php`, `tests/Feature/Recrutamento/RecrutamentoListagemTest.php`.
- Recrutamento passa a filtrar por join da empresa logada (`users.empresa_id` e `vagas_abertas.empresa_id`) na listagem, exportação, KPIs e abertura por id. Referencias: `app/Services/Recrutamento/RecrutamentoCurriculoQuery.php`, `app/Http/Controllers/RecrutamentoController.php`, `tests/Feature/Recrutamento/RecrutamentoListagemTest.php`.
- GET de edição do Recrutamento (`/{id}/editar`) passa a devolver só o contrato do modal Recrutar, sem appends nem cadastro completo de usuário/vaga. Referencias: `app/Services/Recrutamento/RecrutamentoCurriculoQuery.php`, `app/Services/Recrutamento/RecrutamentoEditarPresenter.php`, `app/Http/Controllers/RecrutamentoController.php`, `tests/Feature/Recrutamento/RecrutamentoListagemTest.php`.
- PDF do currículo de Recrutamento e Entrevista passa ao layout formal (cabeçalho, tipografia e rodapé em canvas) e carrega só os campos impressos. Referencias: `app/Services/Recrutamento/RecrutamentoCurriculoPdfService.php`, `app/Services/Recrutamento/RecrutamentoCurriculoQuery.php`, `resources/views/pdf/recrutamento/curriculo.blade.php`, `app/Http/Controllers/RecrutamentoController.php`, `tests/Feature/Recrutamento/RecrutamentoListagemTest.php`.
- Listagem do Processo de Admissão (`POST /g/admissao/atualizar`) passa a devolver só os campos do card/tabela, limita a página a 100 e deixa de serializar a vaga completa nem fotos 3x4 originais. Referencias: `app/Services/Admissao/AdmissaoProcessoListagemPresenter.php`, `app/Services/Admissao/AdmissaoProcessoFiltroQuery.php`, `app/Services/Curriculo/Foto3x4ListagemCache.php`, `tests/Feature/Admissao/AdmissaoProcessoListagemTest.php`.
- GET de edição e PDF da ficha do Processo de Admissão carregam só o contrato do modal e os campos impressos. Referencias: `app/Services/Admissao/AdmissaoProcessoEditPresenter.php`, `app/Services/Admissao/AdmissaoFichaQuery.php`, `app/Http/Controllers/AdmissaoController.php`, `tests/Feature/Admissao/AdmissaoProcessoListagemTest.php`.
- PDF da ficha do Processo de Admissão passa ao layout formal (cabeçalho, tipografia e rodapé em canvas) e embute a foto 3x4 redimensionada para impressão, sem o arquivo original. Referencias: `app/Services/Admissao/AdmissaoFichaPdfService.php`, `app/Services/Admissao/AdmissaoFichaQuery.php`, `resources/views/pdf/admissao/ficha.blade.php`, `app/Services/Curriculo/Foto3x4ListagemCache.php`, `app/Http/Controllers/AdmissaoController.php`, `tests/Feature/Admissao/AdmissaoProcessoListagemTest.php`.
- `GET /g/usuario/autenticado` passa a disparar uma vez por carga de página; telas, mixin e `window.AUTENTICADO` reutilizam o mesmo payload. Referencias: `resources/js/usuarioAutenticado.js`, `resources/js/utils.js`, `resources/js/mixins/Configuracoes.js`, `resources/views/layouts/partials/legacy-scripts.blade.php`, `tests/js/usuarioAutenticado.test.mjs`.
- Listagem de Avaliações agrega `decorarFeedbacks` em lote, limita páginas e fecha `OR` fora de grupo. Referencias: `app/Http/Controllers/AvaliacaoController.php`, `app/Support/PaginacaoListagem.php`, `tests/Feature/Avaliacoes/DecorarFeedbacksLoteTest.php`.

### Corrigido

- Foto 3x4 da listagem do Processo, Histórico e Carteira/Etiquetas volta a aparecer após Buscar ou atualizar quando a miniatura já está em cache ou em data URL. Referencias: `resources/js/utils/foto3x4Thumb.js`, `resources/js/g/admissao/processo/app.js`, `resources/views/g/admissao/processo/index.blade.php`, `resources/js/components/admissao/historico/Historico.vue`, `resources/js/components/treinamentos-carteira-etiquetas/TreinamentosCarteiraEtiquetas.vue`, `tests/js/foto3x4Thumb.test.mjs`.
- Recrutamento: o update passa a exigir no backend os mesmos campos obrigatórios do modal, e o toast genérico deixa de cobrir a mensagem 400 já exibida pelo interceptor. Referencias: `app/Http/Requests/Recrutamento/UpdateRecrutamentoRequest.php`, `resources/js/g/curriculos/recrutamento/app.js`, `resources/js/utils/mensagemErroValidacao.js`, `tests/Unit/Http/Requests/UpdateRecrutamentoRequestTest.php`.
- Combos Sim/Não (`MybpBoolCombobox`) deixam de aparecer como Sim quando o valor ainda está vazio; no recrutamento, Interesse/WhatsApp voltam a respeitar o modelo e Entrevista/Local reaparecem após Interesse = Sim. Referencias: `resources/js/components/ui/MybpBoolCombobox.vue`, `tests/js/mybpBoolCombobox.test.mjs`.
- Busca de documentos legais (contrato, empresa e SSMA) deixa de consultar colunas inexistentes e filtra pelo JSON/contrato da empresa logada. Referencias: `app/Support/DocumentosLegaisBusca.php`, `app/Http/Controllers/DocumentosLegaisContratoController.php`, `tests/Feature/DocumentosLegaisBuscaTest.php`.
- `GET /g/cloud` redireciona para um Cloud autorizado da empresa em vez de renderizar a view sem `$cloud`. Referencias: `app/Http/Controllers/CloudController.php`, `tests/Feature/Cloud/CloudIndexRedirectTest.php`.

### Security

- Recrutamento deixa de abrir por id currículo da empresa logada em vaga de outra empresa, ou currículo de outra empresa em vaga local. Referencias: `app/Services/Recrutamento/RecrutamentoCurriculoQuery.php`, `app/Http/Controllers/RecrutamentoController.php`, `tests/Feature/Recrutamento/RecrutamentoListagemTest.php`.
- Processo de Admissão exige `admissao_processo` nas rotas de listagem, edição, exportação, PDF, CPF e colunas; listagem, edição, PDF, busca de CPF e anexos ficam restritos à empresa logada. Token de PDF inválido responde 404. Referencias: `routes/web.php`, `app/Http/Controllers/AdmissaoController.php`, `app/Services/Admissao/FotocurriculoAnexoAcesso.php`, `app/Services/Admissao/AdmissaoCpfLookupService.php`, `tests/Feature/Admissao/AdmissaoProcessoListagemTest.php`.
- GET de edição do Recrutamento deixa de serializar `login`, `device_token` e o cadastro completo de quem marcou o currículo como lido. Referencias: `app/Services/Recrutamento/RecrutamentoEditarPresenter.php`, `tests/Feature/Recrutamento/RecrutamentoListagemTest.php`.
- Isolamento por empresa reforçado em histórico, férias, certificados, pareceres, pós-admissão, medidas administrativas e route binding de models sem `TenantTrait`. `admissoes` continua sem `empresa_id`; o tenant vem de `feedback_curriculos`. Referencias: `app/Models/Admissao.php`, `app/Http/Controllers/HistoricoController.php`, `app/Http/Controllers/CertificadoController.php`, `tests/Feature/Security/LoteDoisTenantTest.php`.
- Usuários e grupos de permissão passam a respeitar a empresa logada no cadastro, edição e listagem. Referencias: `app/Http/Controllers/UserController.php`, `app/Http/Controllers/PapeisController.php`, `app/Http/Requests/Cadastros/Concerns/RegrasUsuarioEmpresa.php`, `tests/Feature/Security/UsuarioPapelTenantTest.php`.
- Anexos, pareceres, prova, filiais, assinatura digital e anexos de evento passam a validar a empresa do usuário autenticado. Referencias: `app/Http/Controllers/FilialController.php`, `app/Services/AssinaturaDigital/AssinaturaDigitalService.php`, `app/Http/Controllers/TreinamentoEventoController.php`, `tests/Feature/Security/LoteDoisTenantTest.php`.
- Buscas LIKE passam a escapar curingas e a agrupar `OR` para não anular filtros de empresa/ativo. Referencias: `app/Support/BuscaLike.php`, `app/Http/Controllers/AutoCompletesController.php`.

## [2.4.0] - 2026-12-24

### Adicionado

- Motor de renderização de PDFs grandes em partes (`GeradorPdfEmPartes`, `MescladorPdf`, `ArmazenamentoExportacaoPdf`, `LinhasAgrupadasPdf`) e rodapé institucional inteligente desenhado no canvas apenas na última página (`RodapeDocumentoPdf`), mantendo pico de memória baixo e constante sem sobrepor conteúdo. Referencias: `app/Support/Pdf/GeradorPdfEmPartes.php`, `app/Support/Pdf/RodapeDocumentoPdf.php`, `app/Support/Pdf/MescladorPdf.php`, `app/Support/Pdf/ArmazenamentoExportacaoPdf.php`, `app/Support/Pdf/LinhasAgrupadasPdf.php`, `tests/Unit/Support/Pdf/GeradorPdfEmPartesTest.php`.
- Job dedicado `JobExportaCihPdf` (com `ShouldBeUnique`, consulta em lotes via `CihRelatorioPdfLinhas` e registro de habilidades na fila via `RegistradorHabilidades`) para exportação de CIH em PDF sem estourar memória. Referencias: `app/Jobs/Admissao/Apontamento/Cih/JobExportaCihPdf.php`, `app/Services/Cih/CihRelatorioPdfLinhas.php`, `app/Services/Cih/CihRelatorioPdfGerador.php`, `app/Support/Autorizacao/RegistradorHabilidades.php`, `tests/Unit/Services/Cih/CihRelatorioPdfLinhasTest.php`, `tests/Unit/Services/Cih/CihRelatorioPdfGeradorTest.php`.
- Regra de dias úteis e feriados nacionais/móveis brasileiros (Carnaval, Quarta de Cinzas, Corpus Christi) aplicada às mensagens de encaminhamento de exame por e-mail e WhatsApp. Referencias: `app/Domain/Calendario/DiaUtilBrasilService.php`, `resources/views/emails/controle_exames/encaminhamento_exame.blade.php`, `tests/Unit/Domain/Calendario/DiaUtilBrasilServiceTest.php`, `tests/Unit/Mail/EncaminhamentoExameMailTest.php`.
- Habilidades automáticas por tipo de usuário (Gestor, Suporte, Administrador) e sincronização de e-mail entre login do usuário e currículo. Referencias: `tests/Unit/Models/UserHabilidadesAutomaticasTest.php`, `tests/Unit/Models/UserCurriculoEmailSyncTest.php`.

### Modificado

- Relatórios grandes em PDF — CIH, Aniversariantes, Centro de Custo, Efetivo, Folha de Ponto Manual e Relatório Sintético de Ponto — migrados para renderização em partes com memória constante e rodapé na última página. Referencias: `app/Jobs/JobExportaPdf.php`, `app/Jobs/controle_ponto/JobExportaPontoManualPdf.php`, `app/Http/Controllers/AniversariantesController.php`, `app/Http/Controllers/Relatorios/CentroDeCustoController.php`, `app/Http/Controllers/Relatorios/EfetivoController.php`, `app/Http/Controllers/FolhaDePontoController.php`, `resources/views/layouts/rodapePdfJob.blade.php`.

### Corrigido

- Relatório PDF de CIH não corta mais colunas à direita, não duplica cabeçalho de tabela no meio da página e trata logo ausente no S3 sem falhar o job. Referencias: `resources/views/pdf/admissao/apontamento/cih.blade.php`, `resources/views/layouts/cabecalioEmpresaJob.blade.php`.
- Relatório PDF de Efetivo passa a usar a view própria (`efetivo.blade.php`) e título correto na notificação; Folha de Ponto Manual remove página em branco final, elimina N+1 de feriados e filtra feriados explicitamente por `empresa_id`. Referencias: `app/Http/Controllers/Relatorios/EfetivoController.php`, `resources/views/pdf/relatorio/efetivo/efetivo.blade.php`, `app/Jobs/controle_ponto/JobExportaPontoManualPdf.php`, `resources/views/pdf/controle-ponto/ponto-manual/manual.blade.php`.

### Security

- Bloqueada a edição do campo de e-mail/login na barra superior e no perfil do usuário; payload da fila de Centro de Custo e Efetivo reduzido para não trafegar dados sensíveis de currículo (CPF, RG, endereço). Referencias: `resources/js/components/layout/BarraTop.vue`, `resources/js/components/perfil/Perfil.vue`, `tests/Feature/Security/PerfilUsuarioSegurancaTest.php`, `app/Http/Controllers/Relatorios/CentroDeCustoController.php`, `app/Http/Controllers/Relatorios/EfetivoController.php`.

## [2.3.1] - 2026-12-14

### Corrigido

- Endereço da empresa nos documentos de admissão não duplica mais o logradouro quando o complemento já traz a mesma rua (caso RR Coimbra). Referencias: `app/Support/EnderecoCompleto.php`, `app/Models/Cliente.php`, `app/Models/ClienteFilial.php`, `app/Domain/Whatsapp/Services/WhatsappConfigService.php`, `tests/Unit/Support/EnderecoCompletoTest.php`.
- Cache `getEmpresa_{id}` é invalidado ao alterar razão social, CNPJ ou endereço do cliente. Referencias: `app/Models/Cliente.php`.

## [2.3.0] - 2026-12-13

### Adicionado

- Dossiê Iluminar (empresa `57861`): modelos de Aditivo ao Contrato Individual de Trabalho – Regime 5x2 para ILs Campo (07h) e ISE (08h), com PDF formal DomPDF e seeder por empresa. Referencias: `database/seeders/DossieTipoIluminarAditivosJornadaSeeder.php`, `resources/views/pdf/historico/dossie/aditivoilscampo.blade.php`, `resources/views/pdf/historico/dossie/aditivoise.blade.php`, `resources/views/pdf/historico/dossie/partials/aditivo_jornada_5x2.blade.php`, `app/Services/Dossie/DossiePdfService.php`.

### Security

- Download de modelo do dossiê valida empresa do usuário autenticado e disponibilidade do `tipo_modelo` para o tenant do colaborador. Referencias: `app/Http/Controllers/DossieController.php`.
- Hardening do dossiê: guard explícito de `empresa_id` em `show`/`store`, ownership de anexos (uploader/pivot), middleware `can:admissao_historico_aba_dossie`, modelos Iluminar reservados por apelido e resposta de erro sem disclosure. Referencias: `app/Http/Controllers/DossieController.php`, `routes/web.php`, `app/Services/Dossie/DossiePdfService.php`, `app/Services/Dossie/DossieTipoCadastroService.php`.

## [2.2.0] - 2026-11-26

### Adicionado

- Central Configurações › Notificações: grupos por tipo/escopo, destinatários, soft delete, liberação por empresa e habilidade `configuracao_notificacoes`. Referencias: `app/Http/Controllers/NotificacaoConfigController.php`, `app/Services/Notificacao/`, `resources/js/components/configuracoes/notificacoes/NotificacoesConfig.vue`, `database/migrations/2026_11_26_201242_create_notificacao_central_tables.php`, PR #69.
- Motor `NotificacaoEngine` / `NotificacaoDestinatarioResolver` integrado ao `RHHelper` e aos jobs de e-mail de movimentação/requisição de vaga. Referencias: `app/Services/Notificacao/NotificacaoEngine.php`, `app/Helpers/RHHelper.php`, `app/Jobs/Concerns/EnviaMailComBcc.php`.
- Comando `mybp:notificacoes-liberar` para liberar a tela e criar/atualizar o grupo RH da empresa. Referencias: `app/Console/Commands/LiberarNotificacoesEmpresaCommand.php`, `app/Services/Notificacao/LiberarNotificacaoEmpresaService.php`.
- Componente `MybpAprovacaoDecisao` para decisão Aprovar/Reprovar no modal de movimentação. Referencias: `resources/js/components/ui/MybpAprovacaoDecisao.vue`, `resources/sass/_mybp-aprovacao-decisao.scss`.
- `LocalMailRedirect` para preservar To/Cc/Bcc no Mailpit em ambiente local. Referencias: `app/Support/Mail/LocalMailRedirect.php`, `config/mail.php`.

### Modificado

- `laravel/framework` atualizado de `v12.73.0` para `v12.74.0`. Referencias: `composer.lock`, PR #69.
- Modais de aprovação de Admissão, Demissão, Férias, Valor Extra, Mudança de Cargo, Intermitente→Fixo e Transferência alinhados ao padrão Aprovar/Reprovar (sem combobox de status). Referencias: `resources/js/components/planejamento/movimentacao/Solicitacao*.vue`, PR #69.
- Jobs de notificação de movimentação passam a enviar 1º destinatário em To e demais em BCC. Referencias: `app/Jobs/Concerns/EnviaMailComBcc.php`, `app/Jobs/Movimentacao/*/JobNotificacaoRecursiva.php`.
- E-mail de aprovação de mudança de cargo exibe apenas alterações relevantes. Referencias: `resources/views/.../mudanca_cargo/notificacao-aprovacao.blade.php`.
- Mapeamento de edição de férias com `colaborador_id` alinhado ao fluxo de feedback. Referencias: `app/Services/Ferias/FeriasPrevistaEditPayloadMapper.php`, `app/Http/Controllers/FeriasPrevistaController.php`.
- UX de listagem/modal (cabeçalho de card, filtros, tooltip no combobox) e documentação do padrão cardlist. Referencias: `resources/sass/_mybp-listagem-ui.scss`, `resources/sass/_mybp-modal-form.scss`, `docs/PADRAO_UX_LISTAGEM_CADASTROS.md`, `.cursor/skills/mybp-front-cardlist/SKILL.md`.

### Corrigido

- Em local com Mailpit (`host.docker.internal`), `Mail::alwaysTo` não mascara mais To/BCC reais. Referencias: `app/Support/Mail/LocalMailRedirect.php`, `app/Providers/AppServiceProvider.php`.

## [2.1.0] - 2026-11-25

### Adicionado

- Middleware `SecureHeaders` nas respostas web. Referencias: `app/Http/Middleware/SecureHeaders.php`, `bootstrap/app.php`.
- FormRequests multi-tenant em massa (admin, admissão, movimentação, documentos, treinamentos e demais módulos) com `ValidatesTenantOwned`. Referencias: `app/Http/Requests/`, `app/Http/Requests/Concerns/ValidatesTenantOwned.php`.
- Helper `ExportDateBr` para exportações com data no padrão brasileiro sem horário. Referencias: `app/Support/ExportDateBr.php`, `app/Services/Cih/CihExportFormatter.php`.
- Serviços de domínio de admissão (store/update, listagem, CPF, importação, export dispatcher). Referencias: `app/Services/Admissao/`.
- Testes unitários/feature e E2E de regressão da plataforma. Referencias: `tests/Unit/`, `tests/Feature/`, `tests/e2e/regressao/`.

### Modificado

- Runtime Docker alinhado à produção: nginx escuta porta **80**, `EXPOSE 80`, `setcap` para bind rootless, compose `8000:80`. Referencias: `Dockerfile`, `.deploy/nginx/default.conf`, `docker-compose.yml`, `.deploy/task-definition.prod.example.json`.
- Horizon em produção com menos processos e PHP/opcache mais enxuto. Referencias: `config/horizon.php`, `.deploy/php/php.ini-production`.
- Exportação de admissões em CSV streaming (sem PhpSpreadsheet em memória alta). Referencias: `app/Jobs/JobExportaAdmissoes.php`, `app/Services/Admissao/AdmissaoExportDispatcher.php`.
- Jobs/commands de exportação/importação com teto de memória 256M e timeout de job explícito. Referencias: `app/Jobs/`, `app/Console/Commands/ImportaTreinamento.php`.
- Download de exportações força `Content-Disposition: attachment`. Referencias: `app/Http/Controllers/HomeController.php`, `resources/js/components/layout/BarraTop.vue`.
- Nginx libera `PUT`/`PATCH`/`DELETE` (ex.: simular usuário). Referencias: `.deploy/nginx/default.conf`.

### Corrigido

- Broadcast com `BROADCAST_CONNECTION` vazio no FPM (`clear_env`) não derruba mais a aplicação. Referencias: `config/broadcasting.php`.
- Isolamento multi-tenant em `ScopeClientesEmpresa` (fail-closed / contrato). Referencias: `app/Scopes/ScopeClientesEmpresa.php`, `app/Tenant/Scopes/ScopeClientesEmpresa.php`.
- Datas de exportação CIH/mudança de cargo sem horário indesejado. Referencias: `app/Support/ExportDateBr.php`, `app/Services/MudancaCargo/MudancaCargoExportFormatter.php`.
- `nginx.pid` root no build impedindo start rootless. Referencias: `Dockerfile`, `.deploy/scripts/start-phpnginx`.

### Security

- Hardening FPM (`clear_env` + whitelist) e headers de segurança. Referencias: `.deploy/php/fpm-pool.d/zz-mybp-fpm-harden.conf`, `app/Http/Middleware/SecureHeaders.php`.
- Recaptcha fail-closed e reforço de regras de tenant. Referencias: `app/Rules/Recaptcha.php`, `tests/Unit/Rules/RecaptchaFailClosedTest.php`.

## [2.0.4] - 2026-04-01

### Adicionado

- **Avaliacao de Desempenho - notificacoes e rastreabilidade**
    - Nova infraestrutura de notificacoes de avaliacao via fila (`Job`) para proxima etapa, lembrete manual e lembrete por prazo.
    - Novo command `mybp:avaliacao-pendencias` com suporte a D-3, D-2, D-1 e no dia do vencimento.
    - Nova tabela `avaliacoes_notificacoes` para rastrear canal, modo de disparo, tipo, status, payload, erro e data de envio.
    - Novo command `mybp:encerrar-avaliacoes-vencidas` para encerrar automaticamente avaliacoes abertas cujo prazo ja passou.

### Modificado

- **Avaliacao de Desempenho - nova experiencia por colaborador**
    - Tela `Minhas Avaliações` reorganizada por colaborador, com fluxo horizontal compacto, percentual de conclusao, destaque da etapa atual, visualizacao contextual por permissao e ordenacao priorizando o colaborador logado.
    - `PDI` passou a ser tratado como etapa extra de `Plano de ação`, fora do fluxo obrigatorio da avaliacao.
    - Filtro `Fluxo da avaliação` passou a refletir o passo a passo do fluxo e substituiu o uso do filtro de status na tela.
    - Filtros `Avaliador`, `Colaborador`, `Como` e `Fluxo da avaliação` passaram a ser processados no backend.
    - Usuarios sem RH passaram a ver apenas sua etapa no fluxo; colaborador autenticado vendo a propria avaliacao continua vendo o fluxo completo.

- **Avaliacao de Desempenho - acoes e permissoes**
    - Regras dos botoes do novo layout foram realinhadas com a listagem anterior, incluindo `Avaliar`, `Visualizar`, `Plano de ação (PDI)`, `Acompanhar PDI` e `Imprimir`.
    - Botao `Visualizar sua avaliação` adicionado para o usuario que ja concluiu sua etapa e nao possui privilegio de RH.
    - Botoes do card e das etapas foram padronizados com o estilo de `Atualizar lista` e ganharam icones.

- **Avaliacao de Desempenho - e-mails**
    - E-mail de notificacao reformulado com texto mais formal, bloco de destaque para dados principais e tratamento especifico para autoavaliacao.
    - Removida a informacao de quem enviou o lembrete manual no corpo do e-mail.

### Corrigido

- **Avaliacao de Desempenho - regras e estados do fluxo**
    - Fluxo concluido passou a considerar apenas as etapas obrigatorias da avaliacao; `PDI` nao entra no calculo do `100% concluído`.
    - Ajustadas regras visuais do card concluido para nao exibir proxima etapa nem prazo final quando o fluxo ja terminou.
    - Corrigidas permissoes para impedir exibicao do botao `Avaliar` em etapas nao acionaveis para o usuario.
    - Corrigido o icone do ultimo passo concluido para exibir `check` corretamente.
    - Corrigido `mybp:avaliacao-pendencias` para interpretar datas brasileiras e comparar corretamente a diferenca de dias no lembrete por prazo.

## [2.0.3] - 2026-03-12

### Corrigido

- **Solicitação de transferência – botão Salvar RH**
    - Botão "Salvar RH" deixava de aparecer ao abrir aprovação pelo RH; condição de exibição passou a usar `!form.user_rh_id` em vez de `!form.resposta_rh`, alinhado ao critério do dropdown.

### Modificado

- **Solicitação de transferência – Vue 3 e UX**
    - Componente `SolicitacaoTransferencia.vue` migrado para Vue 3 Composition API (`defineComponent` + `setup`), chamadas axios em async/await com try/catch/finally, constantes e funções reutilizáveis (Clean Code).
    - Autocomplete de colaboradores (`AutoCompletesController::colaboradores`): resposta passa a incluir `curriculo_id` e `centro_custo_id` na raiz do item para uso no frontend.

- **Solicitação de transferência – Centro de Custo Origem**
    - Ao solicitar nova transferência, ao selecionar o colaborador o campo "Centro de Custo Origem" é preenchido automaticamente com o centro de custo atual do colaborador (quando possuir).
    - Campo "Centro de Custo Origem" inicia desabilitado e só é habilitado quando o colaborador selecionado não possui centro de custo, para o usuário escolher manualmente.

## [2.0.2] - 2026-03-11

### Adicionado

- **Importação de admissões em planilha**
    - Comando `php artisan admissao:importar` para processar planilha Excel/XLSX de admissões em fila.
    - Comando `php artisan admissao:planilha-exemplo` para gerar planilha de exemplo.
    - Job `ImportacaoAdmissaoJob`: processamento assíncrono; envio de e-mail ao concluir (`ImportacaoConcluidaMail`).
    - Serviços de importação: `LeitorPlanilhaAdmissao`, `ValidadorLinhaPlanilhaAdmissao`, `MapperLinhaPlanilhaParaPayload`, `ResolvedorVagaAreaCentroCusto`, `PersistidorAdmissaoImportada`.
    - Tela e componente Vue para upload e acompanhamento da importação (`/g/admissao/import`).
    - Documentação em `docs/importacao/IMPORTACAO_ADMISSOES.md` e guia em PDF.
    - Traduções em `lang/pt_BR/importacao_admissao.php`.

- **Script SQL – centro de custo para CIH**
    - Script `docs/scripts/popular_centro_custo_cih_empresa_40568.sql`: preenche `centro_custo_id` em CIHs da empresa 40568 a partir do centro de custo da admissão dos colaboradores vinculados; inclui opção para espelhar CIH → admissão.

## [2.0.1] - 2026-03-11

### Corrigido

- **PDFs de entrevista – variável indefinida e exibição de escolaridade**
    - Views de ficha PDF (Parecer RH, Parecer Rota, Entrevista Técnica, Teste Prático): substituído uso de `$item` por `$dados` na linha de Contato (`Curriculo::getTelPrincipal`), pois `$item` só existe dentro de loops e o controller envia apenas `$dados`.
    - Escolaridade em todas as fichas de entrevista (parecer_rh, parecer_rota, teste_pratico, entrevista_tecnica, entrevista_rh): corrigida interpolação em PHP que exibia o objeto Curriculo em JSON em vez do curso; passou a usar concatenação para exibir apenas "Tipo (curso)", ex.: "Pós Graduação (GESTÃO DE PESSOAS)".

## [2.0.0] - 2026-03-10

### Modificado

- **Frontend Vue 3 e documentação**
    - Stack do projeto utiliza Vue 3 + Laravel Mix; documentação de conformidade Vue 3 e plano de migração gradual para Composition API + Services em `docs/` (ex.: `ANALISE_VUE3_CONFORMIDADE.md`, `PLANO_MIGRACAO_COMPOSITION_API_SERVICES.md`, agente `agents/migracao-frontend/README.md`).

### Corrigido

- **Exportação de recrutamento – erro de foreign key em histórico**
    - Ação "exportado" em `recrutamento_historicos` era registrada com `curriculo_id = 0`, violando a FK para `curriculos`.
    - Migration `make_curriculo_id_nullable_in_recrutamento_historicos_table`: coluna `curriculo_id` em `recrutamento_historicos` passou a aceitar `NULL`.
    - Model `RecrutamentoHistorico`: `registrar()` aceita `?int $curriculoId`; `gerarDescricao()` trata `curriculo_id` nulo (ex.: "Exportação em massa realizada por {usuário}" ou descrição armazenada).
    - `RecrutamentoController::export()` passa a chamar `RecrutamentoHistorico::registrar(null, ...)` em vez de `registrar(0, ...)`.

## [1.3.0] - 2026-03-02

### Adicionado

- **Treinamento – Segmento e Padrão de Treinamento**
    - Filtro por segmento no relatório de vencimento (frontend + backend)
    - Campo "Padrão de treinamento" no formulário de Treinamentos (seleção de segmento)
    - Endpoint `POST /g/treinamento/vencimentos-por-segmento` para atualizar lista de vencimentos por segmento
    - Segmento exibido no relatório e nas notificações de vencimento

- **Configuração por Empresa (Clientes)**
    - Campo `schedule_treinamento_vencimento` em `cliente_configs` para habilitar/desabilitar o schedule
    - Controle no cadastro de clientes para o schedule de Treinamento Vencimento

- **Sistema de Assinatura Digital**
    - Tabelas: `documento_para_assinatura`, `documento_assinatura_signatarios`, `documento_assinatura_eventos`
    - Controllers: `DocumentoAssinaturaController`, `AssinaturaPublicaController`, `VerificacaoAssinaturaController`
    - Jobs: `JobEnvioCodigoVerificacaoAssinatura`, `JobEnvioDocumentoAssinado`, `JobProcessarEnvioAssinatura`,
      `JobFinalizarDocumentoAssinado`
    - Mails: `CodigoVerificacaoAssinaturaMail`, `DocumentoAssinadoConcluidoMail`, `DocumentoParaAssinaturaMail`
    - Criação de documento de assinatura a partir de PDF existente
    - Campos de consentimento em assinaturas e documentos (migrations)
    - Suporte a apelido na verificação de assinatura digital e rotas atualizadas
    - Views para o fluxo de assinatura: validar CPF, validar código, assinar, concluído, expirado
    - Componentes Vue: `DocumentoAssinatura.vue`, `AcaoAssinaturaDocumento.vue`

- **Cotas e Alertas de Assinatura Digital**
    - Campos em `cliente_configs`: `assinaturas_digital_habilitada`, `assinaturas_mensal`, `alertas_assinatura`
    - Service `App\Services\AssinaturaDigital\AssinaturaCotaService`: controle de uso de cotas
    - Job `JobEnviarAlertaCotaAssinatura`: verificação e envio de alertas quando X limite
    - Extrato mensal de assinaturas: nova view `extrato-mensal.blade.php`
    - Middleware `VerificaAssinaturaDigitalHabilitada`: verifica se empresa tem assinatura digital ativada

- **Segmento de Treinamento**
    - Nova tabela `segmentos_treinamento`: cadastro de segmentos (ALUMAR, VALE, etc.)
    - Relacionamento `cliente_segmento_treinamento`: vínculo Many-to-Many entre clientes e segmentos
    - Coluna `segmento_treinamento_id` em `admissoes` e `vencimentos`
    - Migration `add_segmento_treinamento_id_to_vencimentos_and_admissoes`
    - Seed `seed_segmento_alumar_e_atribuir_existentes`: cria segmento ALUMAR e atribui a empresa existente

- **Carteira de Treinamento por Segmento**
    - Cabeçalhos e versos específicos por segmento: `cabecalho_carteira_vale.webp`, `verso_carteira_vale.webp`
    - Assinaturas de carteira por segmento: campo `segmento_treinamento_id` em `carteira_assinaturas`
    - Service `CarteiraImagemCache`: cache de imagens em base64 (TTL 30 dias)
    - Resolução de assinatura por segmento no PDF da carteira

- **Admissão Prevista – Filtro por Tipo de Contrato**
    - Novo método para listar tipos de contrato no frontend
    - Normalização de valores `tipo_contrato` no controller
    - `AdmissoesPrevistaFilterApplier`: suporte a filtragem por tipo de contrato

- **Melhorias na Integração com Documentos**
    - Integração de assinatura digital com `CartaOferta`, `DemissaoPrevista`, `Dossie`, `Contrato`, `Historico`
    - Marcação d'água em PDFs assinados via `PdfMarcaAssinaturaService`

### Modificado

- **Schedule Treinamento Vencimento**
    - Execução passa a respeitar `cliente_configs.schedule_treinamento_vencimento`
    - Comando agora usa lista de empresas habilitadas (com opção de executar em todas)

- **Relatórios e Exportações de Treinamento**
    - Inclusão da coluna "Padrão de Treinamento" nas planilhas
    - Relatório de vencimento filtra treinamentos por segmento do colaborador
    - E-mails de vencimento passam a exibir o segmento do colaborador

- **Treinamento – Performance e Payload**
    - Cache dos vencimentos ativos por empresa (com invalidação automática)
    - Eager loads reduzidos e payload da admissão enxugado na listagem
    - Ordenação priorizando admitidos (FeedbackCurriculoFilter)

- **Interfaces (Admin)**
    - Tela de Clientes reorganizada em cards e seções (incluindo bloco de Rotinas)
    - Tela de Treinamentos com seleção de padrão/segmento e ajustes no layout dos cards

- **Plataforma**
    - Upgrade para Laravel 12 com suporte a broadcasting via Reverb e Pusher

- **Carteira de Treinamento – Estrutura de Arquivos**
    - Componente `AssinaturaCarteira.vue` movido para `resources/js/components/cadastros/treinamentoindustria/`
    - Cadastro de assinatura agora em **Treinamento Indústria** (não mais em Treinamento SGI)

- **Assinatura de Carteira – Resolução por Segmento**
    - `Cliente::CarteiraAssinaturaSesmt()` e `CarteiraAssinaturaGestorRh()` consideram apenas assinaturas padrão (
      `whereNull('segmento_treinamento_id')`)
    - `TreinamentoController::resolverAssinaturaCarteira()` busca primeiro assinatura do segmento, depois a padrão

- **PDF Carteira – Cache de Imagens**
    - Uso de `CarteiraImagemCache` para cache de imagens em base64
    - `cabecalho_img_base64` e `verso_img_base64` no payload com fallback para `asset()`

- **Admissão Prevista – Tipos de Contrato**
    - Validação de `tipo_contrato` expandida para incluir tipos específicos de admissão

### Corrigido

- **Treinamento (Segurança e Consistência)**
    - `edit()` valida empresa do feedback e retorna 404 se não encontrado
    - Atualização de vencimentos passa a remover apenas os itens do segmento corrente

---

## [1.2.2] - 2026-02-24

### Adicionado

- **Carteira de Treinamento – Assinaturas por segmento**
    - Campo `segmento_treinamento_id` na tabela `carteira_assinaturas`: assinaturas podem ser **padrão** (null, todos os
      segmentos) ou **específicas** de um segmento (ALUMAR, VALE, etc.).
    - No PDF da carteira, cada treinamento usa a assinatura do segmento quando existir; caso contrário, a assinatura
      padrão da empresa (SESMT e Gestor/RH).
    - Cadastro de Assinatura Carteira (em Treinamento Indústria): novo campo **Segmento de treinamento** (opcional).
      Listagem exibe coluna Segmento (Padrão ou nome do segmento).
    - Serviço `App\Services\Treinamento\CarteiraImagemCache`: cache de imagens da carteira em base64 (cabeçalho, verso,
      assinaturas) com TTL 30 dias; chaves incluem `filemtime` / `updated_at` para invalidação automática ao atualizar
      arquivos ou anexos.
    - PDF da carteira passa a usar imagens em base64 a partir do cache quando disponível, reduzindo I/O e melhorando
      performance na geração do PDF.

- **Migrations**
    - `add_segmento_treinamento_id_to_carteira_assinaturas_table`: coluna `segmento_treinamento_id` (nullable, FK para
      `segmentos_treinamento`).
    - `add_ordem_to_carteira_assinaturas_anexos_table`: coluna `ordem` na pivot para compatibilidade com
      `updateExistingPivot` no cadastro de assinaturas.

### Modificado

- **Assinatura Carteira – Local no menu**
    - Cadastro de **Assinatura Carteira** deixou de ficar em **Treinamento SGI** e passou a ficar em **Treinamento
      Indústria**: botão e modal no componente `TreinamentoIndustria.vue`; componente `AssinaturaCarteira.vue` movido
      para `resources/js/components/cadastros/treinamentoindustria/`.

- **Carteira de Treinamento – Resolução de assinaturas**
    - `Cliente::CarteiraAssinaturaSesmt()` e `CarteiraAssinaturaGestorRh()` passam a considerar apenas assinaturas \*
      \*padrão\*\* (`whereNull('segmento_treinamento_id')`).
    - `TreinamentoController::resolverAssinaturaCarteira()` passa a buscar primeiro assinatura do segmento e depois a
      padrão da empresa; uso de `CarteiraImagemCache::assinaturaParaArray()` para retorno com base64 em cache.

- **PDF Carteira – Imagens em base64 com cache**
    - Cabeçalho e verso do segmento: preenchimento de `cabecalho_img_base64` e `verso_img_base64` no payload (via
      `CarteiraImagemCache::imagemPublicaParaBase64()`); view `cart_treinamento.blade.php` usa base64 quando presente,
      com fallback para `asset()`.

### Corrigido

- **Cadastro de Assinatura Carteira**
    - Erro _Unknown column 'ordem' in 'field list'_ ao atualizar assinatura: adicionada coluna `ordem` na tabela pivot
      `carteira_assinaturas_anexos` e uso de `ordem` no `attach` de novos anexos.

---

## [1.2.1] - 2026-02-21

### Modificado

- **Demissão Prevista (SolicitacaoDemissao.vue)**
    - Filtro e botões alinhados ao padrão do sistema: fieldset "Filtro" sem `mt-0`, grid com Período (col-3),
      Pesquisar (col-6), Status (col-3), Ordenar (col-3), Exibir (col-2); botões Atualizar (btn-success), Solicitar,
      EXPORTAR EXCEL e Atualizar Status no mesmo padrão de Aprovação Extra Config e Requisição de Vagas.

- **Requisição de Vagas (RequisicaoVaga.vue)**
    - Filtro e botões no mesmo layout da Demissão Prevista: date-range, Pesquisar, Status, Ordenar por em linha única;
      botões Atualizar, Solicitar e EXPORTAR EXCEL com mesma estrutura e estilos.
    - Grid de listagem (cards) no mesmo padrão da Demissão Prevista: card com badge-id, data-info (data da solicitação),
      status-badge (REPROVADO, APROVADO RH, APROVADO [Extra], APROVADO GESTOR, EM ABERTO), botão de ações circular (
      btn-actions-compact), detalhes em detail-item e fluxo de aprovação (Solicitante → Gestor → [Extra] → RH) com
      fluxo-info em coluna e estilos unificados (incl. responsividade).

## [1.2.0] - 2026-02-20

### Adicionado

- **Relatório NPS – Exportação Excel**
    - Job `JobExportaNpsExcel` para exportação em chunks com notificação ao concluir
    - Endpoint `POST /g/relatorios/nps/export` no `NpsController` para disparar a exportação
    - Botão "Exportar Excel" no componente `NpsRelatorio.vue`
    - Arquivo gerado enviado para S3 e link disponível via notificação

- **Módulo NPS – Ciclos e estrutura**
    - Migrations: `nps_perguntas`, `nps_respostas`, `nps_resposta_itens`, `nps_ciclos`
    - Migration `add_nps_ciclo_id_to_nps_respostas` para vínculo de respostas ao ciclo

## [1.1.0] - 2026-02-11

### Adicionado

- Sistema de Aprovação Extra Dinâmica para processos de RH
    - Nova tabela `aprovacao_extra_configs` para configurações personalizadas
    - Suporte para múltiplos tipos de processos (demissão, férias, mudança de cargo, etc.)
    - Campos de aprovação extra em `demissao_previstas` e `ferias_previstas`
    - Controller `AprovacaoExtraConfigController` com CRUD completo
    - Model `AprovacaoExtraConfig` com métodos de validação e permissão
    - Documentação completa em `/docs/README_APROVACAO_EXTRA.md`
    - Exemplos de implementação e componente Vue.js
    - API endpoints para gerenciamento de aprovações

- Relatório de Avaliações
    - Nova funcionalidade para exportação de avaliações completas
    - Documentação em `/docs/EXPORTACAO_AVALIACOES_COMPLETA.md`

- Melhorias no Deploy
    - Implementação de deploy para AWS ECS
    - Scripts de limpeza automática de imagens ECR
    - Solução para duplicação de jobs no ECS
    - Documentação de deploy atualizada em `/docs/README-DEPLOY.md`

- Importações de dados
    - Importação Montisol (setembro/2025)
    - Importação Maxtec (2025)

### Modificado

- **Mudança de Cargo – Aprovação**
    - Retorno de "aprovado por" com dados mínimos (id, nome) e query otimizada no `edit()` e `atualizar()`, alinhado ao
      padrão da Requisição de Vaga.
    - `MudancaCargoController`: eager load restrito no `edit()` (apenas id,nome para GestorAprovacao, RhAprovacao,
      AprovacaoExtra, etc.); `atualizar()` mapeia itens e retorna `toArray()` com `aprovacao_extra_nome`.
    - Frontend (SolicitacaoMudaCargo.vue) exibe `gestor_aprovacao.nome` e `rh_aprovacao.nome` no modal e na listagem.

- **Solicitação de Demissão**
    - Bloco de Filtro alinhado ao padrão da SolicitacaoAdmissao (formatação compacta, botão "Atualizar Status" ativo).

- **CIH (Apontamento)**
    - Filtro de período passou a usar o componente `DateRangeFilter` no lugar do checkbox + datepicker range.
    - Período inicia desligado; ao ativar, preenche automaticamente com primeiro e último dia do mês atual.
    - Busca automática ao ativar o período e ao alterar as datas (com debounce de 150 ms).
    - Sincronização de `periodo` (formato DD/MM/YYYY até DD/MM/YYYY) a partir de `dataInicio`/`dataFim` para
      compatibilidade com o backend.

- Melhorias no sistema de treinamento
    - Ajustes no fluxo de treinamento
    - Documentação atualizada em `MUDANCAS_COMANDO_TREINAMENTO.md`

- Melhorias no fluxo de RH
    - Atualização do fluxo de aprovações
    - Documentação em `/docs/ATUALIZACAO_FLUXO_RH.md`

### Corrigido

- Ajustes na funcionalidade de demissão prevista
- Correções no módulo de recrutamento
- Ajustes no kernel para melhor performance
- Correções nos jobs em background
- Melhorias no sistema de logs

## Versões Anteriores

### Laravel 8.x

- Framework base Laravel 8.12+
- PHP 8.2+
- Suporte a multi-tenancy
- Sistema de autenticação com Sanctum
- Laravel Horizon para gerenciamento de filas
- Websockets com Laravel WebSockets
- Integração com AWS S3
- Exportação e importação com Maatwebsite Excel
- Sistema de logs de atividades com Spatie Activity Log
- Geração de PDFs com DomPDF

### Funcionalidades Principais

- Gestão de RH completa
- Sistema de avaliações
- Gestão de treinamentos
- Controle de férias e demissões
- Gestão de colaboradores
- Sistema de permissões e privilégios
- Relatórios e exportações
- Notificações em tempo real
