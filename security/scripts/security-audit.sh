#!/usr/bin/env bash
set -euo pipefail

# DevTeam Continuous Security Audit Runner — MyBPIN
# Modos suportados: QUICK | FULL | DEEP | FIX | VERIFY | CI
# Uso: ./security/scripts/security-audit.sh --mode CI

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$ROOT_DIR"

MODE="QUICK"
while [[ $# -gt 0 ]]; do
    case "$1" in
        --mode|-m)
            MODE="${2:-QUICK}"
            shift 2
            ;;
        *)
            echo "Uso: $0 --mode QUICK|FULL|DEEP|FIX|VERIFY|CI" >&2
            exit 2
            ;;
    esac
done

MODE="$(printf '%s' "$MODE" | tr '[:lower:]' '[:upper:]')"
case "$MODE" in
    QUICK|FULL|DEEP|FIX|VERIFY|CI) ;;
    *)
        echo "Modo inválido: ${MODE}. Use QUICK, FULL, DEEP, FIX, VERIFY ou CI." >&2
        exit 2
        ;;
esac

TIMESTAMP="$(date -u +%Y%m%dT%H%M%SZ)"
REPORT_DIR="security/reports"
mkdir -p "$REPORT_DIR"
SUMMARY_JSON="${REPORT_DIR}/run-${MODE}-${TIMESTAMP}.json"
FAILURES=0

log() {
    printf '[security-audit][%s] %s\n' "$MODE" "$1"
}

check_public_exposure() {
    log "Verificando artefatos sensíveis em public/..."
    local exposed
    exposed="$(find public -maxdepth 3 ! -path 'public/docs_publico/*' \( -name '*.xlsx' -o -name '*.xls' -o -name '*.csv' -o -name '*.sql' -o -name '*.env*' -o -name '*.pem' -o -name '*.key' -o -path 'public/js/index.php' \) 2>/dev/null || true)"
    if [[ -n "$exposed" ]]; then
        echo "ERRO [P0]: Arquivos sensíveis ou PHP duplicado encontrados em public/:" >&2
        echo "$exposed" >&2
        FAILURES=$((FAILURES + 1))
    else
        log "OK: public/ sem planilhas, dumps ou public/js/index.php."
    fi
}

check_secret_patterns() {
    log "Verificando padrões de segredos hardcoded em código rastreado..."
    local hits
    hits="$(git grep -nE 'AKIA[0-9A-Z]{16}|-----BEGIN (RSA |EC |OPENSSH )?PRIVATE KEY-----' -- app config routes resources scripts .deploy .github 2>/dev/null | grep -v 'assert-frontend-bundle-safe.mjs' || true)"
    if [[ -n "$hits" ]]; then
        echo "ERRO [P0]: Possível segredo hardcoded detectado:" >&2
        echo "$hits" | sed -E 's/(AKIA[0-9A-Z]{4})[0-9A-Z]{12}/\1************/g' >&2
        FAILURES=$((FAILURES + 1))
    else
        log "OK: Nenhum padrão crítico de chave privada/AWS hardcoded em código rastreado."
    fi
}

check_static_sast() {
    log "Executando checagens estáticas de regressão (SAST Laravel/CI)..."
    local ci_inj
    ci_inj="$(git grep -nE '\$\{\{\s*(inputs\.|steps\.image\.outputs\.image_tag|github\.event\.)' -- .github/workflows/ 2>/dev/null | grep -E 'run:|\.sh ' || true)"
    if [[ -n "$ci_inj" ]]; then
        echo "ERRO [P0]: Interpolação potencialmente insegura em GitHub Actions:" >&2
        echo "$ci_inj" >&2
        FAILURES=$((FAILURES + 1))
    fi

    if git grep -nE 'anexoDownload\(\[Arquivo::DISCO_CLOUD\]' -- app/Http/Controllers/OcorrenciaController.php >/dev/null 2>&1; then
        echo "ERRO [P0]: Regressão detectada em OcorrenciaController::download (DISCO_CLOUD)." >&2
        FAILURES=$((FAILURES + 1))
    fi

    if [[ ! -f "config/dompdf.php" ]]; then
        echo "ERRO [P1]: config/dompdf.php ausente (risco SSRF DomPDF)." >&2
        FAILURES=$((FAILURES + 1))
    fi

    log "OK: Checagens SAST concluídas."
}

