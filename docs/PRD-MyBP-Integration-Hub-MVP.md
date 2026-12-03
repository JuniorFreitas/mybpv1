# PRD — MyBP Integration Hub

**Versão:** 1.0 | **Data:** 03/12/2026 | **Status:** proposta para implementação do MVP

## 1. Visão do produto

Criar um módulo nativo do MyBP para gerenciar integrações externas por cliente (tenant), com processamento assíncrono, baixo consumo de recursos e possibilidade de adicionar novos fornecedores sem alterar o núcleo. O primeiro conector será VR Pontomais, utilizando autenticação por login e senha em background somente quando tecnicamente viável e autorizada pelo fornecedor.

## 2. Objetivos e indicadores

- Permitir ativar/desativar integrações e funcionalidades por cliente, sem afetar os demais.
- Não criar servidores, bancos, clusters ou workers residentes exclusivos para o Hub.
- Não bloquear operações de negócio do MyBP por indisponibilidade externa.
- Permitir adicionar um conector sem modificar regras de negócio existentes.
- Metas iniciais de POC: Lambda HTTP Go ARM64 com 128–256 MB; p95 de processamento de um lote pequeno inferior a 30 s em condições normais; zero vazamento entre tenants; zero registros duplicados em testes de reentrega; 100% das execuções rastreáveis. São metas de validação, não garantias de desempenho.

## 3. Escopo e limites

### MVP obrigatório

1. Catálogo de fornecedores, inicialmente VR Pontomais.
2. Configuração por tenant: ativação, credenciais, funcionalidades, direção e frequência.
3. Teste assíncrono de conexão e autenticação.
4. Consulta/importação de colaboradores do Pontomais para área de prévia/mapeamento do MyBP, sem criar ou sobrescrever cadastros automaticamente na primeira entrega.
5. Sincronização de uma operação real adicional (preferencialmente consulta incremental de registros de ponto), condicionada à descoberta de interface autorizada e ao contrato de dados validado na POC. Caso não seja viável, registrar bloqueio; não simular sucesso.
6. Disparo manual, periódico e por evento de domínio, com eventos de escrita externos desabilitados até validação específica.
7. Histórico, status, reprocessamento seguro, auditoria e monitoramento.
8. Contrato genérico de providers e executor assíncrono.

### Fora do MVP

Sincronização bidirecional automática, folha de pagamento, ajustes de ponto, envio de marcações, exclusões externas, navegador automatizado permanente, marketplace, cobrança, novos fornecedores reais, dashboards analíticos avançados e banco dedicado. Ações de escrita só entram após aprovação de escopo, autorização e testes específicos.

## 4. Personas e permissões

| Perfil | Ações |
|---|---|
| Administrador autorizado do cliente | Configurar sua conexão, substituir credenciais, escolher funções, testar e consultar histórico |
| Operador autorizado | Solicitar sincronização e consultar resultado do próprio tenant |
| Administrador de plataforma | Gerenciar catálogo, limites e diagnóstico, sem visualizar senhas |
| Executor de integração | Executar exclusivamente operações autorizadas pelo MyBP |

Usar ACL/Policies existentes. Todas as consultas e mutações devem escopar tenant; não confiar em tenant_id informado pelo navegador ou pela fila isoladamente.

## 5. Arquitetura

```mermaid
flowchart LR
    UI[MyBP UI] --> HUB[Laravel Integration Hub]
    EVT[Eventos e Scheduler existentes] --> HUB
    HUB --> DB[(Banco atual: config, outbox, histórico)]
    DB --> PUB[Publicador outbox existente / comando Laravel]
    PUB --> Q[SQS Standard]
    Q --> W[Lambda Go ARM64]
    Q -. falhas definitivas .-> DLQ[SQS DLQ]
    W --> API[API de serviço MyBP]
    W --> SSM[SSM SecureString]
    W --> P[Provider VR Pontomais]
    W --> LOG[CloudWatch]
    API --> DB
```

