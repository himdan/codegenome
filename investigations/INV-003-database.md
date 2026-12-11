# INV-003: Database Technology Investigation

- **ID**: INV-003
- **Area**: database
- **Status**: approved
- **Owner**: Mohamed Chehimi (sole maintainer)
- **Target milestone**: Feature 0 sign-off
- **Decision ADR**: ADR-0004 (Accepted)

## Requirement / Context

Select and validate the initial database capability for CodeGenome per roadmap and Feature 0 constraints. The database must support evidence-based metrics, lineage/provenance, historical consistency, auditability, and reproducible local/CI operation. Feature 0 requires no business functionality and no production schema; this investigation validates viability with a minimal representative schema and Docker-only PoC.

Constitution constraints applied: evidence traceability, reproducibility/determinism/version pinning, DDD boundary isolation (DB as infrastructure adapter), testability/CI operability, historical consistency/auditability, operational simplicity.

**Host constraint (confirmed):** Docker-only execution mandatory. No host database server or DB-specific CLI tools required; all commands ran via Docker containers.

## Candidates

- **Candidate A (preferred provisional, pending approval):** PostgreSQL 16.4 (alpine image), evaluated with PostgreSQL-native features but no mandatory extensions.
- **Candidate B:** MySQL 8.4.3.
- **Candidate C:** SQLite 3.46.1 (embedded), evaluated via pinned container image.

No additional candidates added.

## Evaluation Criteria (priority order)

1. **Data integrity and auditability** (FK/unique/check constraints, transactions, immutable/versioned results, evidence queryability, reproducibility from stored evidence+version).
2. **Schema and migration discipline** (versioned deterministic migrations, forward-only/rollback strategy, schema evolution, backend compatibility, failure handling).
3. **Query and indexing capabilities** (joins, temporal/repo-scoped indexes, aggregations, JSON querying where useful, recursive/graph-like queries).
4. **Reproducibility and developer workflow** (pinned images/digests, Docker Compose operability, deterministic init/migration, CI-friendly setup, persistent volumes/reset behavior).
5. **Operational simplicity and resilience** (backup/restore, storage growth/maintenance, diagnostics, concurrency behavior, local/prod operability).
6. **Performance** (qualitative/correctness-first in this small PoC; no synthetic overclaim).

## Comparative Matrix (evidence + assessment)

| Criterion | PostgreSQL 16.4 (A) | MySQL 8.4.3 (B) | SQLite 3.46.1 (C) |
|---|---|---|---|
| Docker-only PoC | **Pass.** Pinned image, healthcheck, migrations, seed, queries, constraints, tx rollback, restart persistence, pg_dump backup all executed in Docker. | **Pass.** Pinned image, readiness wait, migrations, seed, queries, constraints, tx rollback, restart persistence, mysqldump backup all executed in Docker. | **Pass (embedded).** Pinned container image used (no host sqlite). Schema/seed/queries/constraints/tx rollback/file persistence/backup-copy+restore check executed in Docker. |
| Integrity/auditability | Strong. FK/UNIQUE/CHECK enforced; transactions/rollback OK. Relational source of truth + JSONB payloads. Versioned metric definitions/results coexisted. | Strong. FK/UNIQUE/CHECK enforced; transaction rollback OK. JSON column used for metadata/payload. | Good for single-node. FK/UNIQUE/CHECK enforced when `PRAGMA foreign_keys=ON`; transaction rollback OK. No concurrent multi-user server model. |
| Migration discipline | SQL migrations (`001_init.sql`, `002_seed_and_queries.sql`) applied deterministically with `psql -v ON_ERROR_STOP=1`. Compatible with Doctrine Migrations (Symfony), Alembic (Python), or framework-independent SQL runner. | Same SQL migration pattern applied with `mysql` client. Compatible with Doctrine/Alembic/framework-independent SQL runner. | SQL migrations applied via sqlite3 CLI. Good for local/CI embedded cases; less suited for central multi-worker service. |
| Query/indexing | Passed all 4 required queries including recursive CTE lineage traversal. B-tree + composite indexes created. JSONB available (not required for core relations). | Passed all 4 required queries including recursive CTE. B-tree/composite indexes created. JSON supported; JSONB not native like PostgreSQL. | Passed all 4 required queries including recursive CTE. Indexes created. JSON stored as TEXT in PoC (SQLite JSON functions exist but less aligned than PG JSONB for rich indexing/use). |
| Reproducibility/dev workflow | Pinned tag+digest recorded; volume persistence verified after container restart. Easy Docker Compose fit. | Pinned tag+digest recorded; volume persistence verified after restart. Compose fit good. | Pinned image tag+digest recorded; file persistence/backup copy verified. Very easy local/CI; not central service. |
| Operational simplicity/resilience | Mature backup/restore (`pg_dump` produced dump). Strong concurrency model for multi-user/workers. Operationally familiar. | `mysqldump` produced dump. Good concurrency; operationally familiar but different tuning semantics. | Backup is file copy (simple). Weak fit for concurrent workers/centralized multi-user workloads; single-writer constraints. |
| Performance (qualitative) | Expected strong fit for relational joins/aggregations/time-range queries and moderate-high write concurrency; not benchmarked. | Expected good relational performance; not benchmarked. | Good for small/local single-process workloads; not suitable for concurrent centralized ingestion/analysis workers. |

