#!/usr/bin/env bash
set -euo pipefail

echo "[test] Running foundation docs/ADR conformance check..."
./scripts/check-foundation-docs.sh

if [ -f backend/composer.json ]; then
  if command -v docker >/dev/null 2>&1 && docker compose version >/dev/null 2>&1; then
    echo "[test] Running PHPUnit in Docker..."
    docker compose run --rm php vendor/bin/phpunit
  else
    echo "[test] ERROR: Docker Compose is required to run PHPUnit for this project." >&2
    exit 1
  fi
fi
