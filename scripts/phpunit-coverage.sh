#!/usr/bin/env bash
set -euo pipefail

IMAGE_NAME="mybp-phpunit-coverage:local"
DOCKERFILE="docker/Dockerfile.phpunit-coverage"
REBUILD=false
MIN_COVERAGE="${MIN_COVERAGE:-80}"

while [[ $# -gt 0 ]]; do
    case "$1" in
        --rebuild)
            REBUILD=true
            shift
            ;;
        --min=*)
            MIN_COVERAGE="${1#*=}"
            shift
            ;;
        --)
            shift
            break
            ;;
        *)
            break
            ;;
    esac
done

if [[ "$REBUILD" == "true" ]] || ! docker image inspect "$IMAGE_NAME" >/dev/null 2>&1; then
    echo "Construindo imagem de cobertura ($IMAGE_NAME)..."
    docker build -f "$DOCKERFILE" -t "$IMAGE_NAME" .
fi

TEST_PATHS=("$@")
if [[ ${#TEST_PATHS[@]} -eq 0 ]]; then
    TEST_PATHS=(tests)
fi

PREFIXES=()
if [[ -n "${COVERAGE_PREFIXES:-}" ]]; then
    IFS=',' read -r -a PREFIXES <<< "$COVERAGE_PREFIXES"
else
    PREFIXES=(app/)
fi

CLOVER_TMP="/tmp/mybp-clover.xml"

docker run --rm \
    -v "$(pwd):/usr/share/nginx/html" \
    -w /usr/share/nginx/html \
    "$IMAGE_NAME" \
    bash -c '
        set -euo pipefail
        php ./vendor/bin/phpunit --coverage-text --coverage-clover="'"$CLOVER_TMP"'" "$@"
        php scripts/check-coverage-threshold.php "'"$CLOVER_TMP"'" "'"$MIN_COVERAGE"'" '"$(printf '%q ' "${PREFIXES[@]}")"'
    ' -- "${TEST_PATHS[@]}"
