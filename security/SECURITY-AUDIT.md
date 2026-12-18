# Relatório Consolidado de Auditoria de Segurança — MyBPIN

- **Audit ID**: `MYBP-AUDIT-2026-12-14`
- **Data**: `2026-12-14`
- **Alvo**: Repositório MyBPIN (`v2.3.2`) — Sistema de Gestão de RH Multi-Tenant
- **Referências**: OWASP Top 10, OWASP API Security Top 10, OWASP ASVS, MITRE CWE, LGPD, GitHub Security Advisories (`composer audit` / `npm audit`)

> **Declaração de escopo e não-absolutismo:** Nenhuma auditoria comprova ausência total de vulnerabilidades. Este relatório registra o inventário analisado, as vulnerabilidades confirmadas e potenciais, as correções aplicadas e validadas, os riscos residuais e as limitações explícitas de cobertura.

---

## 1. Resumo Executivo

| Métrica | Quantidade |
|---|---:|
| **Vulnerabilidades catalogadas** | **22** |
| **Remediadas e validadas nesta execução** | **15** (8 P0, 5 P1, 2 P2) |
| **Abertas aguardando aprovação (arquitetura/destrutivo/produto/AWS)** | **5** (2 P0, 3 P1) |
| **Backlog de endurecimento (P2/P3)** | **2** (1 P2, 1 P3) |
| **Novos testes automatizados de segurança (SQLite `:memory:`)** | **14 testes / 64 asserções (100% OK)** |
| **Regressões introduzidas na suíte existente (919 testes)** | **0** (Baseline: 6 erros / 7 falhas → Pós: 6 erros / 7 falhas; Total: 933 testes / 3.229 asserções) |

---

## 2. Inventário da Superfície de Ataque

- **Backend**: Laravel `^12.0` (PHP `^8.3`, runtime local PHP `8.5.12`), Sanctum `^4.0`, Horizon `^5.47`, Reverb `^1.0`, DomPDF `^3.0`, Maatwebsite Excel `^4.0`, Flysystem S3 v3, Spatie Activitylog `^4.0`.
- **Frontend**: Vue `3.5.43`, Vite `6.4.1`, Axios `1.20.0`, Bootstrap `4.6.2`, jQuery `3.7.1`, TinyMCE Vue `6.3.0`, pdfjs-dist `6.4.299`.
- **Superfícies mapeadas**:
  - `routes/web.php` (1.874 linhas): sessão web + MFA + reCAPTCHA + `CarregaHabilidades`, portais públicos (`/provas`, `/{apelido}/documentos`, `/{apelido}/carta-oferta`, `/{apelido}/assinatura`, `/pesquisaclima`, `/publico/portal-vagas/*`, `/verificacao-assinatura`).
  - `routes/api.php` (331 linhas): Sanctum legado (`/api/login`, `/api/usuarios`, `/api/habilidades`), integrações `X-API-TOKEN` (`v1`, `v2/integracao`, `cbos`, `sgi`, `whatsapp`), API v3 (`OAuth2 client_credentials` + escopos + UUIDs HMAC-SHA256).
  - `routes/channels.php` (73 linhas): canais privados Broadcast com validação de `empresa_id`.
  - **Storage & PDF**: 20+ discos em `config/filesystems.php`, geração de PDF via DomPDF + FPDI, exportações X-Accel via Horizon.
  - **Infraestrutura & CI/CD**: `Dockerfile` rootless (`USER 101:101`), `.deploy/nginx/default.conf`, `.deploy/php/`, `docker-compose*.yml`, `.github/workflows/deploy-{prod,homol}.yml`, `.github/actions/aws-auth/action.yml`, `.deploy/iam-oidc-trust-policy.json`.

---

## 3. Controles Positivos Verificados (Sem Falsos Positivos)

- **API v3 (`ApiExterna*`)**: `client_secret` com `Hash::check`, tokens Sanctum com TTL de 60 min, `User::API` obrigatório, escopos granulares, IDs opacos HMAC-SHA256 com `hash_equals`, rate limit dedicado.
- **CSRF & CORS**: `VerifyCsrfToken::$except = []`; `config/cors.php` rejeita wildcard com credenciais.
- **MFA & OTP Públicos**: uso de CSPRNG, `hash_equals`, lockout de 5 tentativas / 15 min, cookie `mfa_device_trust` criptografado.
- **Canais Broadcast, Horizon, Cloud & Pré-Admissão**: `routes/channels.php` e `HorizonServiceProvider` validam `empresa_id`/perfil; `AjudaController::asset` usa contenção `realpath()`; `AnexoPreAdmissaoAcessoService` valida sessão OTP e URL assinada.
- **Zero `$guarded = []`**, zero `exec`/`shell_exec`/`eval`/`unserialize` com entrada de usuário em `app/`, zero XXE.

---

