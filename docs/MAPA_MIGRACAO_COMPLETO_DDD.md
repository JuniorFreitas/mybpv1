# Mapa Completo de Migração DDD + SOLID — MyBPIN

Inventário completo de Bounded Contexts já padronizados (Ondas 0–13) e de todos os controllers, services (`app/Services/` — 45 diretórios + `AvaliacaoNoventaService.php`) e 30 models auditados em `TenantModelsInventoryTest` que compõem o roadmap de migração contínua do MyBPIN.

---

## 1. Contextos Já Padronizados (Ondas 0–13)

| Onda | Bounded Context | Status | Escopo Padronizado |
|---|---|---|---|
| **Onda 0** | `Shared` | **Concluída** | `TenantId`, `TenantContext`, `TransactionManager`, `LaravelTenantContext`, `DatabaseTransactionManager`, ferramental PCOV |
| **Onda 1** | `Afastamento` | **Concluída** | `AfastamentoController`, `Afastamento`, isolamento de anexos por tenant |
| **Onda 2** | `Anexo` | **Concluída** | `ValidaAcessoAnexoTenant` em 11 controllers, `ScopeEmpresa` qualificado, `TenantModelsInventoryTest` |
| **Onda 3** | `Movimentacao` | **Concluída** | `ExecutaAprovacaoMovimentacao` em 5 controllers, `MovimentacaoPayloadGuard` |
| **Onda 4** | `Cih` | **Concluída** | `CihController` (`aprovar`, `ativaDesativa`, tipos CIH) |
| **Onda 5** | `SaudeOcupacional` | **Concluída** | `ControleExameController` (`getResultado`, `salvaResultado`, `updateResultado`), `Examesesmt` |
| **Onda 6** | `PontoEletronico` | **Concluída** | `PontoEletronicoController` (`store`, `showPeriodo`, `fotoShow`), workflow CI |
| **Onda 7** | `Shared/Security`, `Ajuda`, `Recrutamento` (IA), `Whatsapp` | **Concluída** | `SafeOutboundUrl`, `ResponderDuvidaManual`, `GerarDescricaoVagaAbertaUseCase`, `Whatsapp` hexagonal, allowlists zeradas (`[]`) |
| **Onda 8** | `Recrutamento` (`RequisicaoVaga`) | **Concluída** | `RequisicaoVagaController` (aprovação em 3 etapas, campos customizados) |
| **Onda 9** | `Admissao` (`CartaOferta`) | **Concluída** | `CartaOfertaGerencialController` (`enviarParaAssinatura`, `responder`, máquina de estados) |
| **Onda 10** | `Avaliacao` | **Concluída** | `AvaliacaoController` (`store`, `update`, `reabrir`, `historicoProrrogacoes`) |
| **Onda 11** | `AssinaturaDigital` | **Concluída** | `DocumentoAssinaturaController` (`cancelar`, `reenviarEmail`, `salvarConfig`, mascaramento LGPD) |
| **Onda 12** | `Identidade` (RBAC) | **Concluída** | `PapeisController` (teto `master`, proteção contra escalação de privilégio, contagem sem N+1) |
| **Onda 13** | `Treinamento` (`PadraoTreinamento`) | **Em execução** | `PadraoTreinamentoController` (`store`, `update`, `opcoesFormulario`, `listar`, `habilitadosEmpresa`, `atualizar`) |

*(Além dos contextos acima, `app/Domain/Ai` + `app/Infrastructure/Ai` operam sob contratos `LlmClient`/`LlmProxy`.)*

---

## 2. Roadmap Completo dos Módulos Remanescentes (Ondas 14–18+)

### Onda 13 — `Treinamento` (em andamento)
- **Concluindo agora:** `PadraoTreinamentoController` (`store`, `update`, `listar`, `habilitadosEmpresa`, `opcoesFormulario`, `atualizar`).
- **Controllers remanescentes:**
  - `TreinamentoController` (2.404 linhas — maior controller do sistema)
  - `CarteiraTreinamentoController`
  - `EtiquetaBloqueioController`
  - `TreinamentoEventoController`
  - `TreinamentoIndustriaController`
  - `TreinamentoSgiController`
  - `EmpresaTreinamentoController`
  - `Treinamento/ImportacaoTreinamentoController`
  - `InstrutorController`
  - `CertificadoController`
- **Services (`app/Services/`):**
  - `Treinamento/` (`CarteiraEtiquetaBloqueioLayout`, `CarteiraImagemCache`, `CarteiraMontagem`, `FeedbackCurriculoFilter`, `Importacao/`, `MigrarSegmentosParaPadroesTreinamento`)
- **Models auditados relacionados:** `CarteiraTreinamento.php`, `EtiquetaBloqueio.php`, `ClienteFilial.php`.

