#!/usr/bin/env bash
set -euo pipefail
IMG="postgres:16.4-alpine"
NAME="inv003-pg"
VOL="inv003_pg_data"
DIR="$(cd "$(dirname "$0")" && pwd)"
docker volume rm -f "$VOL" >/dev/null 2>&1 || true
docker rm -f "$NAME" >/dev/null 2>&1 || true
docker volume create "$VOL" >/dev/null
docker run -d --name "$NAME" -e POSTGRES_PASSWORD=postgres -e POSTGRES_DB=codegenome -v "$VOL":/var/lib/postgresql/data "$IMG" >/dev/null
for i in $(seq 1 30); do docker exec "$NAME" pg_isready -U postgres -d codegenome >/dev/null 2>&1 && break; sleep 1; done
docker exec "$NAME" psql -U postgres -d codegenome -c 'select version();'
docker exec -i "$NAME" psql -v ON_ERROR_STOP=1 -U postgres -d codegenome < "$DIR/migrations/001_init.sql"
docker exec -i "$NAME" psql -v ON_ERROR_STOP=1 -U postgres -d codegenome < "$DIR/migrations/002_seed_and_queries.sql"
echo '---Q1---'
docker exec "$NAME" psql -U postgres -d codegenome -c "SELECT mr.id, md.code, md.version, cr.version_label, mr.value_numeric FROM metric_result mr JOIN calculation_run cr ON cr.id=mr.calculation_run_id JOIN metric_definition md ON md.id=mr.metric_definition_id JOIN snapshot s ON s.id=cr.snapshot_id WHERE cr.repository_id=1 AND s.captured_at >= '2026-12-01' AND s.captured_at < '2026-12-31' ORDER BY mr.id;"
echo '---Q2---'
docker exec "$NAME" psql -U postgres -d codegenome -c "SELECT er.id, er.source_ref, er.payload, c.sha FROM evidence_record er JOIN metric_result mr ON mr.id=er.metric_result_id JOIN commit_record c ON c.id=er.commit_id WHERE mr.id=2 ORDER BY er.id;"
echo '---Q3---'
docker exec "$NAME" psql -U postgres -d codegenome -c "WITH RECURSIVE chain AS (SELECT id, entity_id, from_entity_id, commit_id, event_type, occurred_at FROM lineage_event WHERE entity_id=1 UNION ALL SELECT le.id, le.entity_id, le.from_entity_id, le.commit_id, le.event_type, le.occurred_at FROM lineage_event le JOIN chain ch ON le.from_entity_id = ch.entity_id) SELECT * FROM chain ORDER BY occurred_at, id;"
echo '---Q4---'
docker exec "$NAME" psql -U postgres -d codegenome -c "SELECT co.display_name, md.version AS metric_version, sum(mr.value_numeric) AS total FROM metric_result mr JOIN contributor co ON co.id=mr.contributor_id JOIN metric_definition md ON md.id=mr.metric_definition_id GROUP BY co.display_name, md.version ORDER BY co.display_name, md.version;"
echo '---FK---'
docker exec "$NAME" psql -U postgres -d codegenome -c "INSERT INTO file_change(id,commit_id,path,additions,deletions) VALUES (99,999,'x',1,0);" && echo FK_UNEXPECTED || echo FK_REJECTED
echo '---UNIQUE---'
docker exec "$NAME" psql -U postgres -d codegenome -c "INSERT INTO commit_record(id,repository_id,sha,author_id,committed_at,message) VALUES (99,1,'c1',1,now(),'dup');" && echo UNIQUE_UNEXPECTED || echo UNIQUE_REJECTED
echo '---CHECK---'
docker exec "$NAME" psql -U postgres -d codegenome -c "INSERT INTO file_change(commit_id,path,additions,deletions) VALUES (1,'bad',-1,0);" && echo CHECK_UNEXPECTED || echo CHECK_REJECTED
echo '---TX---'
docker exec "$NAME" psql -U postgres -d codegenome -c "BEGIN; INSERT INTO contributor(id,email,display_name) VALUES (99,'tx@example.com','TX'); ROLLBACK; SELECT count(*) AS tx_count FROM contributor WHERE email='tx@example.com';"
echo '---RESTART---'
docker restart "$NAME" >/dev/null
for i in $(seq 1 30); do docker exec "$NAME" pg_isready -U postgres -d codegenome >/dev/null 2>&1 && break; sleep 1; done
docker exec "$NAME" psql -U postgres -d codegenome -c "SELECT count(*) AS commits FROM commit_record; SELECT count(*) AS results FROM metric_result;"
echo '---BACKUP---'
docker exec "$NAME" pg_dump -U postgres -d codegenome > /tmp/opencode/inv003-pg.dump.sql
ls -lh /tmp/opencode/inv003-pg.dump.sql
