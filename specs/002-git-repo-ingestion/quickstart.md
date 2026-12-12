# Quickstart / Validation Guide: Git Repository Ingestion (Feature 1 Plan)

**Feature**: `002-git-repo-ingestion`  
**Purpose**: Validate the planned Feature 1 slice (repository registration + Git evidence ingestion) end-to-end once implementation tasks are completed.

## Prerequisites

- Docker + Docker Compose (ADR-0008 baseline)
- Repository checked out on branch/context for `002-git-repo-ingestion`
- Approved ADR constraints available: ADR-0001, ADR-0004, ADR-0005, ADR-0007, ADR-0008
- A local test Git repository fixture (or a reachable public HTTPS repository) for ingestion

No host PHP/Composer/PostgreSQL client is required for normal workflow; commands run via project scripts/Docker wrappers.

## Planned command entry points (v1)

> These commands are design targets from this plan; implementation tasks will wire them.

- `./scripts/bootstrap.sh` — prepare environment/dependencies
- `./scripts/start.sh` — start required services (PostgreSQL + app runtime when scaffolded)
- `./scripts/status.sh` — show service/ingestion readiness status
- `./scripts/test.sh` — run automated tests/checks
- `./scripts/verify.sh` — run quality gates
- App command (planned): `app:repository:register`
- App command (planned): `app:ingestion:run`
- App command (planned): `app:ingestion:status`

## Scenario 1 — Register a local repository (US1 / AC-001)

1. Prepare a small local Git fixture with a few commits.
2. Run registration command with `--name` and local `--source` path.
3. Repeat the same registration.

**Expected**
- First call creates a repository record with canonical identity `local_path:<normalized_absolute_path>`.
- Response includes repository ID, source kind, status `active`.
- Second call does not create a duplicate; returns clear already-registered/existing-record result.
- Invalid source (missing path / unsupported SSH / HTTPS URL with embedded credentials) fails with actionable validation error.

## Scenario 2 — Initial ingestion captures evidence (US2 / AC-002, AC-003, AC-004)

1. Register a known fixture repository (local path or public HTTPS URL).
2. Trigger ingestion for that repository.
3. Query ingestion status for repository/run.

**Expected**
- An `IngestionRun` record exists with status transitions ending in `succeeded` (or `failed` with safe diagnostics).
- Commit evidence rows exist for default-branch/head scope commits with SHA, parents, author/committer raw fields, timestamps, message, repository/run linkage.
- File-change evidence rows exist with path/change type and additions/deletions or binary marker; rename/copy metadata preserved when reported.
- No secrets appear in command output/logs.

## Scenario 3 — Idempotent incremental re-run (US3 / AC-005, SC-004, SC-005)

1. Run ingestion for a repository that was already ingested.
2. Confirm counts.
3. Add `N` new commits to the fixture source (or use a fixture that advances).
4. Run ingestion again.

**Expected**
- First re-run on unchanged repo: `commitsIngested=0` (or only skipped), no duplicate commit/file-change rows.
- After adding `N` commits: only `N` new commits ingested; watermark advances once to new head.
- Unique constraints/idempotent logic prevent duplicate evidence.

## Scenario 4 — History rewrite conflict (Edge case / AC-006)

1. Ingest a fixture repository.
2. Rewrite fixture history (rebase/amend) so previous watermark commit is no longer ancestor of head.
3. Run incremental ingestion again.

**Expected**
- Run fails with `conflict` category and actionable safe message.
- Repository ingestion state marked conflict; incremental ingestion blocked.
- Prior evidence remains unchanged/queryable.

## Scenario 5 — Invalid source / safe failure (US4 / AC-007)

1. Register or attempt ingestion for an unreachable/invalid source.
2. Inspect run/repository status.

**Expected**
- Run marked `failed` with safe category/message (e.g., `source_unreachable` / `validation`).
- Diagnostics include run/repo identifiers and timestamps; no credentials/raw secrets.
- No prior successful evidence corrupted.

## Scenario 5b — Conflict resolution unblocks ingestion (US4 / AC-006)

1. After Scenario 4 leaves the repository in conflict, run the explicit resolution command (planned: `app:repository:resolve-conflict`) with repository ID, actor, and reason.
2. Inspect repository status.
3. Retry ingestion.

**Expected**
- Resolution action is recorded with actor/reason/timestamp (auditable).
- Repository conflict state is cleared only by explicit operator action.
- Prior evidence remains unchanged; no automatic history reconciliation occurs.
- Retry does not silently resume from the pre-conflict watermark. The explicit resolution action is recorded first; any post-resolution baseline/recovery step required by runbook policy is also explicit and auditable (v1: no automatic history reconciliation). The next ingestion either succeeds only after that documented recovery step or fails with an actionable "conflict resolved but baseline action required" (or equivalent) error; the validation record captures which outcome occurred.

## Scenario 6 — Limit exceeded fails safely (FR-026)

1. Set a low limit (e.g., `--max-commits=1`) on a repo with multiple commits.
2. Trigger ingestion.

**Expected**
- Run fails with `limit_exceeded`.
- Message is actionable and states limit.
- No partial commit/file-change evidence committed for that failed run.

## Validation checks (implementation phase)

- **DB invariants**: unique repository canonical identity; unique commit evidence per repo+SHA; unique file-change deterministic key; one active watermark per repo+scope.
- **Auditability**: every evidence row links to repository and ingestion run; run stores scope/git version/config snapshot/safe error.
- **Security**: HTTPS URLs with embedded credentials rejected; logs/errors redacted.
- **Tests**: unit tests for normalization/conflict/idempotency rules; integration tests for Git adapter + PostgreSQL persistence; regression tests for any defect found.

## References

- Spec: [spec.md](spec.md)
- Plan: [plan.md](plan.md)
- Research: [research.md](research.md)
- Data model: [data-model.md](data-model.md)
- Contracts: [contracts/](contracts/)
