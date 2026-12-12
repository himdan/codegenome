#!/usr/bin/env bash
set -euo pipefail

if [ -f compose.yaml ] || [ -f docker-compose.yml ]; then
  echo "[start] Starting baseline services via Docker Compose..."
  docker compose up -d
  docker compose ps
  exit 0
fi

echo "[start] No runtime service required for Feature 0 baseline (no compose.yaml)."
echo "[start] Status: no-runtime-service. Nothing to start."
