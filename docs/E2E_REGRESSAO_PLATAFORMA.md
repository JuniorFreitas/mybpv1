# Regressão E2E — Plataforma MyBPIN (Playwright)

Suíte reutilizável de smoke + asserts de telas críticas. Complementa o módulo WhatsApp em [`WHATSAPP_PLAYWRIGHT_TESTES.md`](./WHATSAPP_PLAYWRIGHT_TESTES.md).

---

## 1. Pré-requisitos

| Item | Valor |
|------|-------|
| App | `http://localhost:8000` (`PLAYWRIGHT_BASE_URL`) |
| Node | >= 24 |
| Sessão | `playwright/.auth/user.json` (gitignored) |
| Usuário sugerido | Suporte com menu completo (ex.: empresa 104) |

```bash
npm install
npx playwright install chrome

# Login (manual no Inspector OU env)
npm run test:e2e:regressao:login

# Auto-login (sem pause)
PLAYWRIGHT_FORCE_LOGIN=1 PLAYWRIGHT_LOGIN='seu.login' PLAYWRIGHT_PASSWORD='***' \
  npm run test:e2e:regressao:login

# Regressão (headless) — P0+P1
npm run test:e2e:regressao

# Regressão COMPLETA — P0+P1+P2 (inventário inteiro)
npm run test:e2e:regressao:completa

# Regressão headed
npm run test:e2e:regressao:headed

# Plataforma (regressão + WhatsApp)
npm run test:e2e:plataforma
```

---

## 2. Estrutura

```text
tests/e2e/regressao/
  auth.setup.ts          # login → storageState
  helpers.ts             # ROTAS_REGRESSAO (~129) + expectPaginaOperacional
  smoke.rotas.spec.ts    # 1 caso por rota (P0+P1; +P2 com PLAYWRIGHT_COMPLETA=1)
  admissao.spec.ts       # UI Processo / Pré / Pós / Histórico / Exames
  planejamento.spec.ts   # Movimentação + Req vaga + abas
  recrutamento.spec.ts
  entrevistas.spec.ts
  treinamentos.spec.ts
  relatorios.spec.ts
  administracao.spec.ts
  operacional.spec.ts    # ocorrências / chamados / cloud
  controle-ponto.spec.ts
  cadastros.spec.ts
  aprovacao-extra.spec.ts
  seguranca-idor.spec.ts  # IDOR/BOLA / público / prova / usuários (2026-12-14)
```

Project Playwright: `regressao-chrome` (depende de `setup`).

Inventário exportado: `output/playwright/rotas-regressao-completa.json`.

---

## 3. Catálogo de casos

### 3.1 Smoke de rotas (`smoke.rotas.spec.ts`)

Cada ID em `ROTAS_REGRESSAO` (`helpers.ts`):

| Prioridade | Critério de aceite |
|------------|--------------------|
| P0 | Abre autenticado, HTTP &lt; 500, sem redirect para `/g/login` |
| P1 | Idem; `permitirNegado` anota 403 sem falhar |
| P2 | Incluído com `PLAYWRIGHT_COMPLETA=1` ou `PLAYWRIGHT_INCLUIR_P2=1` |

Cobertura atual do inventário: **~129 rotas** (P0≈29 / P1≈45 / P2≈55) — admissão, planejamento, recrutamento, entrevistas, cadastros, avaliações/performance, administração, treinamentos, cloud, ocorrências, relatórios, financeiro, controle de ponto.

IDs P0 (resumo): `AUTH-01`, `ADM-01…05/07/09`, `PLA-01/02/04…08`, `REC-01/02`, `ENT-01/03`, `CAD-01…06`, `CFG-01/02`, `TRE-02`, `OPS-01`.

### 3.2 Admissão

| ID | Cenário | Esperado |
|----|---------|----------|
| ADM-UI-01 | Processo | Filtros + heading Processo |
| ADM-UI-02 | Pré-admissão | Conteúdo pré-admissão |
| ADM-UI-03 | Pós-admissão | Listagem pós |
| ADM-UI-04 | Histórico | Tela histórico |
| ADM-UI-05 | Controle exames | Exame/ASO |

### 3.3 Planejamento

| ID | Cenário | Esperado |
|----|---------|----------|
| PLA-UI-01 | Hub movimentação | Abas/textos movimentação |
| PLA-UI-02 | Req. vaga | Listagem |
| PLA-UI-03…06 | Férias / Demissão / Transferência / Valor extra | Listagens |

### 3.4 Recrutamento / Cadastros / Aprovação Extra