## Evidence

### Environment / host constraint

- Docker-only. No host DB server/CLI used.
- Pinned images/digests:
  - `postgres:16.4-alpine` -> `postgres@sha256:5660c2cbfea50c7a9127d17dc4e48543eedd3d7a41a595a2dfa572471e37e64c`
  - `mysql:8.4.3` -> `mysql@sha256:106d5197fd8e4892980469ad42eb20f7a336bd81509aae4ee175d852f5cc4565`
  - `keinos/sqlite3:3.46.1` -> `keinos/sqlite3@sha256:055d4be20d868f4077598cbbc33ce4ff39dbefbbe0b87e39ca7b70f9f51caf51`

PoC source: `investigations/poc/inv-003-database/` (Postgres/MySQL/SQLite migrations + run scripts).

### Common representative schema (minimal)

Modeled: `repository`, `commit_record`, `snapshot`, `file_change`, `code_entity`, `lineage_event`, `contributor`, `metric_definition`, `calculation_run`, `metric_result`, `evidence_record`.

Invariants demonstrated: repo/commit/snapshot/file-change/lineage/metric-result/evidence relationships via FKs; unique repo+sha / repo+entity_key / metric code+version / run uniqueness; non-negative file_change check; metric_definition version > 0 check; coexisting calculation results for different metric definition versions.

Required queries executed on all candidates:
1. Metric results for a repository over a time range.
2. Evidence records supporting a particular result.
3. Lineage history of a code entity (recursive CTE).
4. Results grouped by contributor and calculation version.

### Candidate A: PostgreSQL (PoC executed)

Files: `investigations/poc/inv-003-database/postgres/` (`migrations/001_init.sql`, `migrations/002_seed_and_queries.sql`, `run.sh`).

Exact command:
- `bash investigations/poc/inv-003-database/postgres/run.sh`

Observed result: **PASS**.
- Version: `PostgreSQL 16.4 on x86_64-pc-linux-musl ... 64-bit`.
- Migrations applied with `ON_ERROR_STOP=1`; seed inserted.
- Q1 returned 2 rows (CHURN v1/v2 over time range). Q2 returned evidence row for result 2 with source ref/payload/commit sha. Q3 recursive CTE returned lineage chain (created, moved). Q4 grouped totals by contributor+metric version.
- Constraint checks: UNIQUE rejected (`commit_record_repository_id_sha_key`), CHECK rejected (`file_change_additions_check`). FK rejection verified (invalid `commit_id=999` rejected as FK violation). *Note:* first run script version used a conflicting explicit `file_change.id`, producing a PK violation before the FK check; script was fixed to use `id=99` and rerun successfully (FK rejected as intended).
- Transaction rollback: inserted temp contributor then rolled back; count = 0.
- Restart persistence: after container restart, counts = 2 commits / 2 metric results.
- Backup: `pg_dump` produced `/tmp/opencode/inv003-pg.dump.sql` (26K).

### Candidate B: MySQL (PoC executed)

Files: `investigations/poc/inv-003-database/mysql/` (`migrations/001_init.sql`, `migrations/002_seed_and_queries.sql`, `run.sh`).

Exact command:
- `bash investigations/poc/inv-003-database/mysql/run.sh`

Observed result: **PASS**.
- Version: `8.4.3`.
- Migrations/seed applied.
- Q1-Q4 returned expected rows; recursive CTE query succeeded.
- Constraint checks: FK rejected (`ERROR 1452`), UNIQUE rejected (`ERROR 1062` duplicate repo+sha), CHECK rejected (`ERROR 3819 chk_additions`).
- Transaction rollback: count = 0.
- Restart persistence: 2 commits / 2 results after restart.
- Backup: `mysqldump` produced `/tmp/opencode/inv003-mysql.dump.sql` (14K).

Note: initial MySQL run script used `mysqladmin/mysql -proot` causing access-denied before readiness; script fixed to `-uroot -proot` and rerun successfully.

### Candidate C: SQLite (PoC executed)

