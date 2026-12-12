# Phase 0 Research: Git Repository Ingestion

**Feature**: `002-git-repo-ingestion`  
**Date**: 2026-12-12  
**Purpose**: Resolve planning unknowns for Feature 1 within accepted ADR constraints.

## R-001: Execution model (v1 sync, async-compatible)

- **Decision**: Implement ingestion as a synchronous application command/use case that always creates and finalizes an `IngestionRun` record. The run/status model includes queued/running/succeeded/failed/canceled and stores trigger/scope/timestamps so the same handler can be invoked later by a Messenger/worker transport (ADR-0007) without contract changes.
- **Rationale**: Spec UQ-006 resolves to synchronous v1; ADR-0007 requires durable job semantics later; Constitution X favors simplest working slice.
- **Alternatives considered**:
  - *Background-only now*: rejected (requires worker/runtime service and Compose stack not yet justified for Feature 1).
  - *Pure sync with no run record*: rejected (breaks auditability and async migration path).

## R-002: Repository identity and aliasing

- **Decision**: Canonical identity is `https_url:<normalized_https_url>` for remote HTTPS repos and `local_path:<normalized_absolute_path>` for local-only repos. Registration stores canonical identity unique constraint. A local path may be attached as alias only when explicitly linked to an existing canonical remote repository; alias rows are unique by normalized alias value and audited.
- **Rationale**: Spec UQ-001/UQ-002; prevents duplicate evidence stores and ambiguous watermarks.
- **Alternatives considered**:
  - *Raw source string identity*: rejected (duplicates).
  - *Fingerprint-first identity*: deferred (needs repo access/probe rules and may be unstable across partial clones); can be added as verification field later.

### Normalization rules (v1)
- HTTPS: lowercase scheme/host, remove default port, trim trailing slash, remove `.git` suffix for identity comparison; preserve original submitted URL as source reference.
- Local path: resolve to absolute real path (no symlink ambiguity) before identity assignment; reject non-existent/non-directory paths at registration.
- Disallow embedded credentials in HTTPS URL; reject with actionable validation error.

## R-003: Ingestion scope and watermark

- **Decision**: v1 scope is fixed to repository default branch/head (`HEAD` resolved to ref name where possible; store resolved ref and head SHA). Watermark stores last successfully ingested commit SHA for that scope and the run ID. Incremental run lists commits reachable from current head that are not already stored for repository+scope (or uses `last_sha..head` when ancestry is valid).
- **Rationale**: Spec UQ-003/FR-018/FR-019; simple and deterministic.
- **Alternatives considered**:
  - *All refs/tags*: rejected for v1 (volume/complexity).
  - *Watermark only by timestamp*: rejected (non-unique/unsafe).

## R-004: History rewrite/conflict handling

- **Decision**: Before incremental ingestion, if a watermark exists verify watermark commit is reachable from current scope head (ancestry check). If not reachable, mark run failed with conflict category and mark repository ingestion state `conflict` (or equivalent), storing diagnostic details; block subsequent incremental runs until an explicit operator resolution action is recorded (resolution mechanism deferred, but state is explicit).
- **Rationale**: Spec UQ-005/FR-021; Constitution IX forbids silent historical rewrite.
- **Alternatives considered**:
  - *Auto full reingest*: deferred/unsafe for v1.
  - *Reset watermark automatically*: rejected (can hide rewrite).

## R-005: Limits and fail-safe behavior

- **Decision**: Enforce configurable limits with conservative defaults: `max_commits_per_run` (default 5000), `max_changed_files_per_commit` (default 5000 metadata rows), `max_runtime_seconds` (default 300 for sync v1). On limit breach, fail run with category `limit_exceeded`, actionable message, and no committed partial commit/file-change evidence. Implementation uses transaction boundary so run/evidence writes are atomic per run.
- **Rationale**: Spec UQ-004/FR-026; protects sync path and evidence integrity.
- **Alternatives considered**:
  - *Chunked/resumable*: deferred (needs checkpoint model and more complex reconciliation).
  - *No limits*: rejected.

