#!/usr/bin/env bash
set -euo pipefail

if [ -f compose.yaml ] || [ -f docker-compose.yml ]; then
  echo "[stop] Stopping baseline services via Docker Compose..."
  docker compose down
  exit 0
fi

echo "[stop] No runtime service required for Feature 0 baseline (no compose.yaml)."
echo "[stop] Status: no-runtime-service. Nothing to stop."
