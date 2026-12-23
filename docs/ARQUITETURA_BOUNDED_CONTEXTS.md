# Arquitetura de Bounded Contexts — MyBPIN

Mapa oficial de organização arquitetural DDD + SOLID + Clean Architecture do MyBPIN, cobrindo os contextos já padronizados (Ondas 0–12) e o roadmap completo dos 45 diretórios e arquivos soltos remanescentes em `app/Services/`, controllers e models.

---

## 1. Regras Arquiteturais Obrigatórias

1. **Fronteiras de dependência (`tests/Unit/Architecture/DddLayerBoundariesTest.php`):**
   - `app/Domain/**`: **ZERO** imports de `App\Http\*`, `Illuminate\Http\*`, `App\Models\*`, `App\Infrastructure\*`, `DB::`, `auth()`, `Auth::`.
   - `app/Application/**`: **ZERO** imports de `App\Http\*`, `Illuminate\Http\*`, `App\Models\*`, `App\Infrastructure\*`, `auth()`, `Auth::`.
   - `app/Infrastructure/**`: todo `withoutGlobalScopes()` exige filtro explícito de `empresa_id`/`tenantId`.
   - **Proibição de pastas genéricas soltas:** não manter `app/Application/UseCases/` nem `app/Domain/Support/`.
   - **Allowlists zeradas:** `DOMAIN_ALLOWLIST = []` e `APPLICATION_ALLOWLIST = []`.
2. **Isolamento Multi-Tenant:**
   - Sempre passar `TenantId` explicitamente para repositories/gateways (compatível com HTTP, Horizon/Queue, CLI e PHPUnit).
   - Sempre aplicar `whereNull('deleted_at')` em Query Builder para tabelas com soft delete.
   - Nunca logar PII, tokens ou stack traces em mensagens de erro ao usuário.
3. **Critério de Pronto por Onda:**
   - Testes unitários puros (`Domain` + `Application`), integração SQLite `:memory:` (`Infrastructure`) e regressão multi-tenant (`Feature`).
   - Cobertura real PCOV **≥ 80%** medida via `scripts/phpunit-coverage.sh`.

---

## 2. Bounded Contexts Já Padronizados (Ondas 0–12)

| Onda | Bounded Context | Camadas Criadas / Organizadas | Status |
|---|---|---|---|
| **Onda 0** | `Shared` | `app/Domain/Shared/{ValueObjects,Contracts,Exceptions}` e `app/Infrastructure/Shared/*` | **Concluída** |
| **Onda 1** | `Afastamento` | `Domain`, `Application`, `Infrastructure`, `AfastamentoController`, `Afastamento` | **Concluída** |
| **Onda 2** | `Anexo` | `Domain`, `Application`, `Infrastructure`, `ValidaAcessoAnexoTenant` em 11 controllers, `ScopeEmpresa` unificado | **Concluída** |
| **Onda 3** | `Movimentacao` | `Domain`, `Application`, `Infrastructure`, `ExecutaAprovacaoMovimentacao` em 5 controllers | **Concluída** |
| **Onda 4** | `Cih` | `Domain`, `Application`, `Infrastructure`, `CihController` (`aprovar`, `ativaDesativa`, tipos CIH) | **Concluída** |
| **Onda 5** | `SaudeOcupacional` | `Domain`, `Application`, `Infrastructure`, `ControleExameController`, `Examesesmt` | **Concluída** |
| **Onda 6** | `PontoEletronico` | `Domain`, `Application`, `Infrastructure`, `PontoEletronicoController`, workflow CI | **Concluída** |
| **Onda 7** | `Shared/Security`, `Ajuda`, `Recrutamento` (IA), `Whatsapp` | `SafeOutboundUrl` em `Shared/Security`, `ResponderDuvidaManual` em `Application/Ajuda/UseCases`, `GerarDescricaoVagaAbertaUseCase` em `Recrutamento`, `Whatsapp` hexagonal (VOs/Contracts em `Domain`, adapters Eloquent/Cache/Log em `Infrastructure`), allowlists zeradas | **Concluída** |
| **Onda 8** | `Recrutamento` (`RequisicaoVaga`) | Aprovação em 3 etapas (`GESTOR`, `EXTRA`, `RH`), validação/sanitização de campos customizados, `RequisicaoVagaController` fino | **Concluída** |
| **Onda 9** | `Admissao` (`CartaOferta`) | Máquina de estados pura, cota via contrato, `CartaOfertaGerencialController` fino | **Concluída** |
| **Onda 10** | `Avaliacao` | `Domain`/`Application`/`Infrastructure`, `AvaliacaoController` (`store`, `update`, `reabrir`, `historicoProrrogacoes`) sem PII/logs inseguros (100.00% PCOV) | **Concluída** |
| **Onda 11** | `AssinaturaDigital` | `Domain`/`Application`/`Infrastructure`, `MascaradorEvidenciaAssinatura` LGPD, bloqueio IDOR cota/alertas, `DocumentoAssinaturaController` fino (100.00% PCOV) | **Concluída** |
| **Onda 12** | `Identidade` (RBAC / Papéis) | `Domain`/`Application`/`Infrastructure`, teto `master`, bloqueio escalação de privilégio, contagem sem N+1, `PapeisController` fino (100.00% PCOV) | **Concluída** |

