#!/usr/bin/env bash
set -euo pipefail
PG_IMG="postgres:16.4-alpine"
PY_IMG="python:3.12-alpine3.20"
NET="inv006b-net"
DB="inv006-pg"
ROOT="$(cd "$(dirname "$0")/../../../.." && pwd)"
mkdir -p /tmp/opencode

cleanup(){ docker rm -f "$DB" >/dev/null 2>&1 || true; docker network rm "$NET" >/dev/null 2>&1 || true; }
cleanup
trap cleanup EXIT

docker network create "$NET" >/dev/null
docker run -d --name "$DB" --network "$NET" -e POSTGRES_PASSWORD=postgres -e POSTGRES_DB=codegenome "$PG_IMG" >/dev/null
for i in $(seq 1 30); do docker exec "$DB" pg_isready -U postgres -d codegenome >/dev/null 2>&1 && break; sleep 1; done

echo "==VERSIONS=="
docker image inspect "$PG_IMG" --format '{{index .RepoDigests 0}}' || true
docker run --rm "$PY_IMG" python --version

echo "==SCHEMA=="
docker exec -i "$DB" psql -v ON_ERROR_STOP=1 -U postgres -d codegenome <<'SQL'
CREATE TABLE jobs (
  id bigserial PRIMARY KEY,
  payload jsonb NOT NULL,
  status text NOT NULL DEFAULT 'pending',
  attempts int NOT NULL DEFAULT 0,
  available_at timestamptz NOT NULL DEFAULT now(),
  processed_at timestamptz NULL,
  last_error text NULL
);
INSERT INTO jobs(payload) VALUES
 ('{"id":"job-1","kind":"analyze","fail_once":false}'),
 ('{"id":"job-2","kind":"analyze","fail_once":true}'),
 ('{"id":"job-3","kind":"analyze","fail_once":false}');
SELECT id, payload->>'id' as job, status, attempts FROM jobs ORDER BY id;
SQL

echo "==WORKER=="
docker run --rm --network "$NET" -v "$ROOT":/work -w /work -e DATABASE_URL="postgresql://postgres:postgres@${DB}:5432/codegenome" "$PY_IMG" sh -eu -c 'pip install --disable-pip-version-check --no-cache-dir "psycopg[binary]==3.2.3" >/tmp/pip.log 2>&1; pip show psycopg-binary | grep -E "Name|Version"; python investigations/poc/inv-006-background-processing/candidate-b-postgres/worker.py'

echo "==RESULTS=="
docker exec "$DB" psql -U postgres -d codegenome -c "SELECT id, payload->>'id' as job, status, attempts, (last_error is not null) as has_error, (processed_at is not null) as processed FROM jobs ORDER BY id;"
