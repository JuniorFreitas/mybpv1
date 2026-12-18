# Log de Remediações — Auditoria MyBPIN (2026-12-14)

## 1. Correções Estruturais e Definitivas Aplicadas (15 vulnerabilidades remediadas)

### Novos componentes reutilizáveis de segurança
- `app/Support/SanctumAbilityGuard.php` — Guarda unificada que bloqueia escalonamento via Sanctum `TransientToken` (sessões stateful) validando habilidades contra o `Papel` real e ativo do usuário no mesmo tenant.
- `app/Support/MovimentacaoPayloadGuard.php` — Filtro centralizado que remove todos os campos de aprovação, auditoria, status e `empresa_id` de payloads de cadastro/edição de Movimentação e Requisição de Vaga + validação de enum `aprovado|reprovado`.
- `config/dompdf.php` — Configuração endurecida do DomPDF (`enable_php => false`, `enable_javascript => false`, `enable_remote => false`, `allowed_remote_hosts` estrito contra SSRF).
- `tests/Feature/Security/DevTeamSecurityAuditRemediationTest.php` — Suíte automatizada com 14 testes e 64 asserções (SQLite `:memory:`) validando cada remediação crítica/alta.

### Arquivos modificados por frente de correção

1. **Autenticação, Sanctum & APIs (`VULN-001`, `VULN-011`, `VULN-014`)**
   - `config/sanctum.php` (stateful domains via env — vazio em prod por padrão; expiração padrão `1440` min)
   - `app/Http/Middleware/TemHabilidade.php` (`SanctumAbilityGuard` + ordem segura de checagem nula)
   - `app/Http/Requests/Api/StoreUsuarioApiRequest.php`, `UpdateUsuarioApiRequest.php`, `StoreHabilidadeApiRequest.php`, `UpdateHabilidadeApiRequest.php`
   - `app/Http/Controllers/Api/UsuarioController.php` (allowlist `ordemCampo`/`ordem`, validação de `papel_id` sem `master`, remoção de `$e->getMessage()`)
   - `app/Http/Controllers/Api/HabilidadeController.php` (restrição de mutação global ao tenant `MYBP_EMPRESA_ID`, allowlist `ordem`)
   - `app/Http/Controllers/Api/LoginController.php` (bloqueio MFA/CANDIDATO/API/Papel inativo/needsPasswordReset, rate limiter, resposta uniforme 401, sem gravação em texto plano em `users.api_token`)
   - `app/Http/Middleware/ApiToken.php` (checagem de `$request->route('empresa_id')`)
   - `routes/api.php` (`throttle:10,1` em `/api/login`; escopos explícitos `apitoken:v1`, `apitoken:cbo`, `apitoken:sgi`)
   - `app/Providers/RouteServiceProvider.php` (`api-externa-token` com chave `client_id|ip`)
   - `app/Http/Controllers/AlterarSenhaController.php` (revogação de tokens Sanctum + regeneração de sessão)
   - `app/Http/Controllers/UserController.php` (validação de `grupo_id`/`grupo_cloud_id` por tenant e `master=false`, `session()->regenerate()` em `simularUsuario` e `recuperaSenhaPost`, transação + `lockForUpdate` + revogação de tokens no reset)

2. **RBAC & Controle de Acesso (`VULN-002`, `VULN-010`)**
   - `app/Http/Controllers/PapeisController.php` (`garantirPapelDaEmpresa`, proteção de `master`, teto de habilidades pelo papel `master` da empresa)
   - `app/Http/Middleware/CarregaHabilidades.php` e `app/Models/User.php` (validação de `empresa_id` do `Papel`)
   - `app/Http/Controllers/CloudController.php` (restauração de `authorize('cloud_cadastro*')` + filtro de usuários do mesmo tenant em `updateCloud`)
   - `app/Http/Controllers/WhatsappConfigController.php` (`MYBP_EMPRESA_ID` exigido para trocar `empresa_id`)
   - `app/Http/Controllers/PosAdmissaoController.php`, `ParecerRhController.php`, `FilialController.php`, `ClientesController.php`, `AvaliacaoPublicaController.php`, `PesquisaClimaController.php`, `TreinamentoEventoController.php`, `CurriculosSelecionadosController.php`, `AvaliacaoController.php`
   - `app/Http/Controllers/Api/IntegraSgiMybpController.php` (não sobrescreve senha existente com `SenhaCpf`; removida exfiltração de PII ao Telegram)