*(Além dos contextos acima, `app/Domain/Ai` + `app/Infrastructure/Ai` já operam sob abstrações `LlmClient`/`LlmProxy`.)*

---

## 3. Roadmap dos Demais Módulos e Services Soltos (Ondas 8–12)

Mapeamento integral dos **45 diretórios e arquivo solto (`AvaliacaoNoventaService.php`)** de `app/Services/`, além dos controllers principais e models auditados em `TenantModelsInventoryTest`.

### Onda 8 — Recrutamento, Vagas & Entrevistas (`RequisicaoVaga` concluída ✅)
- **Concluído na Onda 8:** `RequisicaoVagaController` (`store`, `update`, `aprovar`, `aprovarExtra`, `aprovarRh`) migrado para `Domain/Application/Infrastructure/Recrutamento` com aprovação em 3 etapas, campos customizados e zero vazamento de erro/PII.
- **Controllers remanescentes:** `RecrutamentoController`, `VagasAbertasController`, `EntrevistaGestorController`, `ResultadoIntegradoController`, `ParecerRhController`, `ParecerRotaController`, `AutoCompletesController`
- **Services a migrar (`app/Services/`):**
  - `Curriculo/`
  - `Entrevistas/`
  - `RequisicaoVaga/`
  - `Cbo/`
  - `IntegracaoSpa/`
- **Models auditados relacionados:** `ResultadoIntegrado.php`, `RecrutamentoHistorico.php`, `SimuladoCandidato.php`.

### Onda 9 — Pré-Admissão, Carta Oferta, Admissão, Dossiê & Pós-Admissão (`Admissao` / Carta Oferta concluída ✅)
- **Concluído na Onda 9:** Bounded Context `Admissao` (`Domain`/`Application`/`Infrastructure`) com máquina de estados pura de Carta Oferta, validação estrita de decisão do RH, isolamento multi-tenant explícito, cota de assinatura via contrato, e refatoração fina de `CartaOfertaGerencialController::enviarParaAssinatura`/`responder` sem PII em resposta/logs.
- **Controllers remanescentes:** `PreAdmissaoController`, `DocumentosPreAdmissaoController`, `PosAdmissaoController`, `DossieController`, `HistoricoController`, `DemissaoPrevistaController`, `FeriasPrevistaController`, `TransferenciaPrevistaController`, `MudancaCargoController`, `IntermitenteController`, `IntermitenteFixoPrevistaController`, `AdmissoesPrevistaController`
- **Services a migrar (`app/Services/`):**
  - `Preadmissao/`
  - `CartaOferta/`
  - `Admissao/`
  - `AdmissoesPrevista/`
  - `Dossie/`
  - `Historico/`
  - `Demissao/`
  - `DemissaoPrevista/`
  - `FeriasPrevista/`
  - `IntermitenteFixoPrevista/`
  - `MudaCargoPrevista/`
  - `MudancaCargo/`
  - `TransferenciaPrevista/`
  - `ValorExtraPrevista/`
  - `Movimentacao/`
  - `Planejamento/`
  - `Lotacao/`
- **Models auditados relacionados:** `AdmissaoAso.php`, `CartaOfertaAceite.php`, `DocumentosCurriculosAdmissaoEmpresa.php`, `DocumentosCurriculosCatAdmissaoEmpresa.php`, `DossieTipo.php`.

