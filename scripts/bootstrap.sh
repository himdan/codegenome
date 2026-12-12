#!/usr/bin/env bash
set -euo pipefail

echo "[bootstrap] Checking prerequisites..."
missing=0
for cmd in git docker; do
  if ! command -v "$cmd" >/dev/null 2>&1; then
    echo "[bootstrap] ERROR: missing required command: $cmd" >&2
    missing=1
  fi
done
if ! docker compose version >/dev/null 2>&1; then
  echo "[bootstrap] ERROR: missing required command: docker compose (v2)" >&2
  missing=1
fi
if [ "$missing" -ne 0 ]; then
  echo "[bootstrap] Remediation: install missing prerequisites (Git, Docker, Docker Compose v2) and retry." >&2
  exit 1
fi

if [ ! -f .env ] && [ -f .env.example ]; then
  echo "[bootstrap] Note: .env not found. You may copy .env.example to .env for local overrides."
fi

chmod +x scripts/*.sh backend/bin/console backend/bin/phpunit 2>/dev/null || true

if [ -f compose.yaml ] || [ -f docker-compose.yml ]; then
  echo "[bootstrap] Building Docker images..."
  docker compose build
  echo "[bootstrap] Installing PHP dependencies in Docker..."
  docker compose run --rm php composer install
  echo "[bootstrap] OK. Docker environment ready."
  exit 0
fi

echo "[bootstrap] OK. Repository ready (foundation baseline)."