## R-006: Git adapter contract (ADR-0005)

- **Decision**: Use `GitCliAdapter` behind `GitHistoryPort`. Adapter executes pinned `git` commands with array args (no shell interpolation), explicit working repo path, and sanitized environment. It returns normalized DTOs plus optional raw output references. Minimum commands: resolve default head/ref, list commits in scope, show commit metadata/parents, diff/numstat/name-status with rename detection (`-M`), and capability/version probe.
- **Rationale**: ADR-0005; Constitution VII; prevents command injection and tool lock-in.
- **Alternatives considered**:
  - *libgit2/Gitonomy*: rejected by ADR-0005 for v1.
  - *Direct git calls from handlers*: rejected (boundary violation).

## R-007: Persistence and idempotency model

- **Decision**: PostgreSQL schema (implementation phase) uses unique constraints for canonical identity, commit evidence (`repository_id`, `commit_sha`), file-change evidence natural key (`repository_id`, `commit_sha`, `path`, `change_type`, ordinal/disambiguator as needed), and one active watermark per repo+scope. Insert path uses upsert/no-op on conflict for idempotency; run counters record discovered/ingested/skipped.
- **Rationale**: FR-020/SC-004/SC-005; Constitution II/IX.
- **Alternatives considered**:
  - *Application-only dedupe*: insufficient under race/retry.
  - *Mutable upsert of evidence*: rejected (evidence should be immutable except audit-safe correction model; v1 no updates).

## R-008: Raw evidence preservation

- **Decision**: Store normalized fields in relational tables and persist raw Git command outputs (or deterministic excerpts with full artifact file reference) as run-scoped artifacts referenced by `source_ref` metadata. At minimum preserve raw commit header/body and raw diff/numstat lines used for parsing decisions.
- **Rationale**: ADR-0005/FR-013/FR-023; supports audit/replay without DB BLOB bloat.
- **Alternatives considered**:
  - *DB-only normalized fields*: insufficient for audit replay.
  - *Store full repo snapshot*: rejected (explicit non-goal/cost).

## R-009: Diagnostics and secret redaction

- **Decision**: Error model stores `category`, `safe_message`, `details` (redacted structured metadata), and `run_id/repo_id`. Redact URL credentials (`https://user:token@...` -> sanitized), env secrets, and token-like patterns before logging/persisting. Never store HTTPS credentials in registration.
- **Rationale**: FR-024/FR-025; Constitution I/VI.
- **Alternatives considered**:
  - *Raw exception messages*: rejected (leak risk).

## R-010: Interface/entry point for v1

- **Decision**: Expose Feature 1 via Symfony Console commands (register repository, ingest repository, show ingestion status) as the v1 documented entry point; contracts define command I/O. HTTP/API contracts are deferred until a delivery need is approved.
- **Rationale**: Minimal operational surface (ADR-0008/Constitution X), easy Docker/CI execution, no premature API stack.
- **Alternatives considered**:
  - *HTTP API now*: deferred (not required by spec; adds surface).
  - *Direct SQL/manual scripts*: rejected (not product behavior).

## R-011: Implementation sequencing

- **Decision**: Phase 1A scaffold Symfony app + Docker runtime for PHP/PostgreSQL only when needed by implementation; Phase 1B domain model/ports; Phase 1C Git adapter; Phase 1D persistence/migrations; Phase 1E console handlers + tests + runbooks. No worker service.
- **Rationale**: Keeps scope minimal and testable.
- **Alternatives considered**:
  - *Build worker/queue first*: rejected (not required by v1).

## Resolved planning unknowns

- Exact numeric limits: default policy resolved (configurable, fail-safe); values may be tuned in implementation PR with docs update.
- Entry point: Symfony Console v1.
- Raw evidence storage: DB normalized + run-scoped artifact references.
- No unresolved NEEDS CLARIFICATION blocking Phase 1 design.
