---
name: mybp-bench-listagens
description: >-
  Mede tempo, queries, SQL e memória das listagens MyBP e compara snapshots
  antes/depois. Use when the user asks to medir ganho, bench, performance de
  listagem, tempo de query, comparar master vs branch, or whenever query
  optimization needs a periodic measurement.
---

# Bench de listagens MyBP

Não afirmar ganho sem medição. PHPUnit SQLite **não** é proxy de tempo.

## Quando rodar

- Depois de otimizar queries/listagens
- Pedido de “quanto ganhamos”
- Checagem periódica das telas P1/P4

## Comando

```bash
.cursor/skills/mybp-bench-listagens/scripts/run.sh --empresa=104 --label=depois --teto
docker compose exec -T mybpdp php artisan mybp:bench-listagens \
  --compare=storage/app/bench/antes.json \
  --contra=storage/app/bench/depois.json
```

Doc completa: `docs/BENCH_LISTAGENS.md`.

## Protocolo obrigatório

1. MySQL local (Docker `mybpdp`). Recusar SQLite.
2. Mesmo `--user` e mesma `empresa_id` nos dois lados.
3. Warmup 1 + mediana de 5 (ou `--iterations`).
4. Snapshot JSON com `--label=antes` e `--label=depois`.
5. Comparar com `--compare` / `--contra`.
6. Relatar mediana ms, queries, SQL ms, memória e total. Ganho % = `(antes - depois) / antes`.
7. Sem checkout destrutivo da working tree suja. Sem secrets no JSON.
8. HTTP ≠ 200: registrar permissão/rota; não inventar tempo.
9. Tenant mais lento ainda pode ser o resultado correto.
10. Não commitar `storage/app/bench/*.json`.

## Interpretação

- P1: queries caem primeiro.
- P4 `--teto`: `pages=500` deve respeitar teto 100 no código novo.
- Uma tela no browser não substitui a mediana.

## Agente

Ao terminar otimização de listagem, ofereça ou rode este bench se o MySQL local estiver no ar. Entregue a tabela; se faltar o snapshot **antes**, diga isso e capture o **depois**.
