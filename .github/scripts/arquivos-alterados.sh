#!/usr/bin/env bash
# E2-01 — Lista arquivos alterados em relação à base do PR (ou ao push anterior).
# Uso: arquivos-alterados.sh <A|M> <pathspec...>
#   A = só arquivos NOVOS (o CI bloqueia)   M = arquivos MODIFICADOS (o CI só informa)
# O código legado não segue Pint/ESLint; exigir o padrão só no que nasce agora evita
# PRs de reformatação gigantes e impede que o problema cresça (ver decisão D-014).
set -euo pipefail

filtro="$1"; shift

if [ "${GITHUB_EVENT_NAME:-}" = "pull_request" ]; then
    base="origin/${GITHUB_BASE_REF}"
elif [ -n "${EVENT_BEFORE:-}" ] && [ "${EVENT_BEFORE}" != "0000000000000000000000000000000000000000" ]; then
    base="${EVENT_BEFORE}"
else
    base="HEAD~1"
fi

git diff --name-only --diff-filter="${filtro}" "${base}...HEAD" -- "$@" | while read -r arquivo; do
    [ -f "$arquivo" ] && echo "$arquivo"
done