check_deep_laravel() {
    log "Executando inspeção profunda de arquitetura Laravel..."
    local raw_count wg_count
    raw_count="$(git grep -cE 'DB::raw|whereRaw|orderByRaw|selectRaw' -- app/ 2>/dev/null | awk -F: '{s+=$2} END {print s+0}')"
    wg_count="$(git grep -cE 'withoutGlobalScopes?' -- app/ 2>/dev/null | awk -F: '{s+=$2} END {print s+0}')"
    log "Métricas DEEP: raw_sql_refs=${raw_count}, withoutGlobalScopes_refs=${wg_count}"
}

check_composer_audit() {
    if command -v composer >/dev/null 2>&1; then
        log "Executando composer audit (SCA PHP)..."
        composer audit --format=json > "${REPORT_DIR}/composer-audit-${TIMESTAMP}.json" 2>/dev/null || true
    else
        log "AVISO: composer indisponível neste ambiente."
    fi
}

check_npm_audit() {
    if command -v npm >/dev/null 2>&1; then
        log "Executando npm audit (SCA JS)..."
        npm audit --json > "${REPORT_DIR}/npm-audit-${TIMESTAMP}.json" 2>/dev/null || true
    else
        log "AVISO: npm indisponível neste ambiente."
    fi
}

check_frontend_bundle_safe() {
    if command -v node >/dev/null 2>&1 && [[ -f "scripts/assert-frontend-bundle-safe.mjs" ]]; then
        log "Validando bundle frontend contra vazamento de segredos..."
        if ! node scripts/assert-frontend-bundle-safe.mjs; then
            FAILURES=$((FAILURES + 1))
        fi
    fi
}

run_security_phpunit() {
    log "Executando suíte de testes de segurança PHPUnit (SQLite :memory:)..."
    if ! php -d memory_limit=512M ./vendor/bin/phpunit \
        tests/Feature/Security/DevTeamSecurityAuditRemediationTest.php \
        tests/Feature/UsuarioIdorTenantTest.php \
        tests/Unit/Tenant/ScopeEmpresaFailClosedTest.php \
        tests/Unit/Support/SafeHtmlSanitizerTest.php; then
        FAILURES=$((FAILURES + 1))
    fi
}

