#!/usr/bin/env bash
set -euo pipefail
REDIS_IMG="redis:7.4.2-alpine"
PY_IMG="python:3.12-alpine3.20"
NET="inv006-net"
RNAME="inv006-redis"
ROOT="$(cd "$(dirname "$0")/../../../.." && pwd)"
LOG="/tmp/opencode/inv006-a.log"
mkdir -p /tmp/opencode

cleanup(){ docker rm -f "$RNAME" >/dev/null 2>&1 || true; docker network rm "$NET" >/dev/null 2>&1 || true; }
cleanup
trap cleanup EXIT

docker network create "$NET" >/dev/null
docker run -d --name "$RNAME" --network "$NET" "$REDIS_IMG" >/dev/null
for i in $(seq 1 30); do docker exec "$RNAME" redis-cli ping >/dev/null 2>&1 && break; sleep 1; done

echo "==VERSIONS=="
docker image inspect "$REDIS_IMG" --format '{{index .RepoDigests 0}}' || true
docker run --rm "$PY_IMG" python --version

echo "==ENQUEUE=="
docker exec "$RNAME" redis-cli LPUSH jobs '{"id":"job-1","kind":"analyze","fail_once":false}' >/dev/null
docker exec "$RNAME" redis-cli LPUSH jobs '{"id":"job-2","kind":"analyze","fail_once":true}' >/dev/null
docker exec "$RNAME" redis-cli LPUSH jobs '{"id":"job-3","kind":"analyze","fail_once":false}' >/dev/null
docker exec "$RNAME" redis-cli LRANGE jobs 0 -1

echo "==WORKER=="
docker run --rm --network "$NET" -v "$ROOT":/work -w /work -e REDIS_HOST="$RNAME" "$PY_IMG" sh -eu -c 'pip install --disable-pip-version-check --no-cache-dir redis==5.2.1 >/tmp/pip.log 2>&1; pip show redis | grep -E "Name|Version"; python investigations/poc/inv-006-background-processing/candidate-a-redis/worker.py'

echo "==RESULTS=="
docker exec "$RNAME" redis-cli LRANGE jobs_done 0 -1
echo "==DEADLETTER=="
docker exec "$RNAME" redis-cli LRANGE jobs_deadletter 0 -1
echo "==QUEUE_EMPTY=="
docker exec "$RNAME" redis-cli LLEN jobs
