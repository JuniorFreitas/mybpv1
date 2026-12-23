---
name: mybp-testes-regressao
description: Regressão obrigatória do MyBPIN. Use ao criar ou alterar feature, rota, controller, job, comando agendado, exportação, migration ou ao corrigir um bug, e antes de considerar qualquer mudança concluída.
---

# Regressão do MyBPIN

## O que já é coberto sozinho

| Teste (`tests/`) | O que pega |
| --- | --- |
| `Feature/Regressao/RotasComAcessoTotalTest` | qualquer rota que passe a dar erro de servidor |
| `Feature/Regressao/RotasSemPermissaoTest` | rota nova que responde sem a permissão |
| `Feature/Regressao/RotasSemLoginTest` | rota nova aberta sem login |
| `Feature/Regressao/MatrizDePermissoesTest` | rota protegida que libera sem a permissão, nega com ela ou deixa transação aberta |
| `tests/e2e/telas` (Playwright) | tela que dá erro, chamada negada a quem tem a permissão da tela, menu mostrando o que é negado |
| `Feature/Regressao/FilasEAgendaTest` | exportação ou tarefa agendada que quebra |
| `Feature/Regressao/DefeitosCorrigidosTest` | volta de defeito já corrigido |
| `Unit/Upgrade/Laravel13/RotasRegistradasTest` | rota para método inexistente ou vazio; model da rota com nome errado |
| `Unit/Architecture/*` | camadas, tenant, permissão de aprovação, esquema de teste desatualizado |

Todas as rotas são varridas automaticamente: rota nova não precisa ser cadastrada.

## Roteiro por tipo de mudança

1. **Bug**: escreva primeiro o teste que falha, depois corrija.
2. **Regra de negócio**: teste de unidade em `tests/Unit/{Domain,Application}/<Contexto>`.
3. **Endpoint**: teste em `tests/Feature` com caminho feliz, sem permissão e dado de outra empresa. Use as factories de `database/factories` ou o trait `Tests\Support\BancoCompleto` (todas as tabelas, `criarEmpresaEUsuario()`).
4. **Exportação**: acrescente em `FilasEAgendaTest::exportacoes()`.
5. **Migration**: aplique no banco de desenvolvimento e rode
   `docker exec -w /usr/share/nginx/html mybpdp php scripts/testes/gerar-esquema-completo.php > tests/Support/esquema/completo.sql`
   (lê só a estrutura, nenhum dado).
6. **Front**: `npm run formatar` e `npm run build`. Não rode Prettier em `.vue`: ele quebra eventos com mais de um comando.

## Testes de tela

`npm run build && npm run test:telas`. Sobe o sistema sozinho (PHP local, SQLite descartável, sem `.env`), cria um usuário por perfil e um por permissão de tela. Pendências conhecidas em `tests/e2e/telas/pendencias/`, também só diminuem. Cobrem abrir a tela e suas chamadas iniciais; fluxo de preenchimento e gravação precisa de teste próprio.

| `Feature/Regressao/MatrizDeEmpresasTest` | rota que lê, altera ou exclui registro de outra empresa |
| `Feature/Regressao/BuscasDasListagensTest` | listagem que quebra ao pesquisar (coluna inexistente, ordenação inválida) |

## Testes ao vivo (banco do `.env.test`, terminado em `-test`)

1. Criar os 4 usuários (BPSE e CMPC, completo e restrito), dentro do container:
   `docker exec -e DB_DATABASE=mybp-test -e CACHE_STORE=array -e CACHE_DRIVER=array -w /usr/share/nginx/html mybpdp php tests/e2e/telas/ambiente/usuarios-mybp-test.php`
2. `npm run test:telas:mybp-test` (`MYBP_VER=1` mostra as janelas; `MYBP_CARGA=1` inclui a carga).

Cobre telas e menu por perfil, injeção nos filtros, registro e dados de outra empresa, envio sem token, cabeçalhos,
cadastro e alteração, e carga local. O servidor é `tests/e2e/telas/ambiente/navegar.php`: sem S3, e-mail, WhatsApp nem
integrações, com cache no Redis local em bancos e prefixo próprios. Não grava imagem de tela (há dados de pessoas).

## Regras que os testes cobram

- `v-html` só com `htmlSeguro(...)` (`resources/js/utils/htmlSeguro.js`).
- Script de tela usa o retorno do `mount` (`const raiz = app.mount('#app')`), nunca `app.campo`.
- A raiz do Vue não tem o mesmo nome de um componente que ela registra.
- Listagem nova: o filtro `filtros.seguros` limita a página a 200 e recusa lista em campo de texto.

## Quando a regressão falhar

- "Passou a falhar": o código novo quebrou algo. Corrija o código.
- "Já não falha: tire da lista": você consertou uma pendência; apague a linha.
- `composer regressao:atualizar` regrava as listas. Só use para remover linhas ou quando uma URL mudou de nome, e confira o diff: o CI recusa linha nova.

## Limites

A varredura usa parâmetros `1` e corpo vazio: prova que a rota não estoura e exige permissão, não que o resultado está certo. Regra de negócio precisa de teste próprio. O banco é SQLite; consulta específica de MySQL deve ser conferida no banco de desenvolvimento, só leitura.
