#!/usr/bin/env bash
set -euo pipefail
IMG="mysql:8.4.3"
NAME="inv003-mysql"
VOL="inv003_mysql_data"
DIR="$(cd "$(dirname "$0")" && pwd)"
docker rm -f "$NAME" >/dev/null 2>&1 || true
docker volume rm -f "$VOL" >/dev/null 2>&1 || true
docker volume create "$VOL" >/dev/null
docker run -d --name "$NAME" -e MYSQL_ROOT_PASSWORD=root -e MYSQL_DATABASE=codegenome -v "$VOL":/var/lib/mysql "$IMG" >/dev/null
for i in $(seq 1 60); do docker exec "$NAME" mysqladmin ping -uroot -proot --silent >/dev/null 2>&1 && break; sleep 2; done
docker exec "$NAME" mysql -uroot -proot -e 'SELECT VERSION();'
docker exec -i "$NAME" mysql -uroot -proot codegenome < "$DIR/migrations/001_init.sql"
docker exec -i "$NAME" mysql -uroot -proot codegenome < "$DIR/migrations/002_seed_and_queries.sql"
echo '---Q1---'
docker exec "$NAME" mysql -uroot -proot codegenome -e "SELECT mr.id, md.code, md.version, cr.version_label, mr.value_numeric FROM metric_result mr JOIN calculation_run cr ON cr.id=mr.calculation_run_id JOIN metric_definition md ON md.id=mr.metric_definition_id JOIN snapshot s ON s.id=cr.snapshot_id WHERE cr.repository_id=1 AND s.captured_at >= '2026-12-01' AND s.captured_at < '2026-12-31' ORDER BY mr.id;"
echo '---Q2---'
docker exec "$NAME" mysql -uroot -proot codegenome -e "SELECT er.id, er.source_ref, er.payload, c.sha FROM evidence_record er JOIN metric_result mr ON mr.id=er.metric_result_id JOIN commit_record c ON c.id=er.commit_id WHERE mr.id=2 ORDER BY er.id;"
echo '---Q3---'
docker exec "$NAME" mysql -uroot -proot codegenome -e "WITH RECURSIVE chain AS (SELECT id, entity_id, from_entity_id, commit_id, event_type, occurred_at FROM lineage_event WHERE entity_id=1 UNION ALL SELECT le.id, le.entity_id, le.from_entity_id, le.commit_id, le.event_type, le.occurred_at FROM lineage_event le JOIN chain ch ON le.from_entity_id = ch.entity_id) SELECT * FROM chain ORDER BY occurred_at, id;"
echo '---Q4---'
docker exec "$NAME" mysql -uroot -proot codegenome -e "SELECT co.display_name, md.version AS metric_version, sum(mr.value_numeric) AS total FROM metric_result mr JOIN contributor co ON co.id=mr.contributor_id JOIN metric_definition md ON md.id=mr.metric_definition_id GROUP BY co.display_name, md.version ORDER BY co.display_name, md.version;"
echo '---FK---'
docker exec "$NAME" mysql -uroot -proot codegenome -e "INSERT INTO file_change(id,commit_id,path,additions,deletions) VALUES (99,999,'x',1,0);" && echo FK_UNEXPECTED || echo FK_REJECTED
echo '---UNIQUE---'
docker exec "$NAME" mysql -uroot -proot codegenome -e "INSERT INTO commit_record(id,repository_id,sha,author_id,committed_at,message) VALUES (99,1,'c1',1,now(),'dup');" && echo UNIQUE_UNEXPECTED || echo UNIQUE_REJECTED
echo '---CHECK---'
docker exec "$NAME" mysql -uroot -proot codegenome -e "INSERT INTO file_change(id,commit_id,path,additions,deletions) VALUES (100,1,'bad',-1,0);" && echo CHECK_UNEXPECTED || echo CHECK_REJECTED
echo '---TX---'
docker exec "$NAME" mysql -uroot -proot codegenome -e "START TRANSACTION; INSERT INTO contributor(id,email,display_name) VALUES (99,'tx@example.com','TX'); ROLLBACK; SELECT count(*) AS tx_count FROM contributor WHERE email='tx@example.com';"
echo '---RESTART---'
docker restart "$NAME" >/dev/null
for i in $(seq 1 60); do docker exec "$NAME" mysqladmin ping -uroot -proot --silent >/dev/null 2>&1 && break; sleep 2; done
docker exec "$NAME" mysql -uroot -proot codegenome -e "SELECT count(*) AS commits FROM commit_record; SELECT count(*) AS results FROM metric_result;"
echo '---BACKUP---'
docker exec "$NAME" mysqldump -uroot -proot codegenome > /tmp/opencode/inv003-mysql.dump.sql
ls -lh /tmp/opencode/inv003-mysql.dump.sql
