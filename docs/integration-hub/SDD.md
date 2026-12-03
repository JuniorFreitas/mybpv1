# SDD — MyBP Integration Hub (MVP)

**Versão:** 1.0 | **Data:** 03/12/2026 | **Base:** `docs/PRD-MyBP-Integration-Hub-MVP.md`

## 1. Visão Arquitetural

O **MyBP Integration Hub** é um módulo nativo do MyBP (Laravel 12 + Vue 3 + MySQL/SQLite em testes) que permite habilitar, configurar e monitorar integrações externas de forma isolada por cliente (`tenant_id` = `clientes.id` / `users.empresa_id`), delegando chamadas de rede externas a um executor assíncrono enxuto em **Go** rodando em **AWS Lambda ARM64 (`provided.al2023`)** via **AWS SQS Standard + DLQ** e **AWS SSM Parameter Store SecureString**.

### Princípios Arquiteturais Inegociáveis

1. **Zero infraestrutura residente adicional**: sem novos servidores, bancos, Redis, NAT Gateway ou clusters ECS.
2. **Separação estrita de responsabilidades**:
   - **MyBP (Laravel)**: autoridade única de tenancy, ACL, configurações, agendamento, outbox, estado de execução, lease/fencing, auditoria e persistência de prévia/mapeamento.
   - **Worker Go (Lambda ARM64)**: protocolo HTTP externo, leitura write-only de credenciais no SSM mediante `credential_ref` devolvido pelo `claim`, normalização e envio de lotes via API interna assinada (`/api/v3/internal/integrations/*`). Nunca acessa o banco do MyBP.
3. **Isolamento absoluto por tenant (fail-closed)**: toda consulta e mutação na UI/API web escopa por `auth()->user()->empresa_id` através de `IntegrationTenantScope` e validações de integridade cross-tenant. Na API interna, o escopo é sempre revalidado no banco contra o `execution_id` reivindicado.
4. **Confiabilidade sob reentrega (at-least-once)**: SQS Standard pode duplicar ou reordenar mensagens. O sistema garante segurança por meio de `idempotency_key`, `lease_until` + `fencing_token` atômicos, `config_version`, deduplicação de lotes (`batch_id`) e deduplicação por `(tenant_id, connection_id, resource_type, external_id)`.
5. **Extensibilidade sem modificar o núcleo (OCP/DIP)**: novos fornecedores implementam `Connector` em Go e são registrados no `Registry` + catálogo `integration_providers` no banco, sem alterar dispatcher, outbox ou regras de RH.

## 2. Topologia e Fluxo Ponta a Ponta

```mermaid
sequenceDiagram
    participant UI as MyBP UI (Vue 3)
    participant API as Laravel Integration Hub
    participant DB as Banco MyBP (MySQL)
    participant SCH as Scheduler / Outbox Pub
    participant SQS as AWS SQS Standard (+DLQ)
    participant LAM as Lambda Go ARM64
    participant SSM as AWS SSM SecureString
    participant EXT as Provider Externo (Simulado / VR Pontomais)

    UI->>API: Disparo manual / Teste de conexão (202 Accepted)
    API->>DB: Transação: cria integration_executions + integration_outbox
    SCH->>DB: Consulta outbox pending (available_at <= now)
    SCH->>SQS: SendMessage (schema v1, SEM credenciais/PII)
    SCH->>DB: Marca outbox published
    SQS->>LAM: Trigger batch=1 (ReportBatchItemFailures)
    LAM->>API: POST /api/v3/internal/integrations/executions/{id}/claim (HMAC-SHA256)
    API->>DB: Valida tenant, enabled, config_version, capacidade, exclusão mútua -> emite lease + fencing_token
    API-->>LAM: 200 {fencing_token, lease_until, credential_ref, cursor, options}
    LAM->>SSM: GetParameter(credential_ref, WithDecryption=true)
    LAM->>EXT: Operação HTTP (TLS + Host Allowlist + timeout)
    loop Por página / lote delimitado
        LAM->>API: POST /executions/{id}/batches (fencing_token, batch_id, items[])
        API->>DB: Revalida lease + fencing + enabled -> grava staging deduplicado
    end
    LAM->>API: POST /executions/{id}/complete (fencing_token, counts, next_cursor)
    API->>DB: Atualiza execução succeeded + avança cursor em integration_sync_states
```

