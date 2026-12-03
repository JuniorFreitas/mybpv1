# Segurança e LGPD — MyBP Integration Hub

**Base:** PRD §12 | **Classificação:** Documento Técnico de Controle

## 1. Modelo de Ameaças e Mitigações

| Ameaça | Vetor | Controle Implementado |
|---|---|---|
| Vazamento cross-tenant (IDOR) | Manipulação de `connection_id`, `execution_id` ou `tenant_id` na requisição ou mensagem SQS | `IntegrationTenantScope` fail-closed nas models; todas as queries web vinculadas a `auth()->user()->empresa_id`; `claim`/`batches`/`complete`/`fail` cruzam `execution.tenant_id === connection.tenant_id` no banco |
| Exposição de credenciais | Retorno em API, log, auditoria, mensagem SQS ou banco | Credenciais **write-only**: armazenadas apenas em AWS SSM `SecureString` (`aws/ssm`, KMS gerenciado) via `credential_ref` versionado; nunca gravadas no banco, outbox ou logs; substituição rotaciona versão e remove parâmetro antigo |
| Replay / forja na API interna | Captura de requisição do worker para `/api/v3/internal/integrations/*` | Assinatura `HMAC-SHA256` sobre método, path, timestamp, nonce e SHA-256 do body; janela ±300s; cache de nonce por 600s; rotação dual-key (`current`/`previous`) |
| SSRF no worker ou backend | Redirecionamento 30x, IP privado, DNS rebinding, URL arbitrária | Sem URL livre por tenant; allowlist estrita de hosts no provider; TLS obrigatório; dialer Go bloqueia loopback/RFC1918/link-local/metadata (`169.254.169.254`); `SafeOutboundUrl` no Laravel |
| Escrita ou exclusão indevida externa | Disparo de operação mutável não autorizada | MVP estritamente **read-only** (`direction = pull`); eventos de escrita externos desabilitados por configuração e validação de catálogo |
| Race condition na desativação | Worker gravar lote após cliente desabilitar integração | `config_version` incrementado ao desabilitar/alterar; revalidado em `claim` e em cada `batches` junto com `fencing_token` e `lease_until` |
| Vazamento de PII em logs/staging | CPF, cookies, tokens ou senhas em CloudWatch ou `activity_log` | Sanitizador dedicado em PHP e Go mascara CPF (`***.***.***-**`), `Authorization`, `Cookie`, `Set-Cookie`, `password`, `token`, `secret`; staging armazena apenas campos mínimos normalizados com TTL de 7 dias |
| Abuso de concorrência / custo | Flood de mensagens na fila | SQS `BatchSize: 1`, `VisibilityTimeout: 360`, `maxReceiveCount: 5`, Lambda `ReservedConcurrentExecutions: 2`, `Timeout: 60`, limite de páginas e tamanho de resposta por execução |

## 2. Privacidade e LGPD

- **Minimização**: o payload SQS contém apenas metadados de execução (`execution_id`, `tenant_id`, `connection_id`, `config_version`, `provider`, `operation`, `trigger`, `idempotency_key`, `correlation_id`). Nenhum CPF, nome ou credencial trafega na SQS.
- **Prévia com controle humano**: colaboradores importados ficam em `integration_import_items` com CPF mascarado para revisão/mapeamento humano; o MVP não sobrescreve nem cria cadastros automaticamente.
- **Retenção configurável**:
  - `integration_import_items`: 7 dias (`expires_at`), purgados pelo comando `mybp:integrations-reconcile`.
  - `integration_executions` e `integration_outbox`: 90 dias (configurável via `INTEGRATION_HUB_HISTORY_RETENTION_DAYS`).
  - CloudWatch Logs da Lambda: 14 dias.
- **Governança**: antes da ativação em produção com dados reais, o responsável por privacidade deve formalizar a base legal e o aditivo/autorização com cada cliente piloto.

## 3. IAM Menor Privilégio

- **Lambda Worker Role**:
  - `ssm:GetParameter` somente em `arn:aws:ssm:{region}:{account}:parameter/mybp/{env}/integrations/*` e no segredo HMAC `/mybp/{env}/integrations-internal/hmac-*` (nunca `*`).
  - `sqs:ReceiveMessage`, `sqs:DeleteMessage`, `sqs:GetQueueAttributes` somente na fila do ambiente.
  - `logs:CreateLogStream`, `logs:PutLogEvents` somente no LogGroup da Lambda.
- **MyBP App Role (ECS Task)**:
  - `sqs:SendMessage` somente na fila do ambiente.
  - `ssm:PutParameter`, `ssm:DeleteParameter` somente em `/mybp/{env}/integrations/tenant-*` (o backend não precisa nem de `ssm:GetParameter` para senhas de clientes — reforçando write-only!).