### Onda 14 — `Financeiro` (alta criticidade: integridade contábil e IDOR)
- **Controllers:**
  - `FluxoCaixaController` (605 linhas — transaction leaks, IDOR cross-tenant em `LancamentoForma::whereId()->delete()`, `$e->getMessage()` exposto)
  - `LancamentoController`
  - `PlanoContaController`
  - `CategoriaPlanoContaController`
  - `FormaPagamentoController`
- **Riscos priorizados:** isolamento explícito de `Lancamento`, `LancamentoForma` e `PlanoConta` por `TenantId`, cálculo decimal seguro, substituição de `DB::beginTransaction()` manual por `TransactionManager`, remoção de `$e->getMessage()` em respostas HTTP.

### Onda 15 — `Cloud` (alta criticidade: arquivos privados e vazamento PII)
- **Controllers:**
  - `ItensCloudController` (670 linhas — transaction leaks, `$e->getMessage()`, dump PII/Telegram, `Mail::send` síncrono)
  - `CloudController` (667 linhas)
  - `CloudConfiguracaoController`
  - `CloudMultipartUploadController`
  - `StorageS3Controller`
- **Services (`app/Services/`):** `Cloud/` (`CloudMultipartUploadService`).
- **Models auditados relacionados:** `ItensCloud.php` (sem `TenantTrait`).

### Onda 16 — `Colaboracao` & `Engajamento`
- **Controllers:**
  - `NpsController` (374 linhas)
  - `TarefasController` (723 linhas), `ListaTarefaController`, `ChecklistsTarefaController`, `ChecklistsTarefaItemController`, `TarefasComentarioController`
  - `QuadroController`, `QuadroMembroController`
  - `OcorrenciaController` (419 linhas)
  - `ChatController`, `GruposChatController`, `MensagemChatController`
  - `AtaReuniaoController`, `PesquisaClimaController`
  - `NotificacoesController`, `NotificacaoConfigController`
  - `BpChamadosController`, `BpChamadosWidgetTokenController`
  - `AniversariantesController`, `AniversarianteMensagemController`
  - `GaleriaController`, `TestemunhalController`
- **Services (`app/Services/`):**
  - `BpChamados/`, `Notificacao/`, `Aniversariante/`, `WeeklyReport/`, `Whatsapp/` (`WhatsappUsuarioNotificacaoService`).
- **Models auditados relacionados:** `GruposChat.php`, `MensagemChat.php`, `NpsPergunta.php`, `NpsResposta.php`, `AniversarianteWhatsappMensagem.php`, `ParabensEnviado.php`.

### Onda 17 — `Folha`, `Cadastros`, `Clientes` & `ApiExterna`
- **Controllers:**
  - `FolhaManualController` (580 linhas), `FolhaDePontoController` (521 linhas), `ControlePontoController`, `AjusteJornadaController`, `OcorrenciaJornadaController`, `FeriadoController`, `PerimetroController`, `EmpresaEscalaController`
  - `ClientesController` (1.010 linhas), `ClienteLogoSiteController`, `EmpresaConfigController`, `EmpresaDispositivosController`, `EmpresaTemporariaController`, `FilialController`
  - `CentroCustoController`, `DepartamentoController`, `FornecedorController`, `ProjetoController`, `BeneficioController`, `MunicipioController`, `FormularioController`
  - `UserController` (1.041 linhas), `ControleUsuariosController`, `AlterarSenhaController`, `HabilidadesController`, `HorarioAcessoController`, `LogsHistoricoController`, `ManutencaoProgramadaController`, `Auth/*`
  - `DocumentosLegaisContratoController`, `DocumentosLegaisEmpresaController`, `DocumentosLegaisSsmaController`, `FormaContratoDocumentoLegalController`, `ServicoDocumentoLegalController`, `TipoDocumentoLegalController`
  - `Api/Externa/*`, `Api/*`, `PortalVagasBffController`, `PublicoController`, `HomeController`
- **Services (`app/Services/`):**
  - `ApiExterna/` (15 services), `Auth/` (`MfaLoginService`), `CentroCusto/` (4 services), `Marca/`, `Dynamus/`, `Zapme/`, `Relatorios/` (4 services), `Log/` (`LogTelegram`), `AcessoPublico/` (2 services), `Concerns/` (`AppliesApprovalFlowStatusFilter`).
- **Models auditados relacionados:** `EmpresaApiCredencial.php`, `EmpresaDispositivos.php`, `Papel.php`, `User.php`, `Arquivo.php`, `AcessoPublicoAuditoria.php`, `EmpresaWhatsappConfig.php`, `EmpresaWhatsappTemplate.php`.