evaluate_baseline_and_quality_gate() {
    log "Avaliando deduplicação, comparação com baseline e Security Quality Gate..."
    if ! php -r '
        $ledger = json_decode(file_get_contents("security/VULNERABILITIES.json"), true);
        $baseline = json_decode(file_get_contents("security/baselines/baseline-2026-12-14.json"), true);
        $policy = json_decode(file_get_contents("security/policies/quality-gate.json"), true);

        $baselineFps = array_column($baseline["fingerprints"] ?? [], "fingerprint");
        $exceptions = [];
        $today = date("Y-m-d");
        $expiredExceptions = [];

        foreach ($policy["exceptions"] ?? [] as $ex) {
            if (empty($ex["vulnerability_id"]) || empty($ex["justification"]) || empty($ex["owner"]) || empty($ex["expires_at"])) {
                fwrite(STDERR, "ERRO Quality Gate: exceção malformada encontrada.\n");
                exit(1);
            }
            if ($ex["expires_at"] < $today) {
                $expiredExceptions[] = $ex["vulnerability_id"] . " (expirou em " . $ex["expires_at"] . ")";
                continue;
            }
            $exceptions[$ex["vulnerability_id"]] = $ex;
        }

        if ($expiredExceptions !== []) {
            fwrite(STDERR, "ERRO Quality Gate: exceções expiradas: " . implode(", ", $expiredExceptions) . "\n");
            exit(1);
        }

        $seenFps = [];
        $newFindings = [];
        $blocking = [];

        foreach ($ledger["vulnerabilities"] ?? [] as $v) {
            $fp = $v["fingerprint"] ?? $v["id"];
            if (isset($seenFps[$fp])) {
                fwrite(STDERR, "ERRO Deduplicação: fingerprint duplicado {$fp}\n");
                exit(1);
            }
            $seenFps[$fp] = true;

            if (!in_array($fp, $baselineFps, true)) {
                $newFindings[] = $v["id"] . " (" . $v["priority"] . ")";
            }

            $isBlockingSev = in_array($v["priority"], $policy["fail_on"]["severities"] ?? [], true);
            $isBlockingExp = in_array($v["exploitability"], $policy["fail_on"]["exploitability"] ?? [], true);
            $isBlockingStatus = in_array($v["status"], $policy["fail_on"]["statuses"] ?? [], true);

            if ($isBlockingSev && $isBlockingExp && $isBlockingStatus && !isset($exceptions[$v["id"]])) {
                $blocking[] = $v["id"] . " [" . $v["priority"] . "] " . $v["title"];
            }
        }

        echo "Baseline diff: " . count($newFindings) . " novas vulnerabilidades; Exceções ativas: " . count($exceptions) . "\n";
        if ($blocking !== []) {
            fwrite(STDERR, "QUALITY GATE BLOQUEADO — vulnerabilidades críticas/altas abertas sem exceção:\n - " . implode("\n - ", $blocking) . "\n");
            exit(1);
        }
        echo "OK: Security Quality Gate aprovado.\n";
    '; then
        FAILURES=$((FAILURES + 1))
    fi
}

list_open_findings() {
    php -r '
        $ledger = json_decode(file_get_contents("security/VULNERABILITIES.json"), true);
        foreach ($ledger["vulnerabilities"] ?? [] as $v) {
            if (($v["status"] ?? "") === "open") {
                echo sprintf("[%s] %s (%s) — %s (%s:%s)\n", $v["priority"], $v["id"], $v["exploitability"], $v["title"], $v["file"], $v["line"]);
            }
        }
    '
}

case "$MODE" in
    QUICK)
        check_public_exposure
        check_secret_patterns
        check_frontend_bundle_safe
        run_security_phpunit
        evaluate_baseline_and_quality_gate
        ;;
    FULL)
        check_public_exposure
        check_secret_patterns
        check_static_sast
        check_composer_audit
        check_npm_audit
        check_frontend_bundle_safe
        run_security_phpunit
        evaluate_baseline_and_quality_gate
        ;;
    DEEP)
        check_public_exposure
        check_secret_patterns
        check_static_sast
        check_deep_laravel
        check_composer_audit
        check_npm_audit
        check_frontend_bundle_safe
        run_security_phpunit
        evaluate_baseline_and_quality_gate
        ;;
    FIX)
        log "Listando vulnerabilidades abertas priorizadas:"
        list_open_findings
        run_security_phpunit
        ;;
    VERIFY)
        check_public_exposure
        check_frontend_bundle_safe
        run_security_phpunit
        evaluate_baseline_and_quality_gate
        ;;
    CI)
        check_public_exposure
        check_secret_patterns
        check_static_sast
        check_composer_audit
        check_frontend_bundle_safe
        run_security_phpunit
        evaluate_baseline_and_quality_gate
        ;;
esac

cat > "$SUMMARY_JSON" <<EOF
{
  "mode": "${MODE}",
  "timestamp_utc": "${TIMESTAMP}",
  "failures": ${FAILURES},
  "status": "$( [[ "$FAILURES" -eq 0 ]] && echo "PASSED" || echo "FAILED" )"
}
EOF

log "Resumo salvo em ${SUMMARY_JSON} (failures=${FAILURES})."
exit "$FAILURES"