## 4. Tabela Consolidada de Vulnerabilidades

| ID | Prio | Status | Explorabilidade | CWE | Componente | Resumo |
|---|---|---|---|---|---|---|
| **VULN-001** | P0 | **Remediada** | Confirmada | CWE-863 | Sanctum / `TemHabilidade` | Bypass via `TransientToken` (`Referer: https://localhost/`) permitindo escalonamento em `/api/usuarios` e `/api/habilidades` |
| **VULN-002** | P0 | **Remediada** | Confirmada | CWE-269 | `PapeisController` / `UserController` / `CloudController` / `WhatsappConfigController` | Escalonamento RBAC (teto de habilidades ausente, `Papel` cross-tenant/master, `grupo_id=1`, `cloud_cadastro` comentado, `empresa_id` em WhatsApp) |
| **VULN-003** | P0 | **Remediada** | Confirmada | CWE-639 | `OcorrenciaController` / `PontoEletronicoController` / `AssinaturaDigital` | Download não autorizado de `DISCO_CLOUD`, leitura cross-tenant multi-disco em `fotoShow`, attach arbitrário de `Arquivo` e PDFs cross-tenant na assinatura |
| **VULN-004** | P0 | **Remediada** | Confirmada | CWE-639 | `Arquivo` / 15+ Controllers (`anexosDel`) | Exclusão arbitrária cross-tenant de arquivos (`Arquivo::find()->excluir()`), precedência SQL em `anexoDelete` e sanitização em `anexoThumb` |
| **VULN-005** | P0 | **Remediada** | Confirmada | CWE-915 | Movimentação / Férias / Requisição de Vaga / CIH | Autoaprovação por Mass Assignment (`$request->all()`), aprovação em lote (`atualizacaoStatus`) e `aprovarGestor` sem `authorize()`, bypass RH em `CihController::aprovar`, stack trace em `FeriasPrevistaController` |
| **VULN-006** | P0 | **Remediada** | Confirmada | CWE-79 | Sanitizadores HTML / Blade / Vue / DomPDF | Bypass de `strip_tags()` e regex (`CartaOfertaTemplateRenderer`, `WeeklyReportHtml`, `AniversarianteMensagemRenderer`, `SafeHtmlSanitizer`), `{!! !!}` em `cart_treinamento`, `document.write()` em `ControleUsuarios.vue`, DomPDF sem `config/dompdf.php` (SSRF) |
| **VULN-007** | P0 | **Remediada** | Confirmada | CWE-538 | `public/` / Vite / `.dockerignore` / Nginx | Planilha real de RH (`importacao_ferias_pillar.xlsx`, 392 linhas) em `public/`, Vite copiando `public/` em `public/js/` (`public/js/index.php`), lacunas no `.dockerignore` e scanner de bundle |
| **VULN-008** | P0 | **Remediada** | Confirmada | CWE-78 | GitHub Actions (`deploy-*.yml`, `aws-auth`) | Command Injection via `${{ steps.image.outputs.image_tag }}` e `${{ inputs.role-arn }}` em shell com credenciais AWS |
| **VULN-009** | P0 | **Remediada** | Confirmada | CWE-434 | `PontoEletronicoController::store` | Upload irrestrito de extensão/MIME via data-URI (SVG/HTML) em storage público |
| **VULN-011** | P0 | **Remediada** | Confirmada | CWE-306 | `Api\LoginController` / `AlterarSenha` / `UserController` | Bypass de MFA/lockout/Papel/troca de senha em `/api/login`, token em texto plano em `users.api_token`, falta de revogação de tokens e `session()->regenerate()` |
| **VULN-010** | P1 | **Remediada** | Confirmada | CWE-639 | `PosAdmissao`, `ParecerRh`, `Filial`, `Clientes`, `AvaliacaoPublica`, `PesquisaClima`, `TreinamentoEvento`, `CurriculosSelecionados`, `Avaliacao` | IDOR cross-tenant e manipulação de IDs em models sem escopo global |
| **VULN-012** | P1 | **Remediada** | Altamente provável | CWE-362 | Horizon Workers / `AppServiceProvider` | Contaminação de contexto `Auth::loginUsingId()` entre jobs de tenants distintos em workers persistentes |
| **VULN-013** | P1 | **Remediada** | Confirmada | CWE-22 | `CarteiraImagemCache` / `CartaOfertaGerencialController` / `AssinaturaDigitalService` | Path Traversal em `imagemPublicaParaBase64`, Path-Traversal SSRF com token SGI em `requestSgi` e IP não validado em geolocalização |
| **VULN-020** | P1 | **Remediada** | Confirmada | CWE-521 | `IntegraSgiMybpController` | Sobrescrita de senha de usuário existente para `SenhaCpf` na re-integração SGI |
| **VULN-014** | P2 | **Remediada** | Confirmada | CWE-16 | Configs / Headers / Logs / API / Docker Compose | `SecureHeaders` global + HSTS Nginx, `session.encrypt`/`secure`, Telegram `level=error` sem PII, Reverb `allowed_origins`, `ApiToken` scopes + `route('empresa_id')`, throttle em rotas públicas, allowlist `orderBy`, `127.0.0.1` no `docker-compose` |
| **VULN-015** | P0 | **Aberta (Aprovação)** | Confirmada | CWE-284 | `config/filesystems.php` (AWS S3) | 17+ discos sensíveis de RH/saúde (ASO, afastamentos, dossiês) com `visibility => 'public'` |
| **VULN-016** | P0 | **Aberta (Aprovação)** | Confirmada | CWE-312 | Histórico Git (`scripts/`, `output/`) | Planilhas/CSVs reais com CPF, PIS, RG e CID rastreados no Git |
| **VULN-017** | P1 | **Aberta (Aprovação)** | Confirmada | CWE-521 | `Sistema::SenhaCpf` | Senha inicial determinística (6 dígitos do CPF) em contas ativas de colaboradores |
| **VULN-018** | P1 | **Aberta (Aprovação)** | Potencial | CWE-1395 | `composer.lock` / `package-lock.json` | Advisories em `predis/predis` (crítico em Cluster/Replication), `laravel/framework` (<12.77.0), `nesbot/carbon`, `guzzlehttp/guzzle`, `cross-spawn` (dev Windows) e `eslint/glob` |
| **VULN-019** | P1 | **Aberta (Aprovação)** | Potencial | CWE-269 | AWS IAM / ECS | OIDC Trust Policy com wildcard `repo:*` e `taskRoleArn` reutilizando `ecsTaskExecutionRole` |
| **VULN-021** | P2 | **Aberta** | Potencial | CWE-204 | Portal de Vagas / Headers / Supply Chain | Oráculo CPF/nascimento no Portal de Vagas; falta de CSP, `TrustHosts` e pinning SHA em Docker/Actions |
| **VULN-022** | P3 | **Aberta** | Não explorável no contexto | CWE-502 | Rotas legadas / PHP-FPM | `Crypt::decrypt()` em 6 controllers, stubs `/publico/upload` e `/publico/foto`, `GET /g/sair` e `GET /api/convocacao`, `BCRYPT_ROUNDS=10`, `disable_functions` vazio |

