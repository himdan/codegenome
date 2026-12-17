#!/usr/bin/env bash
set -euo pipefail

gate="${1:-all}"
if [ "$gate" = "--gate" ]; then
  gate="${2:-all}"
fi

run_docs() {
  echo "[verify] Gate: docs/ADR conformance"
  ./scripts/check-foundation-docs.sh
}

run_phpunit() {
  echo "[verify] Gate: phpunit"
  docker compose run --rm php vendor/bin/phpunit
}

run_parser_tests() {
  echo "[verify] Gate: parser (Python unittest)"
  docker compose run --rm -e PYTHONPATH=/app/parser php /opt/parser-venv/bin/python -m unittest discover -s /app/parser/tests
}

run_phpstan() {
  echo "[verify] Gate: phpstan"
  docker compose run --rm php vendor/bin/phpstan analyse -c phpstan.neon
}

run_format() {
  echo "[verify] Gate: format"
  docker compose run --rm php vendor/bin/php-cs-fixer fix --dry-run --diff --using-cache=no
}

case "$gate" in
  docs)
    run_docs
    ;;
  test)
    run_parser_tests
    run_phpunit
    ;;
  lint|typecheck)
    run_phpstan
    ;;
  format)
    run_format
    ;;
  parser)
    run_parser_tests
    ;;
  all)
    run_docs
    if [ -f backend/composer.json ]; then
      run_format
      run_phpstan
      run_parser_tests
      run_phpunit
    else
      echo "[verify] No backend scaffold detected."
    fi
    ;;
  *)
    echo "[verify] ERROR: unknown gate '$gate' (use: all|format|lint|typecheck|test|docs|parser)" >&2
    exit 1
    ;;
esac
