# MyBP Integration Hub — Documentação Técnica

Documentação de engenharia gerada pelo DevTeam (SDLC + Harness + 3A) com base no PRD canônico.

## Índice

- **PRD Canônico:** [`docs/PRD-MyBP-Integration-Hub-MVP.md`](../PRD-MyBP-Integration-Hub-MVP.md)
- **System Design Document (SDD):** [`SDD.md`](./SDD.md)
- **Decisões e Divergências:** [`DECISOES.md`](./DECISOES.md)
- **Backlog Técnico:** [`BACKLOG.md`](./BACKLOG.md)
- **Contrato OpenAPI v3 (API Interna):** [`openapi-internal-v3.yaml`](./openapi-internal-v3.yaml)
- **Relatório de POC — VR Pontomais (E0):** [`POC_VR_PONTOMAIS.md`](./POC_VR_PONTOMAIS.md)
- **Plano de Testes (19 casos obrigatórios):** [`PLANO_TESTES.md`](./PLANO_TESTES.md)
- **Segurança e LGPD:** [`SEGURANCA_LGPD.md`](./SEGURANCA_LGPD.md)
- **Runbook, Deploy e FinOps:** [`RUNBOOK_DEPLOY.md`](./RUNBOOK_DEPLOY.md)
- **ADRs:**
  - [`ADR-001` — Executor Serverless Go Lambda ARM64](./ADRs/ADR-001-serverless-lambda-arm64.md)
  - [`ADR-002` — Autenticação API Interna HMAC-SHA256 + Anti-Replay](./ADRs/ADR-002-autenticacao-servico-hmac.md)
  - [`ADR-003` — Idempotência, Lease com Fencing Token e Outbox](./ADRs/ADR-003-idempotencia-lease-fencing.md)
  - [`ADR-004` — Isolamento Multi-Tenant Fail-Closed e ACL](./ADRs/ADR-004-tenancy-isolamento-acl.md)
  - [`ADR-005` — Credenciais Write-Only via AWS SSM SecureString](./ADRs/ADR-005-credenciais-ssm-write-only.md)
