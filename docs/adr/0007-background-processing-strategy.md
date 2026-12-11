# ADR-0007: Background Processing Strategy

- **ID**: ADR-0007
- **Title**: Background Processing Strategy
- **Status**: Proposed
- **Date**: 2026-12-11
- **Deciders**: Mohamed Chehimi (sole maintainer; pending review)

## Context

CodeGenome needs asynchronous background processing for future ingestion, parsing/AST extraction, metric recalculation, and evidence generation without blocking the control plane. Feature 0 validates capability only (no business jobs/workers). Constraints: evidence traceability/auditability, reproducibility/determinism, Docker-only PoC, DDD boundary isolation, operational simplicity, and fit with approved stack (Symfony/PHP control plane, PostgreSQL).

INV-006 ran Docker-only PoCs:
- Candidate A: Redis-backed queue (`redis:7.4.2-alpine`, `redis-py 5.2.1`) — processed jobs and routed simulated failure to deadletter list.
- Candidate B: PostgreSQL-backed durable queue (`postgres:16.4-alpine`, `psycopg 3.2.3`) using `FOR UPDATE SKIP LOCKED` — processed jobs, recorded attempts/status/error/processed timestamp in DB.

## Decision

**Proposed (not approved):** Adopt a **PostgreSQL-backed durable job queue as the initial background-processing foundation**, exposed behind an application job-dispatch/handler port.

The queue transport is an infrastructure concern. Domain/application code must depend on job contracts/ports, not Redis/SQL/Messenger primitives. For Symfony control-plane implementation, prefer Symfony Messenger with a Doctrine/PostgreSQL transport (or equivalent port adapter) when implementation begins, subject to follow-up integration validation.

## Alternatives Considered

- **Redis-backed queue:** simple and capable in PoC, but adds another stateful runtime component and weaker built-in audit trail unless explicitly modeled.
- **Symfony Messenger + Doctrine/PostgreSQL transport (not PoC’d):** likely implementation fit for Symfony; deferred as implementation-level validation after strategy approval.
- **Additional candidates:** none PoC’d.

## Consequences

### Positive
- Reuses approved PostgreSQL; no new stateful service for Feature 0 foundation.
- Durable, queryable job state supports auditability (status, attempts, errors, timestamps).
- Docker-only PoC demonstrated enqueue/claim/process/failure visibility.
- Port/adapter boundary keeps transport replaceable (Redis/Messenger/other) without domain leakage.

### Negative / Tradeoffs
- DB queue requires careful claim/retry/backoff/cleanup design to avoid contention/table growth.
- PoC worker was minimal Python script, not the final Symfony worker integration.
- Throughput/latency limits versus dedicated brokers are unproven.

### Follow-up
- Validate Symfony Messenger Doctrine/PostgreSQL transport in approved Symfony baseline.
- Define job schema/contract: idempotency key, attempts, retry/backoff, dead-letter, correlation IDs.
- Define worker runtime/operability (supervision, concurrency, stuck-job reclaim, metrics/logs).
- Reassess Redis/RabbitMQ only with measured throughput/latency needs.
- Re-review evidence and explicitly approve/reject this ADR (do not mark Accepted silently).

## References

- Investigation: `investigations/INV-006-background-processing.md`
- PoC: `investigations/poc/inv-006-background-processing/`
- Spec: `specs/001-project-foundation/spec.md`
- Constitution: `.specify/memory/constitution.md`
- Roadmap: `roadmap.md`

## Supersession

- **Supersedes**: -
- **Superseded by**: -
