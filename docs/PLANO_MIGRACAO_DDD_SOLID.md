# Plano Oficial de Migração para DDD + SOLID + Multi-Tenant Seguro

Este documento formaliza o levantamento arquitetural, os riscos multi-tenant e o cronograma oficial em ondas (*Strangler Fig*) para migração do **MyBPIN** para **DDD + SOLID + Clean Architecture**, com regressão obrigatória em SQLite `:memory:` e cobertura real **≥ 80%** medida pelo PHPUnit.

---

## 1. Raio-X do Sistema (Levantamento Base)

Total de arquivos PHP em `app/`: **1.247**

| Camada Atual | Arquivos | LOC | Observação |
|---|---:|---:|---|
| `app/Http/Controllers` | 199 | 54.565 | Concentra regras de negócio, queries e efeitos colaterais |
| `app/Http/Requests` | 227 | 9.918 | Validações heterogêneas; uso parcial de `ValidatesTenantOwned` |
| `app/Models` | 259 | 37.937 | God Models (`Arquivo` 1.341, `Sistema` 1.256, `Admissao` 1.029) |
| `app/Services` | 174 | 36.688 | Sem interfaces/contratos; acoplamento direto ao Eloquent e `auth()` |
| `app/Jobs` | 143 | 18.481 | Operações assíncronas dependentes de estado global |
| `app/Domain` | 19 | 1.713 | Semente inicial (`Ai`, `Ajuda`, `Support`, `Whatsapp`) |
| `app/Application` | 2 | 687 | Semente inicial (`ResponderDuvidaManual`, `GenerateVagaAbertaDescription`) |
| `app/Infrastructure` | 4 | 355 | Semente inicial (`Ai`, `Ajuda`) |

---

## 2. Riscos Multi-Tenant Mapeados (Zero Vazamento)

O sistema atende múltiplas empresas isoladas por `empresa_id`. O levantamento identificou os seguintes pontos críticos que devem ser tratados estruturalmente durante a migração:

1. **Global Scope implícito (`ScopeEmpresa`):**
   - `83` models utilizam `App\Tenant\Traits\TenantTrait` e `13` ainda utilizam o legado `App\Scopes\ScopeEmpresa`.
   - Quando `app()->runningInConsole()` é verdadeiro e não há `auth()->user()`, o scope **não aplica filtro** (afeta Horizon workers, commands e testes).
   - O scope depende de `$model->hasCast('empresa_id')` e não qualifica o nome da tabela (`tabela.empresa_id`), quebrando joins.
2. **29 models possuem `empresa_id` sem `TenantTrait`/`ScopeEmpresa`:**
   - Ex.: `Arquivo`, `AdmissaoAso`, `CartaOfertaAceite`, `CarteiraTreinamento`, `ClienteFilial`, `DossieTipo`, `Exame`, `ExameRisco`, `GruposChat`, `ItensCloud`, `MensagemChat`, `NpsPergunta`, `NpsResposta`, `RecrutamentoHistorico`, `ResultadoIntegrado`, `SimuladoCandidato`, `User`, entre outros.
3. **129 models sem `empresa_id` (tabelas filhas/pivôs/globais):**
   - Ex.: `Afastamento` depende integralmente da validação de posse sobre o agregado pai (`FeedbackCurriculo`) e seus anexos.
4. **Superfícies de bypass de escopo e sessão global:**
   - `withoutGlobalScope(s)`: **358** ocorrências em **129** arquivos.
   - `DB::table(`: **385** ocorrências em **92** arquivos (bypassa escopo multi-tenant e `SoftDeletes`).
   - `auth()` / `Auth::` em Services (**80** ocorrências em **27** arquivos) e em Jobs (**76** ocorrências em **44** arquivos).
5. **Anexos e downloads secundários:**
   - Endpoints legados de visualização/download que delegam diretamente a `Arquivo::anexoShow`/`anexoDownload` sem verificar vínculo ao agregado do tenant autenticado.

---

## 3. Arquitetura Alvo (DDD + SOLID + Multi-Tenant by Design)

```text
app/
├── Domain/
│   ├── Shared/                 # TenantId VO, TenantContext, TransactionManager, exceções base
│   └── <Contexto>/             # Entities, ValueObjects, Contracts (Repositories/Gateways), Exceptions
├── Application/
│   └── <Contexto>/             # UseCases (SRP, 1 ação por classe) + DTOs readonly
├── Infrastructure/
│   ├── Shared/                 # LaravelTenantContext, DatabaseTransactionManager
│   └── <Contexto>/             # Implementações Eloquent / Query Builder / Storage / Filas
└── Http/
    ├── Controllers/            # Orquestração fina: valida FormRequest, resolve TenantContext, chama UseCase
    └── Requests/               # Validação de entrada + ValidatesTenantOwned
```