| ID | Cenário |
|----|---------|
| REC-UI-01/02 | Lista + filtros |
| CAD-UI-01…03 | Centro custo, vagas, docs pré |
| CFG-UI-01 | Config aprovação extra |

### 3.5 Segurança IDOR/BOLA (`seguranca-idor.spec.ts`)

| ID | Cenário | Esperado |
|----|---------|----------|
| SEC-E2E-01 | `/publico/lista-vagas` autenticado | 200 + array `vagas` |
| SEC-E2E-02 | idem anônimo | 401 |
| SEC-E2E-03 | `empresa_id` forçado na query | 200/404; sessão intacta |
| SEC-E2E-04/05 | `centro-custos` auth / anônimo | 200 / 401 |
| SEC-E2E-06 | `/g/usuarios` | ok ou 403 anotado |
| SEC-E2E-07 | portal `cadastra-curriculo` anônimo | &lt; 500 |
| SEC-E2E-08 | `prova/get-simulado` sem sessão | 403/404/419 |
| SEC-E2E-09 | dashboard + centro custo | smoke pós-hardening |

PHPUnit complementar: `SegurancaIdorRegressaoTest`, `UsuarioIdorTenantTest`, `PortalVagasBffIdorTest`, `PublicoListaVagasTest`, `SimuladoRespostaHiddenTest`.

---

## 4. Extensão (próximos ciclos)

1. Adicionar rota em `ROTAS_REGRESSAO` + ID no catálogo.
2. Specs de fluxo (criar/editar) só com fixtures isoladas — nunca em massa na base compartilhada.
3. Deep WhatsApp permanece em `tests/e2e/whatsapp`.
4. CI: job com `PLAYWRIGHT_LOGIN`/`PASSWORD` em secrets + `npx playwright test --project=regressao-chrome`.

---

## 5. Evidências

- Relatório HTML: `output/playwright/report`
- Falhas: screenshot/vídeo em `output/playwright/test-results`
- Inventário: `output/playwright/rotas-regressao-completa.json`
- Smoke HTTP autenticado (Coimbra / Cursor Browser, 2026-12-14): `output/playwright/smoke-http-coimbra-completo.json`
- Task harness: `.harness/backlog/QA-004.md`

### 5.1 Smoke multi-tenant 2026-12-14 (resumo)

Inventário page-like completo: **241 rotas** (`output/playwright/inventario-paginas-completo.json`).  
Login local (só `APP_ENV=local` + debug): `GET /__local/smoke-login/{userId}`.

| Tenant | Perfil smoke | Rotas | OK | 403 | 5xx | Exc. |
|--------|--------------|------:|---:|----:|----:|-----:|
| **BPSE** (104) | suporte local | 241 | 192 | 20 | 22 | 7 |
| **CMPC** (40568) | usuário tenant | 241 | 146 | 72 | 19 | 4 |
| **Montisol** (63122) | usuário tenant | 241 | 145 | 69 | 24 | 3 |
| Coimbra (111969) | admin tenant | 128* | 98 | 27 | 3 | 0 |

\* Coimbra rodou inventário anterior (~129); BPSE/CMPC/Montisol usaram inventário completo 241.

Artefatos: `smoke-http-bpse-completo.json`, `smoke-http-cmpc-completo.json`, `smoke-http-montisol-completo.json`, `smoke-http-multi-tenant-comparativo.json`.

**5xx comuns aos 3 tenants (BPSE+CMPC+Montisol)** — prioridade de correção:

- `/g/cloud`, `/g/cloud/novo`, `/g/itenscloud`, `/g/itenscloud/novo`
- `/g/cadastro/assinaturacarteira` (+ `/novo`)
- `/g/cadastro/pcmso/novo`
- `/g/cadastro/areas/novo`
- Vários `/novo` de avaliações e movimentação prevista

BPSE confirma menu mais amplo (ponto, financeiro, weekly report, docs assinatura, etc.) e menor taxa de 403.

PHPUnit segurança IDOR (2026-12-14): **20 passed**.

Playwright headless: renovar sessão (`npm run test:e2e:regressao:login`) — `playwright/.auth/user.json` expirou (cookie de 2026-06).

## 6. Nota sobre Movimentação

As URLs `.../ferias-prevista`, `demissao-prevista`, `transferencia-prevista`, `valor-extra-prevista`, `admissoes-prevista`, `intermitente-fixo-prevista`, `mudanca-cargo` redirecionam para o hub `/g/planejamento/movimentacao` (listagem SPA). O smoke aceita esse redirect.
