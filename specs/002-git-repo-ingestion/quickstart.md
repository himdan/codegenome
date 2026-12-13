# Quickstart / Validation Guide: Git Repository Ingestion (Feature 1)

**Feature**: `002-git-repo-ingestion`
**Status**: Implemented (US1–US4)

Validate the delivered Feature 1 slice (repository registration + Git evidence
ingestion) end-to-end.

## Prerequisites

- Docker + Docker Compose (ADR-0008 baseline)
- Repository checked out on the feature branch/context
- A local test Git repository fixture (or a reachable public HTTPS repository)
- No host PHP/Composer/PostgreSQL client is required

## Command entry points

- `./scripts/bootstrap.sh` — prepare environment/dependencies
- `./scripts/start.sh` — start PostgreSQL + PHP services
- `./scripts/status.sh` — show service status
- `./scripts/test.sh` — run docs checks + PHPUnit in Docker
- `./scripts/verify.sh` — run quality gates (docs + PHPStan + PHPUnit)
- `app:repository:register` — register a local path or HTTPS repository
- `app:ingestion:run` — run synchronous evidence ingestion
- `app:ingestion:status` — inspect repository/run status
- `app:repository:resolve-conflict` — record an explicit conflict resolution

## Scenario 1 — Register a local repository (US1 / AC-001)

1. Prepare a small local Git fixture with a few commits.
2. Register it:
   ```bash
   docker compose run --rm php php bin/console app:repository:register \
     --source=/tmp/fixture-repo --name="Fixture"
   ```
3. Repeat the same registration.

**Verified outcome**

- First call creates the record (canonical identity = normalized absolute path,
  source kind `local_path`, status `active`, `created: true`).
- Second call returns the same repository ID with `created: false`; no duplicate.
- SSH/scp, `http://`, malformed URLs, and embedded-credential URLs are rejected
  with actionable validation errors and no record.

## Scenario 2 — Initial ingestion captures evidence (US2 / AC-002..AC-004)

1. Register the fixture.
2. Run:
   ```bash
   docker compose run --rm php php bin/console app:ingestion:run \
     --repository=<repositoryId>
   ```
3. Inspect status:
   ```bash
   docker compose run --rm php php bin/console app:ingestion:status \
     --repository=<repositoryId>
   ```

**Verified outcome**

- Run status transitions queued → running → `succeeded` with timestamps.
- Commit evidence stores SHA, parent SHAs, author/committer names/emails/raw
  timestamps + UTC normalization, and message.
- File-change evidence stores change type, old/new paths, additions/deletions
  or binary marker, rename/copy scores and modes when reported.
- Merge commits preserve multiple parents; file changes are compared against the
  first parent without duplicating rows.
- Raw Git artifacts are written under `backend/var/ingestion-runs/<runId>/` and
  referenced by `ingestion_run.raw_evidence_ref`.
- No secrets appear in output or persisted diagnostics.

## Scenario 3 — Idempotent incremental re-run (US3 / AC-005, SC-004, SC-005)

1. Re-run ingestion on the unchanged fixture.
2. Add `N` new commits to the fixture.
3. Run ingestion again.

**Verified outcome**

- Unchanged re-run: `commitsIngested=0`, no duplicate evidence.
- After new commits: exactly `N` commits ingested, watermark advances once to the
  new head; fresh unique constraints prevent duplicates.

## Scenario 4 — History rewrite conflict (US4 / AC-006)

1. Ingest a fixture repository.
2. Rewrite fixture history (reset/amend) so the watermark commit is no longer an
   ancestor of head.
3. Run ingestion again.

**Verified outcome**

- Run fails with category `conflict` and `conflictDetected: true`.
- Repository status becomes `conflict`; watermark status becomes `conflict`.
- Prior evidence remains unchanged and queryable.
- Further ingestion is blocked with `conflict_state` until resolution.

## Scenario 5 — Invalid source / safe failure (US4 / AC-007)

1. Register a path that does not exist.
2. Run ingestion.

**Verified outcome**

- Run marked `failed` with `source_unreachable`; actionable safe message.
- Diagnostics include run/repository identifiers and timestamps; no credentials.
- Prior successful evidence and watermark are untouched.

## Scenario 5b — Conflict resolution unblocks ingestion (US4 / AC-006)

1. After Scenario 4, run:
   ```bash
   docker compose run --rm php php bin/console app:repository:resolve-conflict \
     --repository=<repositoryId> \
     --actor=maintainer@example.com \
     --reason="Force-push reviewed; re-baseline approved."
   ```
2. Inspect status and retry ingestion.

**Verified outcome**

- Resolution row records actor/reason/optional note, previous watermark SHA,
  run context, and timestamp.
- Repository returns to `active`; the stale watermark is removed (explicit
  re-baseline), prior evidence is preserved.
- Next ingestion performs a full scan, skips already-ingested commits
  idempotently, ingests only the rewritten/new commits, and advances the
  watermark. No automatic history reconciliation occurs.

## Scenario 6 — Limit exceeded fails safely (FR-026)

1. Run ingestion with `--max-commits=1` on a repo with multiple commits.

**Verified outcome**

- Run fails with `limit_exceeded` and an actionable message stating the limit.
- No partial commit/file-change evidence is committed; watermark unchanged.

## Validation checks

- **DB invariants**: unique repository canonical identity; unique commit evidence
  per repo+SHA; unique file-change deterministic key; one watermark per
  repo+scope.
- **Auditability**: every evidence row links to repository + ingestion run; run
  stores scope/head/git version/config snapshot/raw evidence ref/safe error.
- **Security**: embedded credentials rejected; tokens supplied only at runtime;
  logs/errors sanitized.
- **Tests**: unit tests for normalization/redaction/parsing/conflict policy;
  PostgreSQL integration tests for registration, ingestion, incremental,
  failures, limits, history rewrite, and conflict resolution.

## Validation record (2026-12-13)

- `./scripts/test.sh`: PASS (45 tests, 268 assertions)
- `./scripts/verify.sh`: PASS (docs + PHPStan level 8 + PHPUnit; format gate
  explicitly pending formatter config)
- All scenarios above exercised locally against Docker PostgreSQL 16 and PHP
  8.3.37 containers.
- Scope guard confirmed: no LOC/AST/lineage/ownership/KPI/reporting behavior was
  implemented (FR-002/AC-008).

## References

- Spec: [spec.md](spec.md)
- Plan: [plan.md](plan.md)
- Research: [research.md](research.md)
- Data model: [data-model.md](data-model.md)
- Contracts: [contracts/](contracts/)
- Runbooks: [../../docs/runbooks/local-development.md](../../docs/runbooks/local-development.md)