MyBP controla autorização, regras de negócio, configurações, agendamento e persistência. Go executa protocolos externos; não acessa diretamente o banco do MyBP. Lambda fora da VPC inicialmente, utilizando HTTPS para a API de serviço, sem NAT dedicado. Caso o ambiente exija IP fixo ou rede privada, reavaliar arquitetura e custos antes de implementar.

Reutilizar Laravel, frontend, ACL, scheduler e infraestrutura de deploy existentes; não impor migração de versão ao MyBP. Um único binário Go (runtime Lambda provided.al2023, ARM64 como opção inicial, verificar suporte no deploy), uma fila, uma DLQ. Infraestrutura como código usando AWS SAM ou ferramenta já adotada pelo projeto.

## 6. Requisitos funcionais

| ID | Requisito | Aceite |
|---|---|---|
| RF01 | Catálogo de providers com capacidades e status | Pontomais aparece; operações não suportadas não podem ser ativadas |
| RF02 | Conexão por cliente | Tenant A pode ativar sem alterar B; conexão começa desabilitada |
| RF03 | Credenciais write-only | Senha nunca retorna em resposta, log ou fila; substituição auditada |
| RF04 | Teste de conexão | Solicitação retorna 202; UI mostra pendente, sucesso ou falha sanitizada |
| RF05 | Configuração por função | Cada capacidade tem habilitação independente, direção permitida e intervalo |
| RF06 | Sincronização manual | Usuário autorizado dispara operação; recebe execution_id |
| RF07 | Sincronização periódica | Scheduler consulta apenas conexões ativas e vencidas; desabilitadas não geram trabalho |
| RF08 | Eventos de domínio | Após commit, operação permitida gera outbox sem chamada externa síncrona |
| RF09 | Revalidação no worker | Mensagem antiga de conexão desativada ou alterada é cancelada antes de acessar o fornecedor |
| RF10 | Consulta de colaboradores | Dados autorizados são paginados, normalizados e apresentados em prévia com origem e identificador externo |
| RF11 | Consulta incremental de ponto | Se suportada e validada, importar lote delimitado com deduplicação e checkpoint; sem alterar ponto de origem |
| RF12 | Mapeamento | Identificador externo único por tenant/conexão/tipo; divergências ficam pendentes para decisão humana |
| RF13 | Histórico | Exibir status, operação, horário, duração, contagens e erro sanitizado |
| RF14 | Reprocessamento | Operador autorizado pode repetir falha elegível; operação já aplicada não duplica efeito |
| RF15 | Desativação | Impede novas execuções e invalida versão da configuração; operação já iniciada pode terminar, com controle antes de persistir |
| RF16 | Extensibilidade | Provider fake de teste pode ser registrado sem editar dispatcher ou regras de negócio |
| RF17 | Auditoria | Ativação, desativação, troca de credencial, teste e reprocessamento registram ator, tenant, data e ação sem segredo |

## 7. Experiência de usuário

Menu Administração > Hub de Integrações, seguindo o design system existente. Telas: catálogo; detalhe da conexão; configuração de credenciais (usuário e senha, sem exibição posterior); capacidades e frequência; histórico com filtros; detalhe de execução; prévia e mapeamento de colaboradores. Estados: não configurado, desabilitado, aguardando teste, conectado, falha de autenticação e atenção requerida. Status de conexão não implica sucesso da última sincronização. Mostrar data do último teste e da última execução bem-sucedida.

Fluxo: selecionar fornecedor → inserir credenciais → testar → selecionar capacidades validadas → habilitar → executar primeira sincronização → acompanhar resultado. Não ativar automaticamente após teste. UI deve indicar que processamento é assíncrono.

## 8. Dados e persistência

| Tabela | Campos principais |
|---|---|
| integration_providers | id, code único, name, enabled, capabilities (JSON validado) |
| integration_connections | id, tenant_id, provider_id, enabled, credential_ref, config_version, status, last_test_at, timestamps |
| integration_features | id, tenant_id, connection_id, operation, enabled, direction, interval_minutes, next_run_at |
| integration_executions | id UUID, tenant_id, connection_id, operation, trigger, status, idempotency_key, attempt, correlation_id, started_at, finished_at, counts, error_code, lease_until |
| integration_sync_states | tenant_id, connection_id, operation, cursor, last_success_at |
| integration_mappings | tenant_id, connection_id, resource_type, external_id, internal_id, status |
| integration_outbox | id, tenant_id, execution_id, payload, status, attempts, available_at, published_at |

