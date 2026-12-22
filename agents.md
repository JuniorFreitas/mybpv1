# AGENTS.md — MyBPIN

Guia para modelos de IA atuarem com seguranca, qualidade e performance no projeto MyBPIN.

## 1) Visao geral do projeto

- **Dominio**: Sistema de Gestao de RH (recrutamento, admissoes, treinamentos, avaliacoes, assinatura digital).
- **Stack**: Laravel 13 (PHP 8.2), Vue 3 + Laravel Mix, Docker, Horizon, Reverb/Pusher.
- **Objetivo dos agentes**: acelerar entregas mantendo padroes de seguranca, performance e confiabilidade.

## 2) Principios obrigatorios

- **Seguranca primeiro**: nunca expor segredos, nunca incluir `.env` ou credenciais em commits.
- **Performance como padrao**: evitar N+1, preferir eager-loading (`with`), indices quando necessario.
- **Confiabilidade**: qualquer mudanca deve preservar fluxos criticos de RH.
- **Observabilidade**: logs uteis e consistentes (sem dados sensiveis).

## 3) SOLID (obrigatorio em mudancas novas)

- **S** (Single Responsibility): classes/metodos devem ter um unico proposito.
- **O** (Open/Closed): prefira extensao via services/strategies sem modificar fluxos estaveis.
- **L** (Liskov): contratos e retornos devem ser compativeis quando substituir implementacoes.
- **I** (Interface Segregation): evitar interfaces genericas; dividir por responsabilidade.
- **D** (Dependency Inversion): usar abstracoes (services, repositories) para reduzir acoplamento.

## 4) DDD (orientacao obrigatoria em modulos novos)

- **Linguagem Ubiqua**: nomes de classes, services e campos devem refletir o vocabulario de RH usado no negocio.
- **Bounded Contexts**: separar contextos (ex.: Recrutamento, Treinamentos, Assinatura Digital) para evitar acoplamento.
- **Entidades e Value Objects**: usar entidades para identidade (ex.: Curriculo, ParecerRh) e VOs para regras imutaveis.
- **Servicos de Dominio**: regras complexas devem ir para services de dominio, nao controller.
- **Aplicacao vs Dominio**: controllers orquestram; dominio executa regras.

## 5) Eloquent vs Query Builder (performance primeiro)

- **Use Eloquent** quando precisar de relacoes, mutators, casts e regras de dominio.
- **Use Query Builder** quando precisar de alto volume, agregacoes pesadas, filtros complexos ou payload enxuto.
- **Regra pratica**: se a consulta envolve grandes tabelas, filtros combinados e join multiplo, prefira Query Builder.
- **Sempre** validar se ha indice para filtros (`where`, `whereIn`, `whereBetween`).
- **Soft delete obrigatorio em Query Builder**:
    - Se a tabela tiver `deleted_at`, **sempre** aplicar `whereNull('deleted_at')`.
    - Em **joins**, aplicar `whereNull('deleted_at')` em **todas** as tabelas que possuam soft delete.

## 6) Exportacao Excel (padrao CIH obrigatorio)

- Toda exportacao deve seguir o **mesmo modelo CIH**:
    - cabecalho padronizado
    - estrutura de colunas consistente
    - sanitizacao de dados sensiveis
    - fallback para campos vazios como "Nao informado"
- **Sempre via Job**: exportacao deve rodar em fila (nunca sincrono).
- **Query padronizada**: a coleta dos dados deve respeitar o padrao CIH.
- **Protecao contra duplicidade**: usar cache para impedir reprocessamento do mesmo dado.
- Evitar variacoes de layout entre exportacoes.

## 7) E-mails (padrao obrigatorio + fila)

- Todos os e-mails devem seguir o **template/padrao oficial** do projeto.
- **Envio sempre via fila** (jobs), nunca envio sincrono direto do controller.
- Logs de envio **sem dados sensiveis**.

## 8) Cache (gestao obrigatoria)

- Todo cache deve ter **TTL definido** (nunca cache infinito).
- Ao **criar, alterar ou remover** dados que impactam cache, **invalidar/atualizar** imediatamente.
- Preferir **chaves versionadas** ou **tags** quando aplicavel.
- Evitar cache duplicado de mesma fonte sem necessidade.
- Para exportacoes e jobs, usar cache para impedir reprocessamento de dados ja consumidos.