3. **Arquivos, Uploads, Downloads e Path Traversal (`VULN-003`, `VULN-004`, `VULN-009`, `VULN-013`)**
   - `app/Models/Arquivo.php` (`pertenceAEmpresa`, `excluirAnexoDoRegistro`, `anexarTemporarioDoUsuario`, guarda multi-tenant em `excluir`/`apagaAnexo`, correção de precedência SQL e sanitização em `anexoDelete`/`anexoThumb`)
   - `app/Http/Controllers/OcorrenciaController.php`, `PontoEletronicoController.php`, `DocumentoAssinaturaController.php`, `ControleExameController.php`, `InstrutorController.php`
   - `app/Services/AssinaturaDigital/AssinaturaDigitalService.php` (tenant check em `criarEnvioComArquivoExistente` + `FILTER_VALIDATE_IP` em geolocalização)
   - `app/Services/Treinamento/CarteiraImagemCache.php` (`realpath()` containment em `public/images/carteira`)
   - `app/Http/Controllers/CartaOfertaGerencialController.php` (regex estrita no `$token` em `requestSgi`)
   - `app/Http/Controllers/Api/IntegracaoSpaMediaController.php` (`Content-Security-Policy: default-src 'none'; sandbox` em SVG)

4. **Fluxos de Aprovação (`VULN-005`)**
   - `AdmissoesPrevistaController.php`, `DemissaoPrevistaController.php`, `ValorExtraPrevistaController.php`, `TransferenciaPrevistaController.php`, `IntermitenteFixoPrevistaController.php`, `MudaCargoPrevistaController.php`, `FeriasPrevistaController.php`, `RequisicaoVagaController.php`, `CihController.php`

5. **XSS & Sanitizadores (`VULN-006`)**
   - `app/Services/CartaOferta/CartaOfertaTemplateRenderer.php`
   - `app/Support/WeeklyReportHtml.php`
   - `app/Services/Aniversariante/AniversarianteMensagemRenderer.php`
   - `app/Support/SafeHtmlSanitizer.php`
   - `app/Http/Controllers/FeedbackHistoricoController.php`
   - `resources/views/pdf/treinamento/carteira/cart_treinamento.blade.php`
   - `resources/js/components/relatorios/controleusuarios/ControleUsuarios.vue`

6. **Filas, Infraestrutura, CI/CD, Docker, Nginx e Configs (`VULN-007`, `VULN-008`, `VULN-012`, `VULN-014`)**
   - `app/Providers/AppServiceProvider.php` (`Queue::before/after/failing` -> `Auth::forgetGuards()` em filas assíncronas)
   - Remoção de `public/importacao_ferias_pillar.xlsx` e duplicatas vazadas em `public/js/`
   - `scripts/build-legacy-globals.mjs` (`publicDir: false`, `copyPublicDir: false`)
   - `scripts/assert-frontend-bundle-safe.mjs` e `scripts/load-frontend-env.mjs`
   - `.dockerignore` e `.gitignore`
   - `.github/workflows/deploy-prod.yml`, `.github/workflows/deploy-homol.yml`, `.github/actions/aws-auth/action.yml`, `.deploy/ci-resolve-latest-image.sh`
   - `.deploy/nginx/default.conf`, `bootstrap/app.php`, `config/session.php`, `config/logging.php`, `app/Services/Log/LogTelegram.php`, `config/reverb.php`, `routes/web.php`, `app/Models/Sistema.php`
   - `docker-compose.yml` e `docker-compose.dev.yml`

## 2. Itens Pendentes de Aprovação (Mudanças Arquiteturais, Destrutivas ou de Produto)

1. **`VULN-015` (S3 `visibility => 'public'` -> `'private'` em 17+ discos legados)**: exige migração coordenada de consumidores Vue que carregam `AWS_URL` direta para URLs assinadas + ativação de S3 Block Public Access na AWS.
2. **`VULN-016` (Purga de CSVs/XLSX reais de clientes no histórico Git)**: exige reescrita destrutiva de histórico (`git filter-repo`), force-push coordenado e avaliação LGPD.
3. **`VULN-017` (Substituição de `Sistema::SenhaCpf()` por onboarding com link único)**: altera o fluxo de primeiro acesso de colaboradores e requer alinhamento com RH/Produto.
4. **`VULN-018` (Atualização de dependências Composer/NPM)**: exige `composer update` (`laravel/framework`, `predis/predis`, `nesbot/carbon`, `guzzlehttp/guzzle`) e `npm audit fix` + validação em staging.
5. **`VULN-019` (AWS IAM OIDC Trust Policy & separação de ECS `taskRoleArn`)**: exige alteração na conta AWS (IAM Roles e Task Definition ativa).