Reutilizar mecanismos de auditoria existentes. Para prévia, reutilizar área de staging existente se adequada; senão criar integration_import_items com campos mínimos, TTL e isolamento por tenant. Índices compostos para tenant/conexão, próximos agendamentos, status e outbox pendente; constraints únicas em conexão por tenant/provider (MVP: uma conta por fornecedor), mapeamentos e idempotência por operação/tenant. FKs compostas ou validação equivalente para impedir vínculos cruzados. Não persistir senha, cookies ou tokens de fornecedor em texto puro. Datas UTC; exibir no fuso do cliente. Retenção proposta de histórico: 90 dias; prévia: 7 dias, sujeita a política LGPD do MyBP.

## 9. Contratos de execução

Mensagem SQS (exemplo):

```json
{
  "schema_version": 1,
  "execution_id": "uuid",
  "tenant_id": 125,
  "connection_id": 48,
  "config_version": 3,
  "provider": "vr_pontomais",
  "operation": "employees.pull",
  "trigger": "manual",
  "idempotency_key": "connection-48-employees-window-20261203T0300Z",
  "correlation_id": "uuid"
}
```

Sem credenciais, PII ou endpoints arbitrários na fila. Operações iniciais: `connection.test`, `employees.pull`, `attendance.pull` (condicional). O backend calcula chaves de idempotência; execução manual intencional recebe identidade própria, mas os registros importados continuam deduplicados.

### API interna proposta (prefixo /api/v3/internal/integrations)

- `POST /executions/{id}/claim`: autentica executor, valida tenant/conexão/versão/capacidade e obtém lease atômico; retorna configuração mínima e referência SSM autorizada.
- `POST /executions/{id}/batches`: aplica lote normalizado com identificador único; valida escopo e lease; persistência transacional.
- `POST /executions/{id}/complete`: finaliza com contagens e checkpoint confirmado.
- `POST /executions/{id}/fail`: registra erro sanitizado, categoria e elegibilidade de retry.

Usar mecanismo de autenticação de serviço de curta duração já disponível, ou assinatura de requisições com timestamp, nonce, hash do corpo e segredo dedicado em SSM, com proteção de replay e rotação. Não reutilizar token global de integrações legadas. Identidade do executor não substitui validação de escopo da execução. Definir OpenAPI e testes de contrato antes de implementação.

### Contrato Go

```go
// Interfaces conceituais; tipos serão definidos no SDD.
type Connector interface {
    Code() string
    Capabilities() []Capability
    TestConnection(ctx context.Context, cfg ConnectionConfig) error
    Execute(ctx context.Context, req OperationRequest, sink BatchSink) (OperationResult, error)
}
```

Registry resolve provider por código permitido; dispatcher valida operação e capacidade. Autenticação, sessão, paginação e mapeamento específicos ficam no adaptador. O contexto propaga timeout e cancelamento. Provider não implementa acesso direto ao banco nem regras de RH.

## 10. POC VR Pontomais — gate obrigatório

Usar conta de teste autorizada e dados minimizados. Confirmar termos/contrato e permissão de automação antes de qualquer uso de interfaces não documentadas. Mapear login, sessão, expiração, MFA/CAPTCHA, capacidades, paginação, limites e erros. Priorizar interface oficial autorizada e cliente HTTP Go. Não inventar URLs/endpoints, contornar controles, desabilitar MFA ou utilizar credenciais de produção em testes. Se login automatizado não for permitido ou depender de interação humana, interromper conector e avaliar API oficial ou método autorizado alternativo.

Entregáveis: relatório de viabilidade, evidências sanitizadas, contrato de dados real, benchmark memória/duração, matriz de capacidades e decisão go/no-go. Um mock pode desbloquear desenvolvimento do núcleo, mas não comprova integração real. Não usar navegador headless como requisito padrão; qualquer necessidade deve passar por revisão de custo, segurança e autorização.