## 9) Frontend (Vue 3 obrigatorio)

- Sempre usar **Vue 3** no frontend.
- Preferir **componentes Vue** ao inves de concentrar logica/layout direto em Blade.
- **Listagens de cadastro (filtros + cards):** seguir `docs/PADRAO_UX_LISTAGEM_CADASTROS.md` e skill `.cursor/skills/mybp-front-cardlist/SKILL.md` — `FiltroListagem`, cards `mybp-*`, combobox nos filtros, query params (`resources/js/utils/listagemQueryParams.js`: filtros + `page`/`pages`).
- **Lista e tabela na mesma tela:** skill `.cursor/skills/mybp-visualizacao-listagem/SKILL.md` — tabela é o padrão do sistema; Planejamento (cada aba da movimentação e a requisição de vaga), admissão (CIH, Processo, Histórico, Pré-admissão), cadastros (exceto Projetos, Avaliações e Performance) e Entrevistas iniciam em lista; Pós-admissão inicia em tabela; cada tela guarda a própria escolha em `mybp_visualizacao_listagem`.
- **Filtros compactos (operacional/carteira):** seguir `docs/PADRAO_UX_FILTROS_COMPACTOS.md` e skill `.cursor/skills/mybp-filtros-compactos/SKILL.md` — classe `mybp-filtros-compactos`, grade `col-md-4`, `DateRangeFilter` (commit no blur), Mais filtros com shell animado, ações densas (`resources/sass/_mybp-filtros-compactos.scss`).
- **Card detalhe (operacional/aprovação):** seguir `docs/PADRAO_UX_CARD_DETALHE.md` e skill `.cursor/skills/mybp-card-detalhe/SKILL.md` — `mybp-card-corpo` + seções/campos, `MybpStatusBadge`, `MybpFluxoAprovacao` (`resources/sass/_mybp-card-detalhe.scss`).
- **Modal operacional:** `mybp-modal-form mybp-filtros-compactos` + `fieldset.mybp-modal-secao` + `mybp-label` + combobox (`resources/sass/_mybp-modal-form.scss`; refs: Demissão e Férias).
- **Dividir componentes** da melhor forma possivel para manutencao e codigo mais leve.
- Em qualquer componente, considerar **performance, seguranca e otimizacao** desde o inicio.
- O objetivo e manter o frontend modular para permitir **migracao futura** sem reescrever tudo.

## 10) Banco de Dados e Models (padrao obrigatorio)

- **Singular vs plural**: usar plural em nomes de tabela e singular em nomes de model.
- Tabelas de relacionamento devem usar o **prefixo da tabela principal**, valido para **1-1, 1-N e N-N**.
    - Exemplo: tabela principal `pessoas` -> relacionamento `pessoas_telefones`.
- Em **toda model**, definir explicitamente:
    - `protected $table`
    - `protected $fillable`
    - `protected $casts`
- Campos de data devem ter **mutators** para expor formato brasileiro,
  usando um atributo com sufixo `_br` (ex.: `data_nascimento_br`).

## 11) Estrutura e areas-chave

- Backend: `app/`, `routes/`, `database/`
- Frontend: `resources/js/`, `resources/views/`
- Documentacao: `docs/`, `README.md`
- Agents internos: `agents/` (padroes e prompts por papel)

## 12) Setup local (referencia rapida)

- Docker: `docker compose up -d`
- Migrations: `docker compose exec mybpdp php artisan migrate`
- Frontend: Node >= 24 (ver `.nvmrc`)
- Build: `npm run dev` / `npm run prod`
- Logs: `docker compose exec mybpdp tail -f storage/logs/laravel.log`

## 13) Boas praticas obrigatorias (dev)

- **Eloquent**: revisar N+1 e usar `with()` quando listar relacionamentos.
- **Validacao**: usar Form Request para validacoes complexas.
- **Transaction**: operacoes criticas devem usar `DB::transaction`.
- **Erros**: tratar nulls em relacionamentos (nullsafe, defaults).
- **Uploads/Storage**: usar metodos compativeis com Flysystem v3 (`size()`).

## 14) Boas praticas obrigatorias (seguranca)

- **Nunca** logar dados sensiveis (documentos, tokens, CPF completo).
- **Sempre** sanitizar dados exportados (PDF/Excel).
- **Evitar** hardcoded secrets.
- **Cuidado** com permissoes e multi-tenant (`empresa_id`).