## 3. Alinhamento com Padrões Existentes do MyBP

| Dimensão | Padrão existente no MyBP | Adoção no Integration Hub |
|---|---|---|
| Tenancy | `clientes.id` (`unsignedBigInteger`), `User::empresa_id`, `ScopeEmpresa` fail-closed | Coluna `tenant_id` (`unsignedBigInteger`) em todas as tabelas de tenant + `IntegrationTenantTrait` com `IntegrationTenantScope` fail-closed |
| ACL / Permissões | Tabela `habilidades`, middleware `CarregaHabilidades` (`@can` / `can:*`), `User::MYBP_EMPRESA_ID = 100` | Habilidades `administracao_hub_integracoes`, `administracao_hub_integracoes_operar`, `administracao_hub_integracoes_plataforma` |
| Auditoria | `spatie/laravel-activitylog` (`activity('integration_hub')`) | `IntegrationAuditService` gravando ator, tenant, ação e metadados sanitizados (zero segredo/CPF) |
| Scheduler | `routes/schedule.php` com `onOneServer()` e `withoutOverlapping()` | Comandos `mybp:integrations-schedule`, `mybp:integrations-publish-outbox`, `mybp:integrations-reconcile` |
| API v3 | Prefixo `api/v3`, `force.json`, `ApiExternaExceptionRenderer` | Prefixo `api/v3/internal/integrations`, middleware dedicado `VerifyIntegrationWorkerSignature` (HMAC-SHA256 + anti-replay) |
| AWS SDK | `aws/aws-sdk-php` já disponível via `league/flysystem-aws-s3-v3` | `AwsSqsOutboxPublisher` e `AwsSsmCredentialStore` nativos, com drivers locais seguros para dev/test |
| Frontend | Vue 3.5 + Vite (`scripts/vite-entries.json`) + Bootstrap 4.6 + menu `ADMINISTRAÇÃO` | `resources/views/g/administracao/hub-integracoes/index.blade.php` + componentes modulares em `resources/js/components/administracao/hub-integracoes/` |
| Testes | PHPUnit 11 + SQLite `:memory:` (`phpunit.xml`) | Migrations 100% compatíveis com MySQL 8 e SQLite `:memory:` |

## 4. Modelo de Dados

### Tabelas Criadas (Migrations Aditivas)

1. **`integration_providers`**: catálogo global de fornecedores.
   - `id`, `code` (unique), `name`, `description`, `enabled` (bool), `homologation_status` (`pending_discovery|simulated_only|homologated`), `allowed_hosts` (JSON), `capabilities` (JSON validado), `timestamps`.
   - Seed inicial:
     - `vr_pontomais`: `homologation_status = pending_discovery`, capacidades declaradas como `supported: false` até validação real na POC E0 (impede ativação prematura em produção conforme RF01).
     - `simulated_portal`: `homologation_status = simulated_only`, suporta `connection.test`, `employees.pull`, `attendance.pull` para validação do núcleo, E2E e homologação técnica.
2. **`integration_connections`**: conexão por cliente/fornecedor (MVP: unique `(tenant_id, provider_id)`).
   - `id`, `tenant_id`, `provider_id`, `enabled` (default `false`), `credential_ref` (path SSM, nunca senha), `credential_version` (int), `config_version` (int, incrementado a cada alteração/desativação), `status` (`not_configured|disabled|pending_test|connected|auth_failed|attention_required`), `settings` (JSON não sensível), `last_test_at`, `last_test_status`, `last_test_error`, `last_success_at`, `scheduling_suspended_until`, `timestamps`.