### Regras arquiteturais inegociáveis
- **`Domain` puro:** proibido importar `App\Http`, `Illuminate\Http`, `App\Models`, `App\Infrastructure`, `DB::` ou `auth()`/`Auth::` (verificado por `DddLayerBoundariesTest`).
- **`Application` desacoplado:** proibido importar `App\Http`, `App\Models`, `App\Infrastructure` ou `auth()`/`Auth::`. Recebe `TenantId` explicitamente via DTOs/inputs.
- **`Infrastructure` explícito no tenant:** toda consulta multi-tenant filtra explicitamente por `empresa_id = $tenantId->valor()` (qualificado com o nome da tabela em joins) e aplica `whereNull('deleted_at')` quando houver soft delete — garantindo o mesmo isolamento em HTTP, Horizon workers, CLI e testes.
- **Erros seguros:** nunca expor stack trace, `$e->getMessage()`, linha ou nome/PII do usuário em respostas HTTP ou logs de negócio.

---

## 4. Protocolo Obrigatório por Módulo (Regressão + ≥ 80% Cobertura)

Para todo Bounded Context migrado:

1. **Testes de Caracterização (Feature/HTTP):** travam o contrato atual (status codes, estrutura JSON consumida pelo Vue 3, permissões `can:`).
2. **Matriz Multi-Tenant (4 cenários obrigatórios por fluxo):**
   - Tenant A atua sobre recurso do Tenant A → sucesso;
   - Tenant B tenta ler/editar/excluir/anexar ID do Tenant A → bloqueado (`403`/`404`) e dados do Tenant A intactos;
   - Usuário sem autenticação → bloqueado (*fail-closed*);
   - Execução sem sessão HTTP (console/job com `TenantId` explícito) → isola estritamente pelo `TenantId`.
3. **Refatoração DDD + SOLID** mantendo 100% dos testes de caracterização verdes.
4. **Testes Unitários puros (`Domain` + `Application`)** sem banco + **Testes de Integração (`Infrastructure` + `Model`)** em SQLite `:memory:`.
5. **Gates antes de concluir o módulo:**
   - Cobertura real **≥ 80%** medida pelo PHPUnit (`pcov` + `scripts/phpunit-coverage.sh`) sobre todas as classes novas/migradas do módulo;
   - `tests/Unit/Architecture/DddLayerBoundariesTest.php` verde;
   - Regressão verde na suíte existente sem novas quebras.

---

## 5. Cronograma de Execução em Ondas

