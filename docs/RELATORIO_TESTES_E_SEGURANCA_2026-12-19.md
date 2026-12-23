# MyBPIN — testes, segurança e correções (19/12/2026)

Branch `featur/clear-ddd`. **Nada foi commitado nem publicado.**

## 1. Resumo

| Verificação | Resultado |
|---|---|
| Suíte PHPUnit (SQLite em memória) | 1363 testes passando (922 de unidade, 441 de funcionalidade) |
| Pint / Larastan | sem apontamentos |
| Cobertura de linhas do backend (PHP 8.5) | **41,20%** (era 39,96%); 33% dos métodos |
| Telas ao vivo, 4 usuários | BPSE completo 106, BPSE restrito 30, CMPC completo 74, CMPC restrito 32 |
| Ataques aos filtros (SQL, script, texto gigante, lista) | 87 listagens na BPSE, 66 na CMPC: sem erro 500 e sem detalhe exposto |
| Registro de outra empresa pelo endereço | 58 (BPSE) e 65 (CMPC) tentativas; só 2 alarmes falsos |
| Sem login / sem token / cabeçalhos / cookie | sem apontamentos |
| Telas em banco descartável (a suíte do CI) | 16 testes: 6 perfis e um usuário para cada permissão de tela, com o navegador visível |
| API externa v3 ao vivo | recusa chamadas sem credencial e com credencial falsa |
| Dependências | Composer: nenhuma vulnerabilidade. npm: nenhuma crítica ou alta; 5 moderadas só de desenvolvimento |

**Não é 100% de cobertura.** As rotas e telas são varridas; a maior parte das regras internas não é exercitada linha a linha.

## 2. Como foi testado

- Banco `mybp-test` (3 migrations aplicadas nele), com 4 usuários `qa.*@teste.local` criados com papéis já existentes.
- Servidor local sem S3, e-mail, WhatsApp, Telegram ou integrações; cache no Redis local em bancos e prefixo separados.
- O código do segundo fator da BPSE foi lido do log local; a proteção não foi desligada.
- Dados criados pelos testes ficaram no `mybp-test`, com nomes "QA AUTO" (departamento, área, centro de custo, feriado) e os 4 usuários.

## 3. Defeitos corrigidos

### Segurança
| Problema | Correção |
|---|---|
| 89 ações respondiam sem a permissão da tela | `config/permissoes_rotas.php` + middleware `permissao.acao` |
| Listagem de CIH respondia a usuário sem permissão (escondido por um erro 500) | passa a exigir `admissao_cih` |
| Fluxo de caixa: o número de outra empresa no endereço devolvia o cadastro dela e as formas de pagamento | conferência de empresa. Os lançamentos já eram isolados pelo filtro do modelo |
| Pedir 99.999.999 itens por página estourava a memória do servidor | limite de 200 (`filtros.seguros`) |
| Conteúdo gravado por usuários virava HTML sem limpeza em 13 pontos (XSS armazenado) | `htmlSeguro()` em todo `v-html` |

### Funcionamento
| Problema | Efeito para o usuário |
|---|---|
| Editar resultado de exame respondia "Editou" e não gravava | **perda de dado em produção** |
| Buscas em documentos legais (contrato, empresa, SSMA), avaliações a fazer, treinamento SGI e configuração de nuvem | qualquer pesquisa dava erro |
| Busca por nome/CPF no certificado de treinamento | dava erro |
| Ordenação inválida em simulados e tópicos de avaliação | dava erro |
| Telas de formas de pagamento, plano de contas, feriados, ocorrências de jornada, bairros, encargos e municípios | editar, excluir ou recarregar falhavam |
| Tela de empresa temporária | travava (renderizava a si mesma) |
| CIH em empresa sem configuração | dava erro |
| Exportações de parecer do RH e folha de ponto | dava erro |
| Menu mostrava "Intermitente" para quem não tem acesso | agora oculto |

Da rodada anterior (regressão): 199 rotas e 177 métodos mortos removidos, anexos, ocorrência, parecer e redefinição de senha.

## 4. Carga (servidor local de desenvolvimento)

Sem nenhum erro 5xx. Serve para comparar versões; **não** estima a capacidade de produção.