## 11. Processamento, falhas e consistência

- Evento de negócio e outbox na mesma transação quando aplicável. Scheduler existente a cada minuto consulta índice de next_run_at e cria execução + outbox atomicamente, com limite por rodada e jitter. Frequência inicial proposta 30 min, mínimo 15 min, configurável segundo limites do fornecedor.
- Publicador envia SQS e marca outbox publicado; duplicidade possível e esperada. Não depender de exactly-once do SQS Standard.
- Worker reivindica execução por lease com token de fencing; exclusão por conexão no banco. Lease expirada permite recuperação; worker antigo não pode gravar novos lotes após perder lease. Não criar lock apenas em memória.
- Estados: pending, running, retrying, succeeded, failed, cancelled. Transições condicionais e monotônicas; histórico de tentativas. Reentrega de execução terminal não repete efeito. Avançar cursor apenas após confirmação durável dos dados, sem perder páginas.
- Erros transitórios (timeout, 429, 5xx): retry limitado com backoff e jitter, respeitando Retry-After quando possível. Erro de autenticação: no máximo uma renovação por execução, depois atenção requerida e suspensão de agendamento até novo teste. Erros permanentes: registrar e reconhecer mensagem. Falhas transitórias esgotadas vão à DLQ; reconciliador detecta pendências/leases expiradas e marca falhas terminais sem perder histórico.
- SQS batch inicial 1, timeout Lambda 60 s, visibility timeout 360 s, maxReceiveCount 5; ajustar com benchmark. Limitar concorrência da função inicialmente a 2, compatibilizar mapeamento SQS. Limitar paginação, tamanho de resposta e duração por lote; continuar via checkpoint em nova execução quando necessário. Não usar sleeps longos ou loops infinitos.
- Sessões isoladas por conexão, nunca globais. Cache somente em memória efêmera e apenas se necessário; não depender de warm starts. Não armazenar sessão persistente no MVP.

## 12. Segurança e LGPD

SSM Standard SecureString em caminhos por ambiente e conexão; chave AWS gerenciada aws/ssm (usa KMS internamente, sem chave dedicada). IAM mínimo para Lambda, publicador e serviço de configuração, sem wildcard amplo; resolver referência de credencial exclusivamente no backend após claim válido. Senhas write-only; substituir com versionamento e limpeza segura de referências antigas. Validar host de saída por allowlist do provider, TLS obrigatório, redirecionamentos controlados, sem URLs livres por tenant (mitigar SSRF). Mascarar CPF, PII, cookies e tokens em logs. Acesso por tenant, consentimento/autorização organizacional, minimização, política de retenção e tratamento de incidentes conforme práticas do MyBP. Revisar base legal e contrato com responsável por privacidade. Nenhum dado real em fixtures ou relatórios.

## 13. Observabilidade e custos

CloudWatch logs estruturados: execution_id, correlation_id, tenant_id interno, provider, operação, duração, categoria de falha, contagens; sem payload sensível. Alarmes: DLQ > 0, idade da fila, erros repetidos, throttling e execuções presas. Painel no MyBP com sucesso/falha e última execução. Retenção de logs inicial 14 dias. Configurar orçamento e medir custo real; não prometer custo zero.

Cenário ilustrativo: 20 clientes, uma operação a cada 30 min, 30 dias = 28.800 execuções programadas/mês, além de eventos, testes, retries e páginas. Estimar GB-segundos = execuções × duração × memória em GB. Incluir SQS, logs, tráfego, SSM/KMS e impacto da API existente. Validar tarifas da região no momento do deploy. Não provisionar NAT, banco, Redis ou ECS dedicado sem aprovação.

## 14. Backlog de implementação

