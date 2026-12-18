# Threat Model — MyBPIN (STRIDE & Fronteiras de Confiança)

Data de referência: `2026-12-14`
Aplicação: MyBPIN v2.3.2 (Laravel 12 / PHP 8.3–8.5 / Vue 3 / MySQL / Redis / Horizon / S3 / ECS)

## 1. Fronteiras de Confiança (Trust Boundaries)

```mermaid
flowchart LR
    Internet["Internet / Usuários & Candidatos"] -->|HTTPS / Traefik| Nginx["Nginx Rootless + PHP-FPM"]
    Nginx --> WebApp["Laravel Web Session + MFA + RBAC"]
    Nginx --> PublicPortals["Portais Públicos (Vagas BFF, Provas, Pré-Admissão, Carta Oferta, Assinatura)"]
    Nginx --> ApiLegacy["APIs Legadas (/api/login, /api/usuarios, X-API-TOKEN v1/v2/SGI)"]
    Nginx --> ApiV3["API v3 (OAuth2 client_credentials + Sanctum Scopes)"]
    WebApp --> DB[("MySQL Multi-Tenant (empresa_id)")]
    WebApp --> Redis[("Redis (Cache, Sessions, Queues)")]
    Redis --> Horizon["Horizon Workers (Exports, Emails, Imports)"]
    WebApp --> S3[("AWS S3 (Discos Privados & Legados Públicos)")]
    WebApp --> External["Integrações Externas (SGI, ZapDynamus, Gemini, ReceitaWS, Telegram)"]
    CI["GitHub Actions (OIDC)"] -->|Deploy ECS| AWS["AWS ECR / ECS / SSM"]
```

## 2. Ativos Mais Sensíveis

1. **Dados Pessoais e Sensíveis (LGPD Art. 5º e Art. 11)**: CPF, RG, PIS, CNH, endereços, dados bancários, ASOs/exames médicos, afastamentos com CID, dossiês de colaboradores, currículos.
2. **Isolamento Multi-Tenant (`empresa_id`)**: separação estrita entre centenas de empresas clientes e a empresa plataforma MyBP (`MYBP_EMPRESA_ID = 100`).
3. **Fluxos de Aprovação Corporativa**: admissões, demissões, férias, transferências, mudanças de cargo, valores extras e CIH (impacto financeiro e trabalhista).
4. **Identidades e Credenciais**: sessões web + MFA, tokens Sanctum, `X-API-TOKEN`, credenciais OAuth2 API v3, `APP_KEY`, AWS IAM Roles/SSM.
5. **Documentos Assinados Digitalmente e Armazenamento S3**: integridade probatória de contratos, cartas-oferta e termos assinados.

## 3. Análise STRIDE por Superfície

| Ameaça (STRIDE) | Vetores Identificados na Auditoria | Mitigação Aplicada / Planejada |
|---|---|---|
| **Spoofing** | Bypass de MFA/reCAPTCHA/lockout em `POST /api/login`; senhas padrão previsíveis (`Sistema::SenhaCpf` = 6 dígitos do CPF); `PesquisaClimaController::autenticar` sem throttle/regenerate; OIDC trust wildcard `repo:*` | `/api/login` endurecido (bloqueia MFA/CANDIDATO/API, throttle, sem plaintext `api_token`); `IntegraSgiMybpController` não sobrescreve senha existente; `PesquisaClimaController` com throttle + regenerate; migração de `SenhaCpf` e OIDC trust documentados para aprovação |
| **Tampering** | Mass assignment de autoaprovação em 7 módulos de Movimentação e Requisição de Vaga; `PapeisController` permitindo auto-concessão de habilidades acima do `master`; `UserController` aceitando `grupo_id=1`; `anexosDel` excluindo `Arquivo` cross-tenant; `PesquisaClimaController::store` confiando em `feedback_id`/`cliente_id` do cliente | `MovimentacaoPayloadGuard`; teto de habilidades em `PapeisController`; validação de `grupo_id`/`grupo_cloud_id` em `UserController`; guarda multi-tenant em `Arquivo::excluir`/`excluirAnexoDoRegistro`; derivação server-side em `PesquisaClimaController` |
| **Repudiation** | Autoaprovação forjando `user_aprovacao_id` / `rh_aprovacao_id`; impersonação sem regeneração de sessão; ações em lote (`atualizacaoStatus`) sem `authorize()` | Bloqueio de campos de auditoria no payload; `authorize('privilegio_aprovar_por_gestor')` em `atualizacaoStatus` e `aprovarGestor`; `session()->regenerate()` em `simularUsuario` e `recuperaSenhaPost` |
| **Information Disclosure** | Planilha real de RH exposta em `public/importacao_ferias_pillar.xlsx` + Vite copiando `public/` para `public/js/`; PII em CSVs no Git e ausentes do `.dockerignore`; `OcorrenciaController::download` servindo `DISCO_CLOUD`; `PontoEletronicoController::fotoShow` servindo qualquer disco; IDOR em `PosAdmissao`, `ParecerRh`, `Filial`, `TreinamentoEvento`; `CarteiraImagemCache` path traversal; DomPDF SSRF (`isRemoteEnabled` sem `allowed_remote_hosts`); PII enviada ao Telegram | Arquivo removido de `public/`; `publicDir: false` no Vite; `.dockerignore` expandido; `OcorrenciaController`/`PontoEletronicoController`/`DocumentoAssinaturaController` isolados; `realpath()` em `CarteiraImagemCache`; `config/dompdf.php` com `allowed_remote_hosts`; Telegram em `level=error` sem PII; purga de histórico Git e discos S3 legados documentados para aprovação |
| **Denial of Service** | `PapeisController::ativaDesativa` cross-tenant deslogando usuários de outro tenant; `api-externa-token` throttle por `client_id` sem IP; `POST /publico/cnpjbusca` sem throttle/timeout; `orderBy` sem allowlist gerando 500; dependências com ReDoS/quadrático (`nesbot/carbon`, `predis/predis`, `laravel/framework`) | Isolamento em `PapeisController`; throttle `client_id|ip` em `api-externa-token`; throttle + timeout cURL em `cnpjbusca`; allowlist de `orderBy`; atualização de dependências recomendada |
| **Elevation of Privilege** | Bypass de `Sanctum` `TransientToken` via `Referer: https://localhost/` permitindo qualquer usuário chamar `/api/usuarios` e `/api/habilidades`; `CloudController` `g/clouds/cadastro/*` sem `authorize()`; `CihController::aprovar` bypass de RH via `resposta_rh`; Command Injection em GitHub Actions (`deploy-prod.yml`/`deploy-homol.yml`) | `SanctumAbilityGuard` + `config/sanctum.php` hardened; `authorize('cloud_cadastro*')` restaurado; verificação de `privilegio_aprovar_por_rh`/`privilegio_gestao_rh` em `CihController`; passagem segura via `env:` + regex em `ci-resolve-latest-image.sh` |
