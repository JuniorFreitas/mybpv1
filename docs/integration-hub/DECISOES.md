# Decisões Arquiteturais e Divergências (`DECISOES.md`)

**Data:** 03/12/2026 | **Módulo:** MyBP Integration Hub

## 1. Registro de Alinhamento com o MyBP Real

| # | Tópico | PRD | Realidade inspecionada no MyBP | Decisão adotada |
|---|---|---|---|---|
| D01 | Localização do PRD | Referenciado no prompt como `docs/integration-hub/PRD.md` | Arquivo entregue na branch em `docs/PRD-MyBP-Integration-Hub-MVP.md` | Manter `docs/PRD-MyBP-Integration-Hub-MVP.md` intacto como fonte canônica e criar documentação técnica completa em `docs/integration-hub/` referenciando-o |
| D02 | Tipo da chave de tenant | `tenant_id` | Tabela `clientes` usa `unsignedBigInteger('id')`, usuários referenciam via `empresa_id` | Usar `tenant_id` (`unsignedBigInteger`) nas tabelas do Hub, mapeado para `auth()->user()->empresa_id` via `IntegrationTenantTrait` + `IntegrationTenantScope` (fail-closed) |
| D03 | ACL | Usar ACL/Policies existentes | MyBP usa tabela `habilidades`, `CarregaHabilidades` e middleware `can:*` + `User::MYBP_EMPRESA_ID = 100` | Criar 3 habilidades via migration (`administracao_hub_integracoes`, `administracao_hub_integracoes_operar`, `administracao_hub_integracoes_plataforma`) e proteger todas as rotas e ações por `Gate`/`can` + checagem de tenant |
| D04 | SDK AWS no PHP | SQS + SSM | `aws/aws-sdk-php` já está instalado em `vendor/` (dependência de `league/flysystem-aws-s3-v3`) | Reutilizar `Aws\Sqs\SqsClient` e `Aws\Ssm\SsmClient` atrás de interfaces (`OutboxPublisherInterface`, `CredentialStoreInterface`) sem adicionar novas dependências ao `composer.json` |
| D05 | Frontend | Seguir design system existente | MyBP usa **Vite 6** + **Vue 3.5** + Bootstrap 4.6 + `scripts/vite-entries.json` (não mais Laravel Mix) | Registrar `resources/js/g/administracao/hub-integracoes/app.js` em `scripts/vite-entries.json` e montar via `@vite` seguindo padrão das telas recentes |
| D06 | IaC | AWS SAM ou ferramenta já adotada | Projeto atual possui scripts `.deploy/` para ECS e nenhuma stack SAM/Terraform no repositório `mybp` | Adotar **AWS SAM** (`infra/integration-hub/template.yaml`) por ser nativo para Lambda `provided.al2023` ARM64 + SQS + DLQ + IAM + CloudWatch com baixa complexidade operacional |
| D07 | Área de prévia | Reutilizar staging existente ou criar `integration_import_items` | Importação existente de admissões é orientada a planilhas síncronas/jobs específicos de CIH | Criar tabela dedicada `integration_import_items` com campos mínimos, `expires_at` (TTL 7 dias), `batch_id` e isolamento por `tenant_id` |
| D08 | POC VR Pontomais (E0) | Gate obrigatório com conta autorizada e termos verificados | Não há conta de teste nem autorização formal do fornecedor disponível no ambiente local | Registrar bloqueio externo explícito em `POC_VR_PONTOMAIS.md` (NO-GO para conector real), manter `vr_pontomais` em modo fail-closed sem inventar endpoints e desenvolver/validar 100% do núcleo com `simulated_portal` |
| D09 | Ferramentas de Quality Gate PHP | Larastan e Laravel Pint compatíveis sem exigir migração | `composer.json` atual não lista `phpstan`/`pint` em `require-dev` | Executar Pint e PHPStan/Larastan sem alterar `composer.json`/`composer.lock` de produção (via instalação isolada temporária em container ou ferramenta externa) e documentar baseline no relatório final |

## 2. Pendências de Produto (para Homologação com Negócio)

1. Confirmar autorização formal e conta sandbox do **VR Pontomais** (bloqueio externo E0).
2. Definir tela/tabela destino no MyBP para efetivação futura de colaboradores aprovados a partir de `integration_import_items`.
3. Definir fonte de verdade por campo (MyBP vs Pontomais) caso sincronização de escrita ou atualização automática seja aprovada em fase futura.
4. Validar com DPO/Jurídico os prazos de retenção (proposto: 90 dias histórico, 7 dias prévia, 14 dias CloudWatch Logs).