| Listagem | 1 usuário (mediana) | 25 simultâneos (mediana / p95) |
|---|---|---|
| Admissão | 235 ms | 698 / 2446 ms |
| Recrutamentos | 239 ms | 1293 / 2290 ms |
| Treinamento | 222 ms | 989 / 1606 ms |
| Parecer RH | 158 ms | 355 / 887 ms |
| CIH | 127 ms | 392 / 1223 ms |
| Centro de custo | 74 ms | 220 / 898 ms |

Admissão, recrutamentos e treinamento são as primeiras candidatas a otimização. Os tempos variam entre execuções.

## 5. Segunda rodada: o que estava sem revisão

### Brechas de acesso fechadas
Qualquer usuário logado, mesmo sem permissão, conseguia:

| Ação | Passa a exigir |
|---|---|
| Listar o histórico dos colaboradores (nome e CPF), abrir a ficha e gravar medidas | `admissao_historico` |
| Baixar, apagar e enviar anexos de medidas administrativas; PDF do formulário de 90 dias; benefício; CIH do histórico | `admissao_historico` |
| Exportar a pós-admissão (desligados) | `admissao_pos_admissao` |
| Listar e exportar as sete abas de movimentação | a permissão `..._exibir_aba_*` da aba |

### Erros 500
69 endereços davam erro 500 com dados faltando ou registro inexistente. Sobrou 1, o esperado (chamados, 503 sem configuração).
Envio sem arquivo responde 400; dados incompletos, 422; registro inexistente, 404.
Entre eles, um defeito que atingia o uso normal: **o cadastro de currículo pelo portal público de vagas
(`publico/portal-vagas/{empresa}/cadastra-curriculo`) falhava em qualquer envio.**

Mudança de comportamento: excluir ou ativar configuração de aprovação de outra empresa agora responde 404 (antes 500).

### Telas que abriam pela metade
Cadastro de departamento (a lista passa a usar a permissão da tela), treinamento indústria e configurações de ponto
(a parte restrita não aparece para quem não tem acesso) e campos da requisição de vaga (quem configura também lista).

### Dependências
`cross-spawn` 7.0.6 → 7.1.2 e `semver` 7.7.4 → 7.8.6. As 5 moderadas restantes vêm do `eslint` 8 e pedem troca de
versão principal (não feita).

## 5.1 O que continua aberto

- **Rotas sem permissão específica** (`tests/fixtures/regressao/aberta-sem-permissao.txt`): autocompletar, perfil,
  chat, notificações, consultas de apoio e envio de anexo temporário. Os autocompletes devolvem nomes de colaboradores
  e `busca-data-admissao` devolve a data de admissão a qualquer usuário logado: decidir se é aceitável.
- **Não coberto:** preenchimento e gravação da maioria dos formulários pela tela (só departamento, área, centro de custo
  e feriado), centro de custo com filial, envio de arquivos reais, assinatura digital, integrações externas, conteúdo de
  PDFs e planilhas, alteração de registro de outra empresa em rotas com número solto no endereço, API v2 ao vivo e
  fluxos da API v3 com credencial ao vivo (estes têm testes no backend).
- **CI:** os novos jobs nunca rodaram no GitHub. Os testes ao vivo dependem do `mybp-test`.
- **Negados ao administrador de empresa comum**, por regra já existente: carteiras de treinamento e etiquetas de bloqueio
  (só a empresa dona dos modelos globais) e documento de assinatura (só com assinatura digital ligada).

## 6. Regressão: o que rodar a cada mudança

```bash
composer testar
```
```bash
npm run test:telas
```
```bash
npm run test:telas:mybp-test
```

Regras em `.cursor/skills/mybp-testes-regressao/SKILL.md`. As listas de pendências só podem diminuir.

## 7. Para revisar antes do commit

1. `config/permissoes_rotas.php` e `routes/web.php`: quem usa essas ações sem a permissão passa a receber 403.
   Vale conferir com quem usa o histórico e a movimentação no dia a dia.
2. Limite de 200 itens por página (as telas pedem no máximo 100).
3. Busca em documentos legais passou a procurar dentro do JSON de dados cadastrais.
