# Feature Specification: Scheduled Background Re-analysis

**Feature**: `004-scheduled-reanalysis`
**Status**: Implemented
**Created**: 2026-12-17
**Roadmap phase**: Follow-up to Phase 2 (Source Code Analysis)

## Overview

Feature 2 made `--reanalyze` an explicit operator action when the pinned analysis
profile changes. This feature automates that trigger: a scheduler detects profile
drift per repository and enqueues durable background jobs; a worker processes
them without blocking the control plane. It does **not** schedule periodic
re-analysis when nothing changed, and does not add new measurement semantics.

## User Stories

### US1 — Detect profile drift and enqueue work

As an operator, when the pinned parser/grammar/rule profile changes, I want every
affected repository re-queued once so evidence never silently mixes profiles.

Acceptance criteria:

- For each active repository+scope with an analysis watermark whose `profile_id`
  differs from the current profile id, exactly one job is enqueued.
- The enqueue key is `(repository_id, scope_ref, profile_fingerprint)`; repeat
  scheduler runs do not create duplicate pending/running jobs.
- Repositories without an analysis watermark are not enqueued (first analysis
  remains an explicit `app:analysis:run`).
- If no drift exists, the scheduler enqueues nothing.

### US2 — Process jobs in the background

As an operator, I want a worker to claim and run queued re-analysis jobs so the
control plane is not blocked and progress is auditable.

Acceptance criteria:

- Jobs are claimed atomically with PostgreSQL `FOR UPDATE SKIP LOCKED`, so
  multiple workers can run concurrently without double-processing.
- Each job invokes analysis with `reanalyze=true`, `analysis_mode=full`,
  `trigger_type=scheduled`, `execution_mode=asynchronous`.
- Successful processing records the resulting run id and marks the job `done`;
  prior profile evidence sets remain immutable and queryable.
- Failure increments attempts, records a sanitized error category/message, and
  retries with backoff; after the configured maximum attempts the job becomes
  `dead_letter`.

### US3 — Operate scheduler and worker in Docker

As an operator, I want dedicated scheduler and worker containers so the whole
flow runs with Docker-only tooling and no host cron.

Acceptance criteria:

- `docker compose up -d` starts `analysis-scheduler` and `analysis-worker`
  alongside PostgreSQL and PHP, both waiting for PostgreSQL health.
- Intervals, poll delay, claim limit, attempts, backoff and actor are
  configurable via environment variables with safe defaults.
- Commands also support one-shot execution (`--once`, `--limit`) for tests and
  manual operation.

## Scope

**In scope**: profile-drift detection, durable job table behind a port, atomic
claim/retry/backoff/dead-letter, scheduler/worker commands, Docker services,
analysis run trigger/execution metadata, tests and docs.

**Out of scope**: periodic re-analysis without drift, new analysis measurements,
lineage/ownership/KPI/reporting, Redis/RabbitMQ, HTTP job APIs, automatic
dead-letter recovery.

## Dependencies

- Feature 1 ingestion evidence and repository registrations.
- Feature 2 profile fingerprint, watermark, and `AnalyzeRepositoryHandler`.
- ADR-0007 (PostgreSQL durable queue behind a port), ADR-0009 (profile versioning).

## References

- [Feature 2 spec](../003-source-code-analysis/spec.md)
- [ADR-0007](../../docs/adr/0007-background-processing-strategy.md)
- [ADR-0009](../../docs/adr/0009-analysis-profile-versioning.md)
