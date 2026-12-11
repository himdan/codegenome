# ADR-0004: Database Technology for Evidence and Metrics Store

- **ID**: ADR-0004
- **Title**: Database Technology for Evidence and Metrics Store
- **Status**: Proposed
- **Date**: 2026-12-11
- **Deciders**: Mohamed Chehimi (sole maintainer; pending review)

## Context

Feature 0 requires selecting/validating the initial database technology without implementing business functionality or a production schema. CodeGenome needs a durable store for repositories, commits/snapshots, file changes, code entities, lineage events, metric definitions/calculation runs/results, and evidence records. The constitution requires evidence traceability, reproducibility, historical consistency/auditability, DDD boundary isolation, and operational simplicity.

Host constraint: Docker-only execution is mandatory; no host database server or DB-specific CLI tools were used for PoCs.

INV-003 evaluated three candidates with minimal Docker-only PoCs and a representative relational schema:
- PostgreSQL 16.4 (alpine)
- MySQL 8.4.3
- SQLite 3.46.1 (embedded, containerized)

## Decision

**Proposed (not approved):** Select **PostgreSQL** as the provisional initial database for CodeGenome.

This selection is for the primary evidence/metrics relational store. It does not mandate PostgreSQL extensions for Feature 0, does not introduce graph-database requirements, does not require premature partitioning/sharding, and does not permit storing entire Git repositories or source files in the database. JSONB may be used for flexible metadata/selected evidence payloads, but standard relational tables and constraints remain the source of truth for core relationships.

## Alternatives Considered

- **MySQL 8.4.3**: viable PoC (migrations, queries including recursive CTE, FK/unique/check constraints, tx rollback, restart persistence, mysqldump backup passed). Rejected as provisional primary choice due weaker alignment with preferred backend/migration ecosystem and PostgreSQL-native JSONB/operational fit for evidence-heavy relational queries.
- **SQLite 3.46.1**: viable embedded PoC (constraints/recursive CTE/rollback/persistence/file backup checks passed in container). Rejected as primary centralized database because it is unsuitable for concurrent workers and centralized multi-user workloads; may remain useful for isolated local/test scenarios only.
- **Additional candidates**: none evaluated.

## Consequences

### Positive
- Strong relational integrity and transaction semantics for evidence/audit trails.
- JSONB + relational model supports flexible metadata without unstructured domain storage.
- Recursive CTEs support lineage traversal; B-tree/composite indexes support repo/time/contributor queries.
- Good Docker/CI reproducibility and mature backup/restore tooling (`pg_dump`).

### Negative / Tradeoffs
- More operational surface than SQLite for local-only use.
- Requires disciplined migration/version pinning and backup/restore runbooks.
- Small PoC does not prove production-scale performance.

### Follow-up
- If approved: pin PostgreSQL minor/patch image by digest, define Docker Compose service/healthcheck/volume/reset workflow, and document backup/restore verification.
- Adopt versioned deterministic migrations (forward-only by default). Preferred runner when Symfony/PHP is approved: Doctrine Migrations; Alembic remains an option for Python contexts; framework-independent SQL migrations are acceptable as baseline.
- Define schema evolution rules that preserve historical evidence and metric-definition/run versioning.
- Re-review evidence and explicitly approve/reject this ADR (do not mark Accepted silently).

## References

- Investigation: `investigations/INV-003-database.md`
- PoC: `investigations/poc/inv-003-database/`
- Spec: `specs/001-project-foundation/spec.md`
- Constitution: `.specify/memory/constitution.md`
- Roadmap: `roadmap.md`

## Supersession

- **Supersedes**: -
- **Superseded by**: -
