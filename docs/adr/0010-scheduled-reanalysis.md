# ADR-0010: Scheduled Profile-Drift Re-analysis

- **ID**: ADR-0010
- **Title**: Scheduled Profile-Drift Re-analysis
- **Status**: Accepted
- **Date**: 2026-12-17
- **Deciders**: Mohamed Chehimi (sole maintainer; recorded consensus, 2026-12-17)

## Context

ADR-0009 made re-analysis an explicit operator action (`--reanalyze`) when the
pinned analysis profile changes, so evidence sets never mix versions. It left a
follow-up to decide a scheduled/background policy. Without automation, a
profile change silently leaves every repository on stale evidence until an
operator notices. ADR-0007 already accepted a PostgreSQL-backed durable queue
behind a job-dispatch port as the background foundation.

## Decision

**Accepted:**

1. Trigger background re-analysis **only on profile drift**. A dedicated
   `analysis-scheduler` service periodically compares each active repository's
   analysis watermark `profile_id` to the current profile. On drift it enqueues
   exactly one job; repositories with no watermark (never analyzed) are left to
   the explicit `app:analysis:run` path. A periodic sweep of unchanged
   repositories is explicitly out of scope.
2. Persist jobs in a durable `analysis_reanalysis_job` PostgreSQL table behind
   `ReanalysisJobPort`, implemented by `DoctrineReanalysisJobStore`. No new
   Composer dependency (no Symfony Messenger): jobs are claimed with
   `FOR UPDATE SKIP LOCKED` so any number of workers can run concurrently
   without double-processing. This is the equivalent port adapter ADR-0007
   permits.
3. A unique partial index on `(repository_id, scope_ref, profile_fingerprint)`
   where status is `pending`/`running` makes enqueue idempotent; repeated
   scheduler runs do not duplicate pending work.
4. A dedicated `analysis-worker` service claims jobs, invoking
   `AnalyzeRepositoryHandler` with `reanalyze=true`, `analysis_mode=full`,
   `trigger_type=scheduled`, `execution_mode=asynchronous`. Success records the
   run id and marks the job `done`. Failure increments attempts, stores a
   sanitized error category/message, and retries with exponential backoff;
   after the configured maximum attempts the job becomes `dead_letter`.
   Dead letters are not auto-recovered. A job left `running` by a crashed
   worker is re-claimed after a configurable stale window (default 900 s,
   above the 300 s analysis limit).
5. Both services run as separate Compose services waiting on PostgreSQL health.
   Intervals, poll delay, claim limit, attempts, backoff and actor are
   environment-configurable with safe defaults; commands also support one-shot
   (`--once`, `--limit`) for tests and manual operation. No host cron.

## Alternatives Considered

- **Symfony Messenger + Doctrine transport:** matches ADR-0007's stated
  preference literally, but adds a dependency, lockfile churn and config for a
  single job type; rejected in favour of the permitted minimal port adapter.
- **Fixed-interval re-analysis of all repositories:** simpler scheduler, but
  produces pointless full re-runs and re-computation with no changed profile;
  rejected.
- **Redis-backed queue:** rejected again per ADR-0007 (durability and an extra
  service outweigh throughput needs here).
- **Worker tick loop combining scheduler + worker:** fewer containers, but
  couples drift detection to job execution and complicates scaling; rejected
  in favour of separate scheduler/worker services.
- **Auto-recover dead letters:** fewer operator steps, but risks unbounded
  retries against a permanently failing repository; rejected.

## Consequences

### Positive
- Stale evidence is corrected automatically after a profile change, with no
  host cron and no new runtime dependency.
- Idempotent, atomically-claimed jobs are safe to run repeatedly and with
  multiple workers.
- Every background run is tagged `scheduled`/`asynchronous`, preserving the
  audit distinction from manual runs (constitution I/II/IX).

### Negative / Tradeoffs
- Two long-running containers add to the local Docker footprint.
- A drift triggers a full re-analysis over the ingested range, which is the
  most expensive analysis mode (bounded by the existing 300 s / 5,000 file
  limits).
- Dead-lettered jobs require operator intervention; there is no UI.

## References

- Spec: `specs/004-scheduled-reanalysis/spec.md`
- Feature 2 ADR: `docs/adr/0009-analysis-profile-versioning.md`
- Background processing ADR: `docs/adr/0007-background-processing-strategy.md`
- Constitution: `.specify/memory/constitution.md`

## Supersession

- **Supersedes**: -
- **Superseded by**: -