## 15) Boas praticas obrigatorias (performance)

- **Consultas**: evitar `->get()` sem filtros; use paginacao quando possivel.
- **Cache**: use cache para relatorios pesados.
- **Fila**: mover processamento pesado para jobs.
- **Arquivos**: evitar leituras duplicadas.

## 16) Testes (PHPUnit obrigatorio)

- **Sempre em memoria**: os testes devem rodar **apenas** com banco em memoria (SQLite `:memory:`), configurado em `phpunit.xml`.
- **Nunca** usar a base real em testes; **nunca** dar refresh/migrate na base de dados real.
- O `phpunit.xml` define `DB_CONNECTION=sqlite` e `DB_DATABASE=:memory:` para garantir isolamento; nao remover nem sobrescrever com `.env`.

## 16.1) Regressao obrigatoria (toda feature, correcao ou rota nova)

Nenhuma mudanca termina sem a regressao ajustada e verde. Passo a passo: skill `.cursor/skills/mybp-testes-regressao/SKILL.md`.

- Rodar antes de concluir: `composer testar` (tudo) ou `composer regressao` (rotas, filas, agenda e defeitos ja corrigidos); no front, `npm run formatar:conferir` e `npm run build`.
- **Bug corrigido** ganha um teste que o reproduz (`tests/Feature/Regressao/DefeitosCorrigidosTest.php` ou o teste do modulo).
- **Regra nova** ganha teste de unidade no dominio/aplicacao; **endpoint novo** ganha teste de permissao (sem login, sem permissao, outra empresa) e do caminho feliz.
- **Permissao**: rota nova usa `->middleware('can:...')`; acao sem `can:` entra em `config/permissoes_rotas.php`. `MatrizDePermissoesTest` prova, para cada rota protegida, que sem a permissao barra e com ela libera.
- **Telas**: `npm run build && npm run test:telas` abre as telas em banco descartavel com perfis diferentes (`tests/e2e/telas/`). Perfil novo vai em `tests/e2e/telas/ambiente/semear.php`.
- **Seguranca de tela**: `v-html` sempre com `htmlSeguro(...)`; id de empresa vindo do endereco precisa ser conferido com a empresa do usuario; busca nova passa em `BuscasDasListagensTest`.
- **Ao vivo**: `npm run test:telas:mybp-test` (banco `-test`, usuarios de teste BPSE/CMPC) cobre telas, seguranca, insercoes e carga.
- **Exportacao nova** entra em `FilasEAgendaTest::exportacoes()` (o teste falha se faltar).
- **Migration nova**: rodar no banco de desenvolvimento e regenerar `tests/Support/esquema/completo.sql` (o teste falha se esquecer).
- As listas em `tests/fixtures/regressao/` sao divida conhecida e **so podem diminuir**. Nunca rodar `composer regressao:atualizar` para esconder uma falha nova.
- Testes nunca leem o `.env` (ver `tests/CreatesApplication.php`); servico externo sempre com fake.

## 17) Fluxo de mudancas recomendado

1. Entender o contexto no `docs/` e no modulo afetado.
2. Mapear impacto no fluxo de RH.
3. Alterar codigo minimamente, com seguranca.
4. Indicar testes necessarios (ou rodar se solicitado).

## 18) Checklist minimo antes de finalizar

- [ ] Sem segredos expostos
- [ ] Sem N+1 evidentes
- [ ] Relacoes null-safe
- [ ] Exportacao no padrao CIH
- [ ] E-mails padronizados e enviados por fila
- [ ] Cache com TTL e invalidacao correta
- [ ] Testes indicados (e rodando em memoria, nunca na base real)
- [ ] Build/Assets nao quebrados

## 19) Referencias rapidas

