# Plano de Testes — MyBP Integration Hub

**Base:** PRD §15 (Testes e critérios de liberação)

## 1. Estratégia por Camada

| Camada | Ferramenta | Banco / Dependências | Escopo |
|---|---|---|---|
| Unitários Laravel | PHPUnit 11 | SQLite `:memory:` | HMAC/anti-replay, SSRF allowlist, sanitização de erros/logs, regras de estado, validação de capacidades |
| Feature/Integração Laravel | PHPUnit 11 | SQLite `:memory:` | Fluxo HTTP web + ACL + Tenancy, API interna v3 (`claim`/`batches`/`complete`/`fail`), outbox, scheduler, reconciler, migrations `up`/`down` |
| Unitários & Concorrência Go | `go test -race -cover` | HTTP `httptest` + Mock SSM | Registry, Dispatcher, HMAC client, anti-SSRF dialer, retry/backoff/`Retry-After`, provider simulado, fail-closed `vr_pontomais` |
| E2E Simulado (Go ↔ Laravel Contract) | Testes de contrato Go + PHPUnit | Mock HTTP espelhando OpenAPI v3 | Fluxo completo `SQS event -> claim -> SSM -> provider -> batches -> complete/fail` |
| Frontend Build & Safety | Vite build + `assert:frontend-safe` | Local Node 24 | Compilação Vue 3 sem erros e sem vazamento de env/segredos no bundle |
| SAST / Vuln / Lint | Pint, Larastan, `gofmt`, `go vet`, `govulncheck`, Semgrep, Gitleaks | Docker local | Qualidade estática, vulnerabilidades e detecção de segredos |

## 2. Matriz de Rastreabilidade dos 19 Casos Obrigatórios (PRD §15)

| # | Caso Obrigatório do PRD | Teste Automatizado |
|---|---|---|
| T01 | Dois tenants com credenciais distintas | `IntegrationHubIsolationAndCredentialsTest::test_two_tenants_have_isolated_connections_and_credentials` |
| T02 | Acesso cruzado negado (IDOR) | `IntegrationHubIsolationAndCredentialsTest::test_cross_tenant_access_is_denied_across_all_endpoints` |
| T03 | Integração desabilitada sem enfileiramento | `IntegrationHubOrchestrationTest::test_disabled_connection_does_not_enqueue_scheduled_or_manual_sync` |
| T04 | Mensagem antiga cancelada (`config_version` divergente) | `IntegrationHubWorkerProtocolTest::test_stale_config_version_message_is_cancelled_on_claim` |
| T05 | Função/capacidade desabilitada | `IntegrationHubWorkerProtocolTest::test_disabled_feature_is_rejected_and_cancelled_on_claim` |
| T06 | Reentrega / duplicação (idempotência) | `IntegrationHubWorkerProtocolTest::test_redelivery_of_terminal_execution_does_not_duplicate_effects` |
| T07 | Concorrência (exclusão mútua por conexão) | `IntegrationHubWorkerProtocolTest::test_concurrent_claim_for_same_connection_returns_conflict` |
| T08 | Lease expirada + fencing token rejeitando worker antigo | `IntegrationHubWorkerProtocolTest::test_expired_lease_can_be_reclaimed_and_stale_fencing_token_is_rejected` |
| T09 | Credencial inválida (suspensão de agendamento + `auth_failed`) | `IntegrationHubWorkerProtocolTest::test_auth_failure_marks_connection_auth_failed_and_suspends_scheduling` |
| T10 | MFA exigido (`attention_required` + suspensão) | `IntegrationHubWorkerProtocolTest::test_mfa_required_marks_connection_attention_required` + Go `TestSimulatedProvider_MFARequired` |
| T11 | Rate limit (429 + `retry_after` + retry elegível) | `IntegrationHubWorkerProtocolTest::test_rate_limit_failure_sets_retrying_with_retry_after` + Go `TestDispatcher_RateLimitRespectsRetryAfter` |
| T12 | Paginação interrompida + continuação via checkpoint | `IntegrationHubWorkerProtocolTest::test_interrupted_pagination_preserves_last_confirmed_cursor` + Go `TestDispatcher_InterruptedPaginationCheckpoint` |
| T13 | Falha após gravar lote e antes do ACK | `IntegrationHubWorkerProtocolTest::test_batch_redelivery_after_persist_before_ack_is_deduplicated` |
| T14 | Replay de API interna bloqueado | `IntegrationHubInternalAuthTest::test_replay_same_nonce_is_rejected` + timestamp expirado + assinatura inválida + rotação de chave |
| T15 | Recuperação / reconciliação de lease expirada e DLQ | `IntegrationHubOrchestrationTest::test_reconciler_recovers_expired_leases_and_marks_exhausted_failed` |
| T16 | Logs e auditoria sem segredos/CPF | `IntegrationHubSecurityTest::test_credentials_and_raw_cpf_never_leak_in_responses_logs_or_outbox` + Go `TestSanitizer_MasksSecretsAndCPF` |
| T17 | Desativação em corrida durante processamento | `IntegrationHubWorkerProtocolTest::test_deactivation_mid_execution_blocks_subsequent_batch_persist` |
| T18 | Tentativa SSRF bloqueada | `IntegrationHubSecurityTest::test_ssrf_hosts_and_private_ips_are_rejected` + Go `TestSafeHTTPClient_BlocksSSRFAndRedirect` |
| T19 | Migração e rollback seguros | `IntegrationHubMigrationTest::test_migrations_up_and_down_run_cleanly_in_memory` |

## 3. Critérios de Liberação (PRD §15)

- **Para Homologação Técnica (Núcleo + Simulado)**: todos os testes acima verdes, quality gates sem novas violações críticas/altas, build Vite íntegro, documentação e runbook completos.
- **Para MVP Integrado ao Fornecedor (Produção)**: além dos itens acima, **requer conclusão com GO da POC E0** com testes reais autorizados no VR Pontomais e benchmark em AWS Lambda ARM64.
