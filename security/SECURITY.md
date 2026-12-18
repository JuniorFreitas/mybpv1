# Política de Segurança — MyBPIN

## 1. Escopo e Princípios

O **MyBPIN** é uma plataforma multi-tenant de Gestão de RH sujeita à **LGPD** (incluindo dados pessoais sensíveis de saúde/ASO/CID — Art. 11) e controles críticos de aprovação corporativa.

Princípios obrigatórios:
- **Isolamento Multi-Tenant Fail-Closed**: toda leitura, gravação, exportação, download e exclusão de dados ou arquivos deve validar `empresa_id` de forma estrita.
- **Menor Privilégio e RBAC com Teto de Empresa**: papéis de clientes nunca podem conceder habilidades acima do papel `master` da própria empresa nem alterar papéis `master` ou de outros tenants.
- **Segurança por Padrão (Secure by Default)**: cookies `HttpOnly` + `Secure` em produção, sessão criptografada, DomPDF sem `enable_php`/`enable_javascript`/`enable_remote` irrestrito, sanitização de HTML por allowlist estrita.
- **Zero Segredos ou PII no Repositório e em Logs**: nunca commitar `.env*`, chaves, planilhas ou CSVs de clientes, nem enviar PII para Telegram/logs.
- **Testes Exclusivamente em Memória**: toda suíte de testes de segurança e regressão roda em SQLite `:memory:` (`phpunit.xml`).

## 2. Classificação de Severidade e SLA de Correção

| Prioridade | Severidade | Critérios | SLA Recomendado |
|---|---|---|---|
| **P0** | Crítica | Bypass de auth/MFA, escalonamento para admin/cross-tenant, RCE/Command Injection, exposição pública de PII/LGPD, exclusão arbitrária de arquivos | Imediato (bloqueia CI/deploy) |
| **P1** | Alta | IDOR intra/cross-tenant, SSRF, Stored XSS, bypass de fluxo de aprovação, contaminação de worker em fila | Até 7 dias (bloqueia CI/deploy se confirmada) |
| **P2** | Média | Rate limiting ausente em fluxos sensíveis, exposição de dados em logs, headers/cookies incompletos, dependências com CVEs alcançáveis | Até 30 dias |
| **P3** | Baixa | Endurecimento de defesa em profundidade, pinning de imagens/actions, higienização de rotas legadas | Até 90 dias |
| **P4** | Informativa | Observações arquiteturais e melhorias contínuas | Backlog |

## 3. Security Quality Gate e Política de Exceções

O Quality Gate (`security/policies/quality-gate.json`) bloqueia automaticamente pipelines (`--mode CI`) quando:
- Houver **qualquer vulnerabilidade `P0` ou `P1` com status `open` e explorabilidade `Confirmada`** sem exceção válida.
- Houver introdução de **novos achados críticos/altos** ausentes da baseline aprovada (`security/baselines/`).

**Exceções** só são aceitas quando registradas em `security/policies/quality-gate.json` contendo obrigatoriamente:
- `vulnerability_id`
- `justification` (justificativa técnica e controles compensatórios)
- `owner` (responsável nomeado)
- `expires_at` (data ISO-8601 com prazo máximo de 90 dias; exceções expiradas falham o gate)

## 4. Execução Contínua

```bash
# Modo rápido (alterações recentes, segredos, checks críticos e suíte de segurança)
./security/scripts/security-audit.sh --mode QUICK

# Auditoria completa (SAST estático, SCA composer/npm, configs, testes e relatório)
./security/scripts/security-audit.sh --mode FULL

# Verificação de correções (suíte PHPUnit de segurança + bundle check)
./security/scripts/security-audit.sh --mode VERIFY

# Pipeline CI não interativo com Security Quality Gate
./security/scripts/security-audit.sh --mode CI
```

## 5. Reporte de Vulnerabilidades

Qualquer vulnerabilidade descoberta deve ser reportada exclusivamente pelos canais internos seguros da equipe de engenharia/segurança, sem incluir credenciais reais ou dados pessoais de titulares (LGPD) em tickets ou relatórios.
