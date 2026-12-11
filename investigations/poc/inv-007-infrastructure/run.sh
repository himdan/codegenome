#!/usr/bin/env bash
set -euo pipefail
DIR="$(cd "$(dirname "$0")" && pwd)"
echo "==DOCKER=="
docker --version
docker compose version
echo "==COMPOSE_CONFIG=="
docker compose -f "$DIR/compose.yaml" config --quiet && echo "compose-config-ok"
echo "==COMPOSE_RUN=="
docker compose -f "$DIR/compose.yaml" up --abort-on-container-exit --exit-code-from smoke
echo "==CLEANUP=="
docker compose -f "$DIR/compose.yaml" down --remove-orphans >/dev/null
echo "==DONE=="
