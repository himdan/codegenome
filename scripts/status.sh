#!/usr/bin/env bash
set -euo pipefail

if [ -f compose.yaml ] || [ -f docker-compose.yml ]; then
  echo "[status] Docker Compose service status:"
  docker compose ps
  exit 0
fi

echo "[status] status: no-runtime-service (baseline)"
echo "[status] No compose.yaml present. Feature 0 requires no runtime service."