| Onda | Escopo | Status | Critério de Pronto |
|---|---|---|---|
| **Onda 0 — Fundação** | `Domain/Shared` (`TenantId`, `TenantContext`, `TransactionManager`), `DddLayerBoundariesTest`, `docs/PLANO_MIGRACAO_DDD_SOLID.md`, ferramental `pcov` (`scripts/phpunit-coverage.sh` + `check-coverage-threshold.php`) | **Concluída** | Guardrails DDD verdes + cobertura real operacional |
| **Onda 1 — Piloto (`Afastamento`)** | Migração completa de `Afastamento` (`Domain`, `Application`, `Infrastructure`, `Controller` fino, `Model` com `_br` e `$table`, isolamento de anexos por tenant) | **Concluída** | Matriz multi-tenant + caracterização + ≥ 80% cobertura |
| **Onda 2 — Base Multi-Tenant & Cadastros/Anexos** | Unificação e qualificação do `ScopeEmpresa`, migração dos 11 models legados, guardrail `TenantModelsInventoryTest`, Bounded Context `Anexo` (`Domain`/`Application`/`Infrastructure`) e blindagem de 11 controllers de anexos com `ValidaAcessoAnexoTenant` | **Concluída** | Zero endpoints secundários sem tenant guard + ≥ 80% |
| **Onda 3 — Planejamento & Movimentações** | Bounded Context `Movimentacao` (`Domain`/`Application`/`Infrastructure`), unificação do fluxo de aprovação em lote (`atualizacaoStatus`) e aprovação extra (`aprovarExtra` + consulta de status) via trait `ExecutaAprovacaoMovimentacao` em 5 controllers + `MovimentacaoPayloadGuard` | **Concluída** | Fluxo unificado de aprovação + matriz multi-tenant + ≥ 80% |
| **Onda 4 — Core de RH (Recrutamento → Admissão / CIH)** | Bounded Context `Cih` (`Domain`/`Application`/`Infrastructure`: `LabelTipoCih`, `DecisaoAprovacaoCih`, `TipoCihRepository`, `CihAprovacaoRepository`, `NotificadorAprovacaoCih`, 4 UseCases, bindings em `AppServiceProvider`, refatoração fina de `CihController::aprovar`/`ativaDesativa`/`tipoCihStore`/`tipoCihUpdate` eliminando transaction leak, 500 e PII em logs) | **Concluída** | Onda 4 entregue com **277 testes / 984 assertions** verdes e **99.65%** (851/854 statements; 100.00% no contexto `Cih`) de cobertura PCOV consolidada Ondas 0–4 |
| **Onda 5 — Saúde Ocupacional, Treinamentos & Avaliações (`SaudeOcupacional`)** | Bounded Context `SaudeOcupacional` (`Domain`/`Application`/`Infrastructure`: `PeriodicidadeAso`, `DataExame`, `AnexoResultadoExameRef`, `PeriodicidadeAsoResolver`, `ResultadoExameRepository`, `AnexoResultadoExameGateway`, 3 UseCases, bindings em `AppServiceProvider`, model `Examesesmt` com `$table` e `_br`, refatoração fina de `ControleExameController::getResultado`/`salvaResultado`/`updateResultado` sem mass-assignment/IDOR/PII em logs) | **Concluída** | Onda 5 entregue com **308 testes / 1.149 assertions** verdes e **98.89%** (1.161/1.174 statements; ≥ 90.77% em cada classe de `SaudeOcupacional`) de cobertura PCOV consolidada Ondas 0–5 |
| **Onda 6 — Demais Bounded Contexts (`PontoEletronico`) & CI** | Bounded Context `PontoEletronico` (`Domain`/`Application`/`Infrastructure`: `FotoPontoBase64`, `CoordenadasPonto`, `FotoPontoStorage`, `PontoEletronicoRepository`, 2 UseCases, bindings em `AppServiceProvider`, refatoração fina de `PontoEletronicoController::store`/`showPeriodo`/`fotoShow` fechando IDOR horizontal, transaction leak e reuso do Bounded Context `Anexo`) + Workflow CI `.github/workflows/ci.yml` | **Concluída** | Onda 6 entregue com **319 testes / 1.212 assertions** verdes e **98.90%** (1.346/1.361 statements) de cobertura PCOV consolidada Ondas 0–6 |
| **Onda 7 — Organização dos Soltos & Allowlists Zeradas** | `SafeOutboundUrl` movido para `Domain/Shared/Security`, `ResponderDuvidaManual` movido para `Application/Ajuda/UseCases`, `GenerateVagaAbertaDescription` migrado para Bounded Context `Recrutamento`, `Whatsapp` reorganizado em arquitetura hexagonal (`Domain/Whatsapp/{ValueObjects,Contracts}` + 5 adapters em `Infrastructure/Whatsapp`), `DOMAIN_ALLOWLIST = []` e `APPLICATION_ALLOWLIST = []`, mapa completo dos 45 diretórios soltos de `app/Services/` em `docs/ARQUITETURA_BOUNDED_CONTEXTS.md` | **Concluída** | **416 testes / 1.749 assertions** verdes, **0 resíduos**, **98.52%** (1.464/1.486 statements) de cobertura PCOV consolidada Ondas 0–7 |
| **Onda 8 — Recrutamento (`RequisicaoVaga`)** | Expansão do Bounded Context `Recrutamento`: aprovação em 3 etapas (`GESTOR`, `EXTRA`, `RH`), validação/sanitização de campos customizados, `RequisicaoVagaRepository`, `NotificadorRequisicaoVaga`, 3 UseCases, bindings em `AppServiceProvider`, refatoração fina de `RequisicaoVagaController` sem vazamento de erro/PII | **Concluída** | **423 testes / 1.822 assertions** verdes e **98.61%** (1.634/1.657 statements; 96.30%–100.00% no fluxo novo) de cobertura PCOV consolidada Ondas 0–8 |
| **Onda 9 — Admissão (`CartaOferta`)** | Bounded Context `Admissao` (`Domain`/`Application`/`Infrastructure`): enums `StatusCartaOferta`/`DecisaoRhCartaOferta`, entidade `CartaOfertaSnapshot` com máquina de estados pura, contratos `CartaOfertaRepository`/`CotaAssinaturaCartaOfertaGateway`/`CartaOfertaDespachanteGateway`, 2 UseCases, bindings em `AppServiceProvider`, refatoração fina de `CartaOfertaGerencialController::enviarParaAssinatura`/`responder` sem PII | **Concluída** | **435 testes / 1.891 assertions** verdes e **95.50%** consolidada Ondas 0–9 (**88.48%** no contexto `Admissao` após teste de `notificarPosAceiteRh`) |
| **Onda 10 — Avaliação (`Avaliacao`)** | Bounded Context `Avaliacao` (`Domain`/`Application`/`Infrastructure`): enum `StatusAvaliacao`, VOs `MotivoProrrogacaoAvaliacao`/`DataPrazoAvaliacao`, entidade `AvaliacaoSnapshot`, contrato `AvaliacaoRepository`, 3 UseCases, `EloquentAvaliacaoRepository` com `TenantId` explícito, `lockForUpdate`, whitelist sem `empresa_id` e invalidação de cache, bindings em `AppServiceProvider`, refatoração fina de `AvaliacaoController::store`/`update`/`reabrir`/`historicoProrrogacoes` sem PII/`$e->getMessage()` nos logs | **Concluída** | **465 testes / 2.012 assertions** verdes e **97.88%** (1.939/1.981 statements) consolidada Ondas 0–10 (**100.00%** — 159/159 statements — no contexto `Avaliacao`) |
| **Onda 11 — Assinatura Digital (`AssinaturaDigital`)** | Bounded Context `AssinaturaDigital` (`Domain`/`Application`/`Infrastructure`): enum `StatusDocumentoAssinatura`, VOs `IdentificadorDocumentoAssinatura`/`ConfiguracaoCotaAssinatura`, service `MascaradorEvidenciaAssinatura` (LGPD CPF/IPv4/IPv6), entidade `DocumentoAssinaturaSnapshot`, 3 contratos, 3 UseCases (`CancelarDocumentoAssinaturaUseCase`, `ReenviarEmailDocumentoAssinaturaUseCase`, `SalvarConfiguracaoCotaAssinaturaUseCase`), bloqueio de IDOR cross-tenant de `users`/`papeis` e filtro `deleted_at`, bindings em `AppServiceProvider`, refatoração de `DocumentoAssinaturaController` preservando `__construct` | **Concluída** | **477 testes / 2.116 assertions** verdes e **98.07%** (2.133/2.175 statements) consolidada Ondas 0–11 (**100.00%** — 194/194 statements — no contexto `AssinaturaDigital`) |
| **Onda 12 — Identidade / RBAC (`Identidade`) & Consolidação** | Bounded Context `Identidade` (`Domain`/`Application`/`Infrastructure`): VO `DadosPapel`, entidade `PapelSnapshot`, service `FiltroHabilidadesPermitidas`, contrato `PapelRepository`, 5 UseCases, `EloquentPapelRepository` com `lockForUpdate`, proteção do papel `master`, bloqueio de escalação de privilégio e contagem agregada sem N+1, binding em `AppServiceProvider`, refatoração de `PapeisController` mantendo compatibilidade com `DevTeamSecurityAuditRemediationTest` | **Concluída** | **484 testes / 2.172 assertions** verdes e **98.20%** (2.296/2.338 statements) consolidada Ondas 0–12 (**100.00%** — 163/163 statements — no contexto `Identidade`) |

