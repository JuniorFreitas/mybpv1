#!/usr/bin/env bash
# As listas de pendências da regressão só podem diminuir: linha nova numa lista que já existe falha o PR.
set -euo pipefail

if [ "${GITHUB_EVENT_NAME:-}" = "pull_request" ]; then
    base="origin/${GITHUB_BASE_REF}"
elif [ -n "${EVENT_BEFORE:-}" ] && [ "${EVENT_BEFORE}" != "0000000000000000000000000000000000000000" ]; then
    base="${EVENT_BEFORE}"
else
    base="HEAD~1"
fi

novas=$(git diff --diff-filter=M -U0 "${base}...HEAD" -- 'tests/fixtures/regressao/*.txt' 'tests/e2e/telas/pendencias/*.txt' | grep '^+' | grep -v '^+++' || true)
if [ -n "$novas" ]; then
    echo "Pendência nova registrada na regressão (corrija o código em vez de anotar):"
    echo "$novas"
    exit 1
fi