### Onda 18+ — Expansão dos Contextos Core Já Iniciados
- **`Recrutamento`:** `RecrutamentoController` (1.022 linhas), `VagasAbertasController` (757 linhas), `AutoCompletesController` (787 linhas), `ParecerRhController`, `ParecerRotaController`, `ParecerEntrevistaTecnicaController`, `ParecerTestePraticoController`, `EntrevistaGestorController`, `EntrevistaRhClienteController`, `ResultadoIntegradoController`, `CurriculosSelecionadosController`, `RequisicaoVagaCustomCampoController`, `SimuladoController`, `SimuladoCandidatoController`, `VagaController`, `EtapasController`, `PortariaController`, `MobilizacaoController` + `Services/{Curriculo,Entrevistas,RequisicaoVaga,Cbo,IntegracaoSpa}/` + models `ResultadoIntegrado.php`, `RecrutamentoHistorico.php`, `SimuladoCandidato.php`.
- **`Admissao` / `Movimentacao`:** `AdmissaoController`, `PreAdmissaoController`, `DocumentosPreAdmissaoController`, `DocumentoPreadmissaoController`, `PosAdmissaoController`, `DossieController`, `DossieTipoController`, `HistoricoController`, `FeedbackHistoricoController`, `MedidasAdministrativasController`, `CartaOfertaController`, `CartaOfertaTemplateController`, `CarteiraAssinaturaController`, `DemissaoPrevistaController`, `FeriasPrevistaController`, `TransferenciaPrevistaController`, `MudancaCargoController`, `MudaCargoPrevistaController`, `IntermitenteController`, `IntermitenteFixoPrevistaController`, `AdmissoesPrevistaController`, `ValorExtraPrevistaController`, `PlanejamentoDiarioController`, `PlanejamentoMovimentacaoController`, `MovimentacaoController`, `AprovacaoExtraConfigController`, `GestorAprovacaoConfigController`, `AreaEtiquetasController` + `Services/{Admissao,AdmissoesPrevista,Preadmissao,CartaOferta,Dossie,Historico,Demissao,DemissaoPrevista,FeriasPrevista,IntermitenteFixoPrevista,MudaCargoPrevista,MudancaCargo,TransferenciaPrevista,ValorExtraPrevista,Movimentacao,Planejamento,Lotacao}/` + models `AdmissaoAso.php`, `CartaOfertaAceite.php`, `DocumentosCurriculosAdmissaoEmpresa.php`, `DocumentosCurriculosCatAdmissaoEmpresa.php`, `DossieTipo.php`.
- **`Avaliacao`:** `AvaliacaoPublicaController`, `AvaliacaoTipoController`, `AvaliacaoTopicoController`, `AvaliadorController`, `AvaliadorTipoController`, `AvaliacaoAnualFeedbackController`, `AvaliacaoNoventaFeedbackController`, `AfastamentoFeedbackController`, `FeriasFeedbackController`, `MetasFeedbackController`, `PromocaoFeedbackController`, ações restantes de `AvaliacaoController` + `Services/Avaliacoes/` + `Services/AvaliacaoNoventaService.php` + model `AvaliacaoNotificacao.php`.
- **`AssinaturaDigital`:** `AssinaturaPublicaController`, `VerificacaoAssinaturaController`, ações restantes de `DocumentoAssinaturaController` + `Services/AssinaturaDigital/` + model `AssinaturaCotaAlertaEnvio.php`.
- **`SaudeOcupacional`:** `Clinica/ControleExamesController`, `EmpresaExameController`, `EmpresaExameTipoPeriodicidadeController`, `PcmsoController`, ações restantes de `ControleExameController` + `Services/ControleExames/` + models `Exame.php`, `ExameRisco.php`.
- **`Relatorios/*`:** `AvaliacaoNoventaDiasController`, `CentroDeCustoController`, `EfetivoController`, `FeriasController`, `MedidasAdministrativasController`, `TreinamentoController`, `VencimentoAsosController`.

---

## 3. Padrão Obrigatório Aplicado em Cada Onda

1. **Domain (`app/Domain/<Contexto>/`):** puro (ZERO HTTP, Models, DB, `auth()`). Value Objects imutáveis, Entities/Snapshots, Domain Services, Exceptions semânticas e Contracts.
2. **Application (`app/Application/<Contexto>/`):** DTOs `readonly`, Support/Validators e UseCases SRP (1 ação por classe), recebendo `TenantId` explicitamente e orquestrando `TransactionManager`.
3. **Infrastructure (`app/Infrastructure/<Contexto>/`):** adapters Eloquent/Query Builder/Storage/Queue com `empresa_id = $tenantId->valor()` explícito, `whereNull('deleted_at')` em tabelas soft-delete, `lockForUpdate()` em mutações concorrentes e bindings registrados em `AppServiceProvider`.
4. **Controller fino:** resolve `TenantContext`, valida formato básico, delega ao UseCase, converte exceções de domínio em status HTTP compatíveis com Vue 3, sem `$e->getMessage()` ou PII em logs/respostas.
5. **Verificação obrigatória por onda:**
   - Unitários puros (`Domain` + `Application`), integração SQLite `:memory:` sem `auth()->user()` (`Infrastructure`) e Feature multi-tenant.
   - `DddLayerBoundariesTest`, `WithoutGlobalScopesHeuristicTest`, `TenantModelsInventoryTest`.
   - Cobertura real PCOV **≥ 80%** via `scripts/phpunit-coverage.sh`.