Files: `investigations/poc/inv-003-database/sqlite/` (`migrations/001_init.sql`, `migrations/002_seed.sql`, `run.sh`).

Exact command:
- `bash investigations/poc/inv-003-database/sqlite/run.sh`

Observed result: **PASS (with constraints/limitations)**.
- Version: `3.46.1 ... (64-bit)`.
- Migrations/seed applied in container.
- Q1-Q4 returned expected rows; recursive CTE succeeded.
- Constraint checks: FK rejected when `PRAGMA foreign_keys=ON`; UNIQUE rejected; CHECK rejected.
- Transaction rollback: count = 0.
- File persistence verified by re-opening DB file; backup copy + restore-copy count check succeeded (`2` rows).

Limitations observed/assessed: embedded single-file DB; not appropriate for concurrent workers/centralized multi-user CodeGenome workloads; JSONB not native (TEXT JSON used in PoC); operational model differs from server RDBMS.

## Proof of Concept / Spike

- **Scope**: Minimal Docker-only schema/migration/constraint/query/persistence/backup spike per candidate using a representative CodeGenome data model (no production schema, no business features).
- **Commands run**:
  - `bash investigations/poc/inv-003-database/postgres/run.sh` (pinned `postgres:16.4-alpine`) — PASS (after fixing FK-check script to avoid explicit PK collision).
  - `bash investigations/poc/inv-003-database/mysql/run.sh` (pinned `mysql:8.4.3`) — PASS (after fixing MySQL auth flag in script).
  - `bash investigations/poc/inv-003-database/sqlite/run.sh` (pinned `keinos/sqlite3:3.46.1`) — PASS (after `chmod 777` on mounted work dir for container user).
- **Result**: **EVIDENCE CAPTURED FOR ALL 3 CANDIDATES**. All passed required schema/seed/4 queries/constraint checks/tx rollback/persistence/backup checks within their model; SQLite limitations noted for concurrent centralized workloads.
- **Constraints observed**:
  - Docker-only execution worked for all candidates.
  - MySQL readiness/auth flags needed care (`-uroot -proot`); script fixed.
  - SQLite container needed writable mounted directory permissions.
  - Small PoC validates viability/correctness, not production-scale performance.

## Migration Tooling Assessment

- **Doctrine Migrations (Symfony/PHP):** good fit if Symfony backend is selected; supports versioned migrations, SQL/PHP migrations, Doctrine DBAL integration. Keep migrations versioned and review generated SQL.
- **Alembic (Python/FastAPI):** good fit for Python backend; versioned migrations with autogenerate possible but requires review for deterministic/auditable SQL.
- **Framework-independent SQL migrations:** strongest for auditability/reproducibility and cross-runtime portability; simplest for Feature 0/early phases. Recommended principle: versioned, checksum-reviewed SQL migrations (forward-only by default; rollback only where safe and explicitly tested).

Migration principles (independent of final framework): pinned DB version, deterministic ordered migrations, no destructive migration without explicit data-preservation plan, CI applies migrations from empty DB, failures fail fast.

## Risks / Tradeoffs

- PostgreSQL: slightly more operational surface than SQLite, but appropriate for central multi-user/concurrent workloads.
- MySQL: viable, but JSONB/advanced ecosystem ergonomics and some semantics differ; PostgreSQL better aligns with preferred backend stack and evidence-query needs.
- SQLite: excellent local simplicity but unacceptable as primary centralized DB for concurrent workers/multi-user CodeGenome deployment.
- PoC used minimal schema and small dataset; does not prove performance at scale.

## Recommendation

**Approved selection: PostgreSQL 16.4 (Candidate A)** as the initial CodeGenome database. Approved by Mohamed Chehimi (sole maintainer; recorded consensus), 2026-12-11.

Rationale: strongest overall fit for integrity/auditability, JSONB+relational model, recursive lineage queries, migration ecosystem compatibility (including Symfony/Doctrine), Docker/CI reproducibility, and future concurrent worker/API workloads. MySQL is viable fallback; SQLite is limited to local/embedded/test scenarios only.

## Unresolved Questions

- Pin final PostgreSQL minor/patch image digest and backup/restore procedure for real environments.
- Confirm migration runner choice once backend ADR is approved (Doctrine Migrations preferred with Symfony).
- Define retention/partitioning strategy only when evidence shows scale need (no premature partitioning).
- Define backup schedule/encryption/restore verification runbook for production-like environments.

## References

- Spec: `specs/001-project-foundation/spec.md`
- Constitution: `.specify/memory/constitution.md`
- Roadmap: `roadmap.md`
- ADR: `docs/adr/0004-database-technology.md` (Proposed)
- PoC: `investigations/poc/inv-003-database/`