Detalhes completos de evidência, causa raiz, correção e risco residual de cada item estão registrados em `security/VULNERABILITIES.json` e `security/REMEDIATION.md`.

---

## 5. Resultados de Validação e Testes

1. **Nova suíte de segurança (`DevTeamSecurityAuditRemediationTest`)**: `14 tests, 64 assertions — OK` (SQLite `:memory:`).
2. **Suítes direcionadas de regressão (Auth, MFA, Tenant, WhatsApp, CBO, API v3, Assinatura, Carteira, Sanitizadores)**: `89 tests, 328 assertions — OK`.
3. **Suíte completa PHPUnit (933 testes)**: `Tests: 933, Assertions: 3229, Errors: 6, Failures: 7` (idêntica à linha de base de 6 erros / 7 falhas pré-existentes antes das alterações — **0 regressões**).
4. **Verificação de segurança de bundle frontend (`node scripts/assert-frontend-bundle-safe.mjs`)**: `OK: bundle frontend sem padrões de secret (3548 arquivos)`.

---

## 6. Limitações Explícitas e Lacunas de Cobertura

- **Ferramentas ausentes no ambiente local**: `semgrep`, `trivy`, `gitleaks`, `osv-scanner`, `hadolint`, `phpstan` e `OWASP ZAP` não estavam instalados; a auditoria compensou com revisão profunda orientada por 4 auditores especializados, `composer audit`, `npm audit`, testes automatizados PHPUnit e script contínuo nativo (`security/scripts/security-audit.sh`).
- **DAST / Staging ao vivo**: não foram executados testes dinâmicos contra ambiente de produção ou staging externo; toda validação ocorreu localmente em ambiente isolado com SQLite `:memory:`.
- **Ambiente AWS real**: políticas IAM efetivas, ACLs de bucket S3, Security Groups, Traefik e Task Definitions ativas no console AWS não são inspecionáveis a partir do repositório local (somente os manifests `.deploy/` foram analisados).
- **Secrets reais**: `.env`, `.env.prod`, `.env.homol` e arquivos contendo PII de clientes não foram lidos nem expostos; uma varredura completa do histórico Git com `gitleaks` é recomendada quando instalado em CI.
- **Endpoints legados secundários**: ~15 endpoints secundários de `anexoShow`/`anexoDownload` ainda delegam para `Arquivo::anexoShow` sem checagem de pivot (a proteção estrutural de exclusão cross-tenant já está ativa em `Arquivo::excluir()`).
