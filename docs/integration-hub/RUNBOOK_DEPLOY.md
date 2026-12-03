# Runbook Operacional, Deploy e FinOps — MyBP Integration Hub

**Base:** PRD §13 e §16

## 1. Pré-requisitos de Ambiente

Variáveis no MyBP (`.env` / Task Definition SSM — **nunca commitar segredos**):

```env
INTEGRATION_HUB_ENABLED=false
INTEGRATION_HUB_ALLOW_REAL_PONTOMAIS=false
INTEGRATION_HUB_QUEUE_DRIVER=sqs            # local | sqs (em dev/test usar local)
INTEGRATION_HUB_CREDENTIAL_DRIVER=ssm       # local | ssm (em prod obrigatório ssm)
INTEGRATION_HUB_SQS_QUEUE_URL=https://sqs.us-east-1.amazonaws.com/.../mybp-homol-integration-hub
INTEGRATION_HUB_AWS_REGION=us-east-1
INTEGRATION_HUB_SSM_PREFIX=/mybp/homol/integrations
INTEGRATION_HUB_INTERNAL_KEY_ID=v1
INTEGRATION_HUB_INTERNAL_SECRET=            # via SSM SecureString
INTEGRATION_HUB_INTERNAL_PREVIOUS_KEY_ID=
INTEGRATION_HUB_INTERNAL_PREVIOUS_SECRET=
```

## 2. Sequência Segura de Deploy (Dev → Homologação → Produção)

> **Aprovação humana obrigatória** antes de provisionar recursos AWS pagos, rodar migrations em produção ou habilitar o feature flag em produção.

1. **Migrations aditivas**: rodar `php artisan migrate` no ambiente alvo (todas as tabelas do Hub são aditivas; rollback seguro via `migrate:rollback`).
2. **Permissões ACL**: atribuir `administracao_hub_integracoes` aos grupos administradores dos clientes piloto e `administracao_hub_integracoes_operar` aos operadores.
3. **Deploy da API e Frontend MyBP**: com `INTEGRATION_HUB_ENABLED=false` inicialmente (dark launch).
4. **Build e Deploy do Worker Go via AWS SAM**:
   ```bash
   cd infra/integration-hub
   make build
   sam validate --lint
   sam deploy --config-env homol --parameter-overrides Environment=homol MybpBaseUrl=https://homol.mybp.com.br
   ```
5. **Provisionar segredo HMAC no SSM**:
   ```bash
   aws ssm put-parameter --name "/mybp/homol/integrations-internal/hmac-v1" \
     --type SecureString --value "<segredo-aleatorio-32-bytes-hex>" --overwrite
   ```
6. **Smoke Test**: habilitar `INTEGRATION_HUB_ENABLED=true` em homologação e validar fluxo completo com `simulated_portal` antes de qualquer piloto real.

## 3. Operação do Dia a Dia

### 3.1 Rotacionar segredo HMAC (Zero Downtime)
1. Criar novo segredo `/mybp/{env}/integrations-internal/hmac-v2` no SSM.
2. No MyBP, configurar `INTEGRATION_HUB_INTERNAL_KEY_ID=v2`, `INTEGRATION_HUB_INTERNAL_SECRET=<v2>`, `INTEGRATION_HUB_INTERNAL_PREVIOUS_KEY_ID=v1`, `INTEGRATION_HUB_INTERNAL_PREVIOUS_SECRET=<v1>`.
3. Atualizar a Lambda para apontar para `v2`.
4. Após 15 minutos sem uso de `v1`, remover `PREVIOUS_*` do MyBP e deletar `hmac-v1` do SSM.

### 3.2 Rotacionar credenciais de um cliente
- Pelo painel `Administração > Hub de Integrações > Detalhe da Conexão`, salvar novo usuário/senha. O MyBP cria nova versão no SSM (`v{N+1}`), incrementa `config_version` (invalidando mensagens antigas em voo), remove o parâmetro `v{N}` e registra auditoria sanitizada.

### 3.3 Investigar DLQ e Reprocessar
1. Alarme `IntegrationHubDLQNotEmpty` dispara quando `ApproximateNumberOfMessagesVisible > 0`.
2. Inspecionar atributos/corpo da mensagem na DLQ (contém apenas `execution_id`, `tenant_id`, `connection_id`, `correlation_id` — sem PII).
3. Consultar logs no CloudWatch pelo `correlation_id` e detalhe da execução no painel do MyBP.
4. Após sanar a causa raiz (ex.: credencial renovada pelo cliente ou fornecedor restabelecido), acionar **Reprocessar** pela UI (cria nova tentativa rastreável) ou redrive controlado da DLQ após validação.

### 3.4 Rollback Seguro
1. Setar `INTEGRATION_HUB_ENABLED=false` no MyBP (interrompe novos disparos e scheduler imediatamente).
2. Desabilitar o EventSourceMapping da SQS na Lambda (`aws lambda update-event-source-mapping --uuid <id> --no-enabled`).
3. **Não purgar a fila SQS automaticamente** — preservar mensagens e histórico no banco para diagnóstico/retomada.
4. Restaurar imagem ECS/binário Lambda anterior compatível com `schema_version: 1`.

## 4. FinOps e Estimativa de Custos (PRD §13)

Cenário de referência: 20 clientes × 1 operação a cada 30 min × 30 dias = **28.800 execuções/mês** (+ ~10% eventos/testes/retries ≈ 31.700 invocações).
- **Fórmula Lambda ARM64 (us-east-1):**
  - Memória: 128 MB (0,125 GB) ou 256 MB (0,250 GB)
  - Duração média estimada (HTTP Go puro): ~1,5 s → `31.700 × 1,5 s × 0,125 GB ≈ 5.944 GB-s/mês` (muito abaixo do free tier de 400.000 GB-s/mês, e fora do free tier custa centavos de dólar).
- **SQS Standard:** ~95.000 requests/mês (Send + Receive + Delete).
- **SSM Standard:** parâmetros Standard sem taxa por parâmetro; `GetParameter` dentro dos limites de throughput padrão.
- **CloudWatch Logs:** retenção fixa em 14 dias.
- **Sem custo fixo de infraestrutura residente:** zero NAT Gateway (~US$ 32/mês economizados), zero RDS/Redis/ECS dedicados.
- **Governança:** configurar AWS Budget mensal com alerta em 50%/80%/100% e validar tarifas da região no momento do deploy.