---

## 6. Resumo Consolidado Final (Ondas 0–12)

- **Bounded Contexts Estruturados (12 contextos + `Shared` + `Ai` + `Ajuda`):** `Shared`, `Afastamento`, `Anexo`, `Movimentacao`, `Cih`, `SaudeOcupacional`, `PontoEletronico`, `Whatsapp`, `Recrutamento` (IA + `RequisicaoVaga`), `Admissao` (`CartaOferta`), `Avaliacao`, `AssinaturaDigital` e `Identidade` (RBAC/Papéis).
- **Suíte PHPUnit Consolidada (SQLite `:memory:` + Arquitetura + Multi-Tenant + Segurança + AI + WhatsApp + Avaliação + Assinatura Digital + Identidade):** `484 tests, 2172 assertions` — **OK (0 erros, 0 falhas)**.
- **Allowlists DDD (`DddLayerBoundariesTest`):** `DOMAIN_ALLOWLIST = []` e `APPLICATION_ALLOWLIST = []` (100% zeradas) + bloqueio de pastas genéricas soltas (`app/Application/UseCases`, `app/Domain/Support`).
- **Cobertura Real PCOV Consolidada (`scripts/phpunit-coverage.sh --min=80`):** `156 tests, 807 assertions` — **98.20% (2296/2338 statements)** distribuídos entre `Shared`, `Afastamento`, `Anexo`, `Movimentacao`, `Cih`, `SaudeOcupacional`, `PontoEletronico`, `Recrutamento`, `Admissao`, `Avaliacao` (100.00%), `AssinaturaDigital` (100.00%), `Identidade` (100.00%) e contratos/VOs de `Whatsapp`.
- **Mapa dos Módulos Remanescentes (backlog evolutivo):** catalogado em [ARQUITETURA_BOUNDED_CONTEXTS.md](ARQUITETURA_BOUNDED_CONTEXTS.md), cobrindo todos os 45 diretórios e o arquivo solto `AvaliacaoNoventaService.php` de `app/Services/`.
- **Automação Contínua:** `.github/workflows/ci.yml` executa os guardrails DDD/Tenant, regressões multi-tenant, testes de segurança e gate PCOV ≥ 80% em todas as Ondas 0–12.