3. **`integration_features`**: configuração por capacidade da conexão (unique `(connection_id, operation)`).
   - `id`, `tenant_id`, `connection_id`, `operation`, `enabled` (default `false`), `direction` (`pull|push`, MVP somente `pull`), `interval_minutes` (default `30`, min `15`), `next_run_at`, `last_run_at`, `timestamps`.
   - Índice composto `(enabled, next_run_at)` para consulta eficiente do scheduler.
4. **`integration_executions`**: histórico e controle de execução (PK UUID).
   - `id` (UUID), `tenant_id`, `connection_id`, `provider_code`, `operation`, `trigger` (`manual|scheduled|event|test|retry`), `status` (`pending|running|retrying|succeeded|failed|cancelled`), `config_version`, `idempotency_key`, `attempt`, `max_attempts`, `correlation_id` (UUID), `fencing_token` (UUID nullable), `lease_until` (timestamp nullable), `started_at`, `finished_at`, `items_received`, `items_created`, `items_updated`, `items_failed`, `error_code`, `error_category`, `error_message` (sanitizada), `retry_eligible` (bool), `retry_after_at`, `metadata` (JSON sanitizado), `timestamps`.
   - Unique `(tenant_id, operation, idempotency_key)` para deduplicação idempotente.
   - Índices compostos `(tenant_id, connection_id, created_at)`, `(status, lease_until)`, `(connection_id, status)`.
5. **`integration_sync_states`**: checkpoint incremental por conexão/operação (unique `(tenant_id, connection_id, operation)`).
   - `id`, `tenant_id`, `connection_id`, `operation`, `cursor` (JSON/string), `last_success_at`, `last_execution_id`, `timestamps`.
6. **`integration_mappings`**: mapa de identidade externa ↔ interna (unique `(tenant_id, connection_id, resource_type, external_id)`).
   - `id`, `tenant_id`, `connection_id`, `resource_type` (`employee|attendance`), `external_id`, `internal_id` (nullable), `status` (`pending_review|linked|conflict|ignored`), `external_hash`, `resolved_by`, `resolved_at`, `notes`, `timestamps`.
7. **`integration_outbox`**: outbox transacional para SQS.
   - `id`, `tenant_id`, `execution_id`, `payload` (JSON v1 sem PII/credenciais), `status` (`pending|published|failed`), `attempts`, `available_at`, `published_at`, `last_error`, `timestamps`.
   - Índice composto `(status, available_at)`.
8. **`integration_import_items`**: área de staging/prévia isolada por tenant e com TTL (`expires_at`, padrão 7 dias).
   - `id`, `tenant_id`, `connection_id`, `execution_id`, `batch_id`, `resource_type`, `external_id`, `source_origin`, `display_name`, `document_masked` (CPF mascarado `***.***.***-**`), `normalized_payload` (JSON sanitizado), `mapping_status` (`pending_review|linked|conflict|ignored`), `internal_id`, `expires_at`, `timestamps`.
   - Unique `(execution_id, batch_id, external_id)` para deduplicação de reentrega de lote (falha antes do ACK).
   - Índice `(tenant_id, connection_id, resource_type, mapping_status)` e `(expires_at)`.

## 5. Máquina de Estados & Protocolo de Concorrência

### Estados da Conexão
- `not_configured`: criada sem credenciais salvas.
- `disabled`: configurada, porém desabilitada manualmente.
- `pending_test`: teste assíncrono solicitado (202).
- `connected`: último teste de conexão bem-sucedido (não implica sucesso da última sincronização!).
- `auth_failed`: credencial rejeitada pelo fornecedor; suspende agendamento automático até novo teste.
- `attention_required`: exige intervenção humana (ex.: MFA exigido, erro permanente de configuração).

### Estados da Execução (Monotônicos)
`pending` → `running` → (`retrying` → `running`) → `succeeded` | `failed` | `cancelled`