| Épico | Entregas | Dependência |
|---|---|---|
| E0 POC | autorização, conta teste, autenticação e consulta, benchmark, go/no-go | acesso autorizado |
| E1 Core | migrations, ACL, catálogo, conexões, capacidades, auditoria | inspeção do MyBP |
| E2 Orquestração | outbox, scheduler, idempotência, lease, retries, histórico | E1 |
| E3 Infra/worker | IaC, SQS/DLQ/SSM, API serviço, registry Go, provider fake | E1/E2 |
| E4 Pontomais | adaptador real, normalização, paginação, prévia, mapeamento | E0/E3 |
| E5 UI | catálogo, configuração, teste, histórico e prévia | E1/E2 |
| E6 Qualidade | testes integrados, segurança, benchmark, deploy e runbook | E2–E5 |

## 15. Testes e critérios de liberação

Testes unitários e de contrato; integração com SQS/SSM simulados localmente e smoke em AWS homologação. E2E com provider fake e smoke real autorizado. Casos obrigatórios: dois tenants com credenciais distintas; acesso cruzado negado; integração desabilitada sem enfileiramento; mensagem antiga cancelada; função desabilitada; reentrega/duplicação; concorrência; lease expirada; credencial inválida; MFA exigido; rate limit; paginação interrompida; falha após gravar lote e antes do ACK; replay de API; recuperação DLQ; logs sem segredos; desativação em corrida; tentativa SSRF; migração e rollback seguros.

Quality gates: Laravel Pint e PHPStan/Larastan compatíveis com versão existente (sem novas violações, baseline legado explicitamente registrado); testes Laravel; gofmt, go vet, go test, govulncheck; SAST, secret scan, análise de dependências Composer/Go e IaC; Docker Scout se houver imagem. Nenhuma vulnerabilidade crítica/alta explorável sem correção ou exceção formal aprovada; relatório consolidado. Não exigir migração de framework para cumprir gates.

MVP aceito quando: configuração por tenant demonstrada; sincronização real de colaboradores autorizada e verificável; processamento assíncrono sem worker dedicado; operação incremental adicional demonstrada se validada no escopo; histórico, retry e isolamento testados; documentação e runbook entregues. Se POC falhar, núcleo pode ser entregue como protótipo, não como MVP integrado ao fornecedor.

## 16. Deploy e operação

Ambientes dev/homologação/produção separados, filas e parâmetros distintos. Feature flag global inicialmente off e rollout por tenant piloto. Deploy de migrations aditivas, API e worker compatíveis com mensagens v1, depois habilitar fila e piloto. Rollback: desabilitar conexões e agendamento, pausar event source mapping, preservar fila e histórico, restaurar versão compatível; não purgar fila automaticamente. Runbook deve explicar rotacionar credenciais, investigar DLQ, reprocessar, cancelar conexão e medir custo. Definir responsáveis antes de produção.

## 17. Instrução ao DevTeam/Cursor

1. Inspecionar repositório real do MyBP, versões, tenancy, ACL, frontend, scheduler, filas, convenções e CI/CD. Não presumir estrutura de pastas nem alterar módulos não relacionados.
2. Gerar SDD, ADRs (serverless, autenticação, idempotência, tenancy), OpenAPI, modelo de dados e plano de testes com base neste PRD. Registrar divergências em decisões.md.
3. Executar E0 e desenvolver núcleo com fake em paralelo quando apropriado. Não declarar provider real funcional sem evidência.
4. Implementar em pequenas entregas revisáveis; usar os scripts e quality gates existentes. Registrar riscos e resultados em memória/checkpoints do DevTeam.
5. Entregar código MyBP, executor Go, IaC, migrations, testes, documentação local/deploy, relatório de segurança e benchmark. Não provisionar produção ou inserir credenciais sem autorização.

## 18. Decisões propostas e pendências

Decisões adotadas para reduzir escopo: uma conexão por tenant/provider, importação de colaboradores inicialmente em prévia, operação de ponto somente leitura, frequência padrão 30 min, uma fila Standard e uma Lambda, sem novo banco. Precisam de validação de produto: quais telas/campos de ponto do MyBP receberão os dados, fonte de verdade por campo, volumes e latência desejada, política de retenção e permissões. Bloqueio externo: disponibilidade e autorização do login automatizado do Pontomais e capacidades reais. Nenhuma integração externa foi testada durante a elaboração deste PRD.
