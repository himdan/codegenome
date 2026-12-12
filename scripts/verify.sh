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

run_phpstan() {
  echo "[verify] Gate: phpstan"
  docker compose run --rm php vendor/bin/phpstan analyse -c phpstan.neon
}

run_format() {
  echo "[verify] Gate: format"
  echo "[verify] PENDING (no formatter config): PHP-CS-Fixer/Pint not configured yet. Add config and wire command in scripts/verify.sh." >&2
  return 2
}

case "$gate" in
  docs)
    run_docs
    ;;
  test)
    run_phpunit
    ;;
  lint|typecheck)
    run_phpstan
    ;;
  format)
    run_format
    ;;
  all)
    run_docs
    if [ -f backend/composer.json ]; then
      run_phpstan
      run_phpunit
      echo "[verify] NOTE: format gate is pending formatter config (PHP-CS-Fixer/Pint)."
    else
      echo "[verify] No backend scaffold detected."
    fi
    ;;
  *)
    echo "[verify] ERROR: unknown gate '$gate' (use: all|format|lint|typecheck|test|docs)" >&2
    exit 1
    ;;
esac
