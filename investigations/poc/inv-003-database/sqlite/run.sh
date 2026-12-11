#!/usr/bin/env bash
set -euo pipefail
IMG="keinos/sqlite3:3.46.1"
DIR="$(cd "$(dirname "$0")" && pwd)"
WORK="/tmp/opencode/inv003-sqlite"
mkdir -p "$WORK"
chmod 777 "$WORK"
rm -f "$WORK/db.sqlite" "$WORK/db2.sqlite"
# schema + seed
docker run --rm -v "$DIR/migrations":/migrations -v "$WORK":/data "$IMG" sqlite3 /data/db.sqlite ".read /migrations/001_init.sql"
docker run --rm -v "$DIR/migrations":/migrations -v "$WORK":/data "$IMG" sqlite3 /data/db.sqlite ".read /migrations/002_seed.sql"
echo '---VERSION---'
docker run --rm "$IMG" sqlite3 --version
echo '---Q1---'
docker run --rm -v "$WORK":/data "$IMG" sqlite3 /data/db.sqlite "SELECT mr.id, md.code, md.version, cr.version_label, mr.value_numeric FROM metric_result mr JOIN calculation_run cr ON cr.id=mr.calculation_run_id JOIN metric_definition md ON md.id=mr.metric_definition_id JOIN snapshot s ON s.id=cr.snapshot_id WHERE cr.repository_id=1 AND s.captured_at >= '2026-12-01' AND s.captured_at < '2026-12-31' ORDER BY mr.id;"
echo '---Q2---'
docker run --rm -v "$WORK":/data "$IMG" sqlite3 /data/db.sqlite "SELECT er.id, er.source_ref, er.payload, c.sha FROM evidence_record er JOIN metric_result mr ON mr.id=er.metric_result_id JOIN commit_record c ON c.id=er.commit_id WHERE mr.id=2 ORDER BY er.id;"
echo '---Q3---'
docker run --rm -v "$WORK":/data "$IMG" sqlite3 /data/db.sqlite "WITH RECURSIVE chain(id, entity_id, from_entity_id, commit_id, event_type, occurred_at) AS (SELECT id, entity_id, from_entity_id, commit_id, event_type, occurred_at FROM lineage_event WHERE entity_id=1 UNION ALL SELECT le.id, le.entity_id, le.from_entity_id, le.commit_id, le.event_type, le.occurred_at FROM lineage_event le JOIN chain ch ON le.from_entity_id = ch.entity_id) SELECT * FROM chain ORDER BY occurred_at, id;"
echo '---Q4---'
docker run --rm -v "$WORK":/data "$IMG" sqlite3 /data/db.sqlite "SELECT co.display_name, md.version AS metric_version, sum(mr.value_numeric) AS total FROM metric_result mr JOIN contributor co ON co.id=mr.contributor_id JOIN metric_definition md ON md.id=mr.metric_definition_id GROUP BY co.display_name, md.version ORDER BY co.display_name, md.version;"
echo '---FK---'
docker run --rm -v "$WORK":/data "$IMG" sqlite3 /data/db.sqlite "PRAGMA foreign_keys=ON; INSERT INTO file_change(commit_id,path,additions,deletions) VALUES (999,'x',1,0);" && echo FK_UNEXPECTED || echo FK_REJECTED
echo '---UNIQUE---'
docker run --rm -v "$WORK":/data "$IMG" sqlite3 /data/db.sqlite "INSERT INTO commit_record(id,repository_id,sha,author_id,committed_at,message) VALUES (99,1,'c1',1,'2026-12-01T10:00:00Z','dup');" && echo UNIQUE_UNEXPECTED || echo UNIQUE_REJECTED
echo '---CHECK---'
docker run --rm -v "$WORK":/data "$IMG" sqlite3 /data/db.sqlite "INSERT INTO file_change(commit_id,path,additions,deletions) VALUES (1,'bad',-1,0);" && echo CHECK_UNEXPECTED || echo CHECK_REJECTED
echo '---TX---'
docker run --rm -v "$WORK":/data "$IMG" sqlite3 /data/db.sqlite "BEGIN; INSERT INTO contributor(id,email,display_name) VALUES (99,'tx@example.com','TX'); ROLLBACK; SELECT count(*) AS tx_count FROM contributor WHERE email='tx@example.com';"
echo '---PERSISTENCE---'
docker run --rm -v "$WORK":/data "$IMG" sqlite3 /data/db.sqlite "SELECT count(*) AS commits FROM commit_record; SELECT count(*) AS results FROM metric_result;"
echo '---BACKUP---'
docker run --rm -v "$WORK":/data "$IMG" sh -c "cp /data/db.sqlite /data/db.backup && ls -lh /data/db.backup"
echo '---RESTORE-CHECK---'
docker run --rm -v "$WORK":/data "$IMG" sh -c "cp /data/db.backup /data/db2.sqlite && sqlite3 /data/db2.sqlite 'SELECT count(*) FROM metric_result;'"