### Onda 10 — Treinamentos, Avaliações & Performance (`Avaliacao` concluída ✅)
- **Concluído na Onda 10:** Bounded Context `Avaliacao` (`Domain`/`Application`/`Infrastructure`: `StatusAvaliacao`, `MotivoProrrogacaoAvaliacao`, `DataPrazoAvaliacao`, `AvaliacaoSnapshot`, `AvaliacaoRepository`, 3 UseCases, `EloquentAvaliacaoRepository` com `lockForUpdate`, whitelist sem `empresa_id` e invalidação de cache `lista_av_grp_ano_*`, bindings em `AppServiceProvider`) e refatoração fina de `AvaliacaoController::store`/`update`/`reabrir`/`historicoProrrogacoes` sem PII/`$e->getMessage()` nos logs.
- **Controllers remanescentes:** `TreinamentoController`, `PadraoTreinamentoController`, `CarteiraTreinamentoController`, `AvaliacaoPublicaController` (e demais ações de `AvaliacaoController`)
- **Services a migrar (`app/Services/`):**
  - `Treinamento/`
  - `Avaliacoes/`
  - `AvaliacaoNoventaService.php` (arquivo solto em `app/Services/`)
  - `ControleExames/` (remanescente: encaminhamento, identificação e restrição demitido)
- **Models auditados relacionados:** `CarteiraTreinamento.php`, `EtiquetaBloqueio.php`, `AvaliacaoNotificacao.php`, `Exame.php`, `ExameRisco.php`.

### Onda 11 — Assinatura Digital, Cloud & Colaboração (`AssinaturaDigital` concluída ✅)
- **Concluído na Onda 11:** Bounded Context `AssinaturaDigital` (`Domain`/`Application`/`Infrastructure`: `StatusDocumentoAssinatura`, `IdentificadorDocumentoAssinatura`, `ConfiguracaoCotaAssinatura`, `MascaradorEvidenciaAssinatura`, `DocumentoAssinaturaSnapshot`, 3 contratos, 3 UseCases, `EloquentDocumentoAssinaturaRepository`, `LaravelDespachanteEmailAssinaturaGateway`, `EloquentConfiguracaoCotaAssinaturaRepository` com bloqueio de IDOR cross-tenant e soft-delete em `users`/`papeis`, bindings em `AppServiceProvider`) e refatoração fina de `DocumentoAssinaturaController::cancelar`/`reenviarEmail`/`salvarConfig` e helpers LGPD.
- **Controllers remanescentes:** `AssinaturaPublicaController`, `CloudController`, `ItensCloudController`, `TarefasController`, `OcorrenciaController`, `DocumentosLegaisContratoController` (e demais ações de `DocumentoAssinaturaController`)
- **Services a migrar (`app/Services/`):**
  - `AssinaturaDigital/`
  - `Cloud/`
  - `BpChamados/`
  - `AcessoPublico/`
  - `Notificacao/`
  - `Aniversariante/`
  - `WeeklyReport/`
  - `Whatsapp/` (`WhatsappUsuarioNotificacaoService` complementar ao Bounded Context `Whatsapp`)
- **Models auditados relacionados:** `AcessoPublicoAuditoria.php`, `AniversarianteWhatsappMensagem.php`, `AssinaturaCotaAlertaEnvio.php`, `GruposChat.php`, `ItensCloud.php`, `MensagemChat.php`, `NpsPergunta.php`, `NpsResposta.php`, `ParabensEnviado.php`.

### Onda 12 — Identidade/RBAC, Clientes, Financeiro, Folha & API v3 (`Identidade` concluída ✅)
- **Concluído na Onda 12:** Bounded Context `Identidade` (`Domain`/`Application`/`Infrastructure`: `DadosPapel`, `PapelSnapshot`, `FiltroHabilidadesPermitidas`, `PapelRepository`, 5 UseCases — `ResolverHabilidadesPapel`, `CriarPapel`, `AtualizarPapel`, `AlternarStatusPapel`, `ExcluirPapel` — e `EloquentPapelRepository` com `lockForUpdate`, proteção do papel `master`, bloqueio de escalação de privilégio e contagem agregada sem N+1), binding em `AppServiceProvider` e refatoração de `PapeisController` mantendo compatibilidade total com `DevTeamSecurityAuditRemediationTest`.
- **Controllers remanescentes:** `UserController`, `ClientesController`, `FluxoCaixaController`, `FolhaManualController`, `FolhaDePontoController`, `ProjetoController`
- **Services a migrar (`app/Services/`):**
  - `Auth/`
  - `ApiExterna/`
  - `CentroCusto/`
  - `Marca/`
  - `Dynamus/`
  - `Zapme/`
  - `Relatorios/`
  - `Log/`
  - `Concerns/` (distribuir por Bounded Context ou `Shared`)
- **Models auditados relacionados:** `EmpresaApiCredencial.php`, `EmpresaDispositivos.php`, `Papel.php`, `User.php`, `Arquivo.php`, `ClienteFilial.php`, `EmpresaWhatsappConfig.php`, `EmpresaWhatsappTemplate.php`.
