# Bench de listagens — medir ganho de tempo

Uso periódico para comparar performance de listagens no **MySQL local**. PHPUnit em SQLite `:memory:` valida regra e isolamento; o tempo dele **não** representa o banco real.

## O que o comando mede

Para cada cenário (POST da listagem, mesmo usuário e filtros):

| Métrica | Significado |
|---|---|
| mediana ms | Tempo da request no HTTP kernel (1 warmup + N repetições) |
| queries | Quantidade de SQL da request |
| SQL ms | Soma do tempo das queries |
| mem KB | Pico extra de memória da request (depois de resetar o pico do processo) |
| total | Total da paginação (quando o JSON devolve `total`) |

Ganho positivo na comparação = o snapshot **depois** ficou menor.

## Como rodar

```bash
# Snapshot da árvore atual
docker compose exec -T mybpdp php artisan mybp:bench-listagens \
  --empresa=104 --label=depois --teto

# Ou pelo script da skill
.cursor/skills/mybp-bench-listagens/scripts/run.sh --empresa=104 --label=depois --teto

# Comparar dois snapshots
docker compose exec -T mybpdp php artisan mybp:bench-listagens \
  --compare=storage/app/bench/antes.json \
  --contra=storage/app/bench/depois.json
```

Snapshots ficam em `storage/app/bench/` (não versionar). No Docker local esse diretório é o volume `.deploy/storage/app/bench`. Cada JSON grava SHA, branch, se a árvore está suja, `user_id` e `empresa_id`. Sem senha, CPF ou SQL com binding.

## A/B antes × depois

1. Mesmo MySQL, mesmo `--user`, mesmos `--pages` / `--teto`.
2. Snapshot **antes** no código de referência (`master` ou o commit anterior).
3. Snapshot **depois** na branch/working tree otimizada. O catálogo completo com `--teto` leva cerca de 10 minutos no MySQL local.
4. Comparar medianas. Não usar uma única abertura de tela.

A working tree desta branch costuma estar suja. **Não** faça `checkout` de `master` por cima das alterações sem stash combinado. Para o “antes”, rode o mesmo comando numa cópia limpa de `master` apontando para o **mesmo** MySQL, ou combine o stash com o responsável.

O comando de bench precisa existir na árvore que executa o PHP. Se `master` ainda não tiver `mybp:bench-listagens`, copie só os arquivos do harness (`app/Support/Bench`, o command e o catálogo) para essa cópia — eles medem, não alteram a listagem.

## Leitura do resultado

- **P1 Avaliações** (`avaliar`): o ganho aparece primeiro na **queda de queries**.
- **P4 teto** (`--teto`): `pages=500` no código novo fica limitado a 100 itens; compare tempo, queries, memória e `bytes`.
- **Busca / OR**: às vezes o relógio muda pouco e o **total** é que corrige.
- **Tenant (`whereHas` / `empresa_id`)**: alguns milissegundos a mais ainda podem ser o resultado certo.

## Opções úteis

```bash
php artisan mybp:bench-listagens --user=ID|login --cenario=avaliar --cenario=historico
php artisan mybp:bench-listagens --empresa=104   # escolhe Administrador, senão Suporte, senão Funcionário
php artisan mybp:bench-listagens --empresa=104 --iterations=7 --warmup=1
php artisan mybp:bench-listagens --force   # só homologação consciente; bloqueado fora de local
```

Catálogo: `historico`, `historico-busca`, `usuarios`, `usuarios-busca`, `ferias`, `portaria`, `posadmissao`, `parecer-tecnico`, `parecer-teste`, `resultado-integrado`, `entrevista-rh`, `entrevista-gestor`, `certificado`, `preadmissao`, `curriculos-selecionados`, `recrutamento`, `avaliar`.
