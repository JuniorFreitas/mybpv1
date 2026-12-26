#!/usr/bin/env bash
# Bench de listagens MyBP (MySQL local via Docker).
# Uso:
#   .cursor/skills/mybp-bench-listagens/scripts/run.sh --empresa=104 --label=depois --teto
#   .cursor/skills/mybp-bench-listagens/scripts/run.sh --compare=storage/app/bench/antes.json --contra=storage/app/bench/depois.json
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../../.." && pwd)"
cd "$ROOT"

if docker compose ps --status running 2>/dev/null | grep -q mybpdp; then
  exec docker compose exec -T mybpdp php artisan mybp:bench-listagens "$@"
fi

exec php artisan mybp:bench-listagens "$@"