Regras rígidas:
- Execução em estado terminal (`succeeded`, `failed`, `cancelled`) **nunca** volta para `running` nem aplica novos lotes.
- **Exclusão mútua por conexão**: no `claim`, verifica se existe outra execução `running` com `lease_until > now()` para a mesma `connection_id`. Se houver, retorna `409 Conflict` com `retry_after_seconds` para a SQS reentregar sem perder a mensagem.
- **Revalidação no `claim`**: valida `connection.enabled` (exceto para `connection.test`), `config_version == execution.config_version` e `feature.enabled` (para operações de dados). Se violado, transiciona para `cancelled` e retorna `200 {action: "cancel"}` (worker reconhece a mensagem na SQS sem retry).
- **Fencing Token**: todo `POST /batches`, `POST /complete` e `POST /fail` exige `fencing_token` igual ao emitido no `claim` ativo e `lease_until > now()`. Se a lease expirou ou outro worker assumiu, retorna `409 Conflict` e rejeita a gravação.
- **Desativação em corrida**: se a conexão for desativada ou tiver `config_version` incrementada enquanto um lote está sendo enviado, `POST /batches` detecta `connection.config_version !== execution.config_version` (ou `!connection.enabled` para operações != `connection.test`), rejeita a persistência de dados e cancela a execução com `409`.

## 6. Autenticação da API Interna (HMAC-SHA256 + Anti-Replay)

Cabeçalhos obrigatórios em `/api/v3/internal/integrations/*`:
- `X-Mybp-Key-Id`: identificador da chave ativa (suporta rotação dual-key `current` + `previous`).
- `X-Mybp-Timestamp`: Unix epoch UTC em segundos (janela máxima de skew: `±300s`).
- `X-Mybp-Nonce`: UUID v4 único por requisição (armazenado em cache com TTL de `600s`; reuso retorna `401 Replay detected`).
- `X-Mybp-Content-SHA256`: SHA-256 hex minúsculo do corpo bruto.
- `X-Mybp-Signature`: `HMAC-SHA256(secret, "{METHOD}\n{PATH}\n{TIMESTAMP}\n{NONCE}\n{CONTENT_SHA256}")`.

Comparação via `hash_equals` (constant-time). Segredo mantido no SSM Parameter Store (`SecureString`), nunca reutilizando tokens de APIs legadas.

## 7. Worker Go (Lambda ARM64 `provided.al2023`)

Estrutura em `services/integration-worker/`:
- `cmd/lambda/main.go`: binário único; suporta runtime AWS Lambda SQS (`aws-lambda-go`) e execução local CLI (`--local-event`) para smoke tests.
- `internal/connector/`: `Connector`, `Registry`, `Dispatcher` (validação de operação/capacidade, retry transitório com backoff exponencial + jitter + `Retry-After`, renovação máxima de 1x em erro de auth).
- `internal/security/`: `Signer` (HMAC-SHA256 idêntico ao Laravel), `SafeHTTPClient` (TLS >= 1.2 obrigatório, allowlist estrita de hosts do provider, bloqueio de IPs privados/loopback/link-local/metadata no dialer para prevenir DNS rebinding/SSRF, bloqueio de redirects fora da allowlist), `Sanitizer` (máscara de CPF, tokens, cookies, senhas).
- `internal/ssm/`: cliente AWS SDK Go v2 SSM `GetParameter(WithDecryption=true)` + mock em memória.
- `internal/providers/simulated/`: provider completo de desenvolvimento/testes com cenários controláveis (normal, paginação multi-página, interrupção de página com checkpoint, 429 rate-limit, 401 auth error, MFA required, SSRF attempt).
- `internal/providers/vrpontomais/`: esqueleto registrado no `Registry` em modo **fail-closed** (`PROVIDER_DISCOVERY_REQUIRED`), sem nenhum endpoint inventado, pronto para receber o contrato real após aprovação da POC E0.

## 8. Feature Flags e Rollout

- `INTEGRATION_HUB_ENABLED=false` por padrão (global kill-switch).
- Rollout por tenant controlado pela configuração individual em `integration_connections.enabled = false` por padrão.
- Execução real do `vr_pontomais` adicionalmente travada por `INTEGRATION_HUB_ALLOW_REAL_PONTOMAIS=false` até conclusão da POC autorizada.