- Documentacao principal: `docs/README.md`
- Implantacao de cliente (cadastro, flags, cadastros e modulos): `docs/CONFIGURACAO_NOVO_CLIENTE.md`
- Deploy: `docs/README-DEPLOY.md`
- Scripts de agents: `agents/scripts/README.md`
- Padroes internos: `agents/*/README.md`
- Pentest OWASP: `agents/pentest-owasp/README.md` e `.cursor/skills/pentest-owasp/SKILL.md`
- DBA Senior (performance/seguranca DB): `agents/dba-senior/README.md` e `.cursor/skills/dba-senior/SKILL.md`
- Migracao frontend (Composition API + Services): `docs/PLANO_MIGRACAO_COMPOSITION_API_SERVICES.md`, agente `agents/migracao-frontend/README.md`
- Listagem cadastros (card list + filtros + query params): `docs/PADRAO_UX_LISTAGEM_CADASTROS.md` e `.cursor/skills/mybp-front-cardlist/SKILL.md` (util: `resources/js/utils/listagemQueryParams.js`, estilos: `resources/sass/_mybp-listagem-ui.scss`)
- Visualização lista/tabela (tabela como padrão do sistema; Planejamento — abas da movimentação e requisição de vaga —, admissão CIH, Processo, Histórico e Pré-admissão, cadastros exceto Projetos, Avaliações e Performance, e Entrevistas iniciam em lista; Pós-admissão inicia em tabela; escolha por tela): `.cursor/skills/mybp-visualizacao-listagem/SKILL.md` — `MybpVisualizacaoListagem`, `resources/js/utils/visualizacaoListagem.js`, chave `mybp_visualizacao_listagem`
- Filtros compactos operacionais: `docs/PADRAO_UX_FILTROS_COMPACTOS.md` e `.cursor/skills/mybp-filtros-compactos/SKILL.md` (CSS: `resources/sass/_mybp-filtros-compactos.scss`, ref: `TreinamentosCarteiraEtiquetas.vue`)
- Validação ComboboxAutoComplete: `docs/PADRAO_VALIDACAO_COMBOBOX.md` · util `resources/js/utils/comboboxValidation.js` · mixin `ComboboxValidation` (não usar `valida_campo_vazio` no combo)
- Card detalhe operacional: `docs/PADRAO_UX_CARD_DETALHE.md` e `.cursor/skills/mybp-card-detalhe/SKILL.md` (CSS: `resources/sass/_mybp-card-detalhe.scss`, ref: `SolicitacaoDemissao.vue`)
- Periodicidade ASO por empresa/tipo: `docs/ASO_PERIODICIDADE_EMPRESA.md` (anos − 1 dia; modos retroativo/futuro/a partir de; job em cursor)
- PDF documento formal (DomPDF): `.cursor/skills/mybp-pdf-documento-formal/SKILL.md` (partials `pdf/partials/documento_formal_*`, `aplicarPadraoDocumento`, `RuntimePublicId`)
- Relatorio usabilidade + admissao por cliente: `.cursor/skills/relatorio-cliente-usabilidade/SKILL.md` (`php artisan mybp:relatorio-cliente-usabilidade {cliente_id}` · recrutamento: `mybp:relatorio-cliente-recrutamento`)
- Assistente do Manual (chatbot Gemini restrito ao manual): `ResponderDuvidaManual` (use case) · `BuscadorTrechosManual` (BM25 em `chunks.jsonl`) + `GlossarioRh` (sinônimos) + `MontadorContextoManual` (subseções vizinhas) · avaliação da busca: `tests/Unit/Domain/Ajuda/BuscaManualAvaliacaoTest.php` com `tests/fixtures/assistente-manual-perguntas.json` · widget `resources/js/components/ajuda/AssistenteManual.vue` · config `services.assistente_manual` · para corrigir uma resposta, corrija a seção do manual e regenere a base · o manual completo (página/PDF) **não** é exposto ao usuário: as fontes abrem só a seção em modal (`AjudaController@secao`, `ManualSecaoHtml`)
- Manual do usuário + base de conhecimento (RAG/chatbot): `agents/manual-usuario/README.md` e `.cursor/skills/manual-usuario/SKILL.md` (fonte: `docs/manual-completo/secoes/`, build: `docs/manual-completo/gerar-pdf.sh`, base: `docs/manual-completo/base-conhecimento/`)
- API v3 (agents/integrações, client credentials por empresa): guia `docs/API_V3_EXTERNA.md`, reference `docs/API_V3_EXTERNA_REFERENCE.md`, Swagger `/api/v3/docs`, OpenAPI `docs/openapi/api-externa-v3.yaml`, Postman `docs/postman/`, internos `docs/API_V3_EXTERNA_IMPLEMENTACAO.md` / `_SEGURANCA.md` / `_BANCO.md`
