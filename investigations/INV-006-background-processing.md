# INV-006: Background Processing Investigation

- **ID**: INV-006
- **Area**: background-processing
- **Status**: approved
- **Owner**: Mohamed Chehimi (sole maintainer)
- **Target milestone**: Feature 0 sign-off
- **Decision ADR**: ADR-0007 (Accepted)

## Requirement / Context

Select and validate a background-processing capability for CodeGenome per roadmap/Feature 0 constraints. CodeGenome will need asynchronous jobs for future repository ingestion, parsing/analysis, metric recalculation, and evidence generation without blocking the control plane. Feature 0 validates capability only; no business job/worker feature is implemented.

Constraints: evidence traceability/auditability (job identity, attempts, outcome, errors), reproducibility/determinism and version pinning, DDD boundary isolation (queue/transport as infrastructure adapter behind application port), Docker-only PoC execution (no host toolchain), operational simplicity, and fit with approved stack (Symfony/PHP control plane, PostgreSQL evidence store).

**Host constraint (confirmed):** Docker-only execution. No host Redis/PHP/Python worker runtimes required.

## Candidates

- **Candidate A (viable baseline): Redis-backed queue** (`redis:7.4.2-alpine` + minimal Python worker PoC) — common queue transport; simple enqueue/consume pattern.
- **Candidate B (preferred provisional): PostgreSQL-backed job queue** (`postgres:16.4-alpine`, already approved DB) using `FOR UPDATE SKIP LOCKED` + minimal Python worker PoC — durable queue/state in existing DB.
- **Candidate C (not PoC’d, noted): Symfony Messenger with Doctrine/PostgreSQL transport** — natural Symfony integration for approved control plane; deferred as implementation-detail PoC after ADR approval because it requires app wiring beyond Feature 0 scope.

## Evaluation Criteria

- Reproducibility/determinism/version pinning (pinned images/packages, deterministic script)
- Evidence/auditability (job state, attempts, failure visibility)
- DDD boundary fit (job dispatch/handling behind ports; transport replaceable)
- Operational simplicity (components/services to run, failure modes)
- Docker/CI operability
- Fit with approved stack (Symfony control plane + PostgreSQL)

## Comparative Matrix (evidence + assessment)

| Criterion | Redis queue (A) | PostgreSQL queue (B) | Symfony Messenger/Doctrine (C) |
|---|---|---|---|
| Docker-only PoC | **Pass.** Redis container + Python worker container executed. | **Pass.** Postgres container + Python worker container executed. | Not PoC’d. |
| Reproducibility/pinning | Pinned `redis:7.4.2-alpine`, `python:3.12-alpine3.20`, `redis-py==5.2.1`. | Pinned `postgres:16.4-alpine` (same approved image), `python:3.12-alpine3.20`, `psycopg[binary]==3.2.3`. | Unknown. |
| Job lifecycle evidence | Basic. Messages moved to done/deadletter lists; no durable attempts/state model beyond lists in PoC. | **Strong for PoC.** Job row persisted with status/attempts/timestamps/error; deadletter/failure visible in DB. | Expected strong (Messenger message store) but not evidenced. |
| Failure handling evidence | **Pass (minimal).** Simulated failure routed to deadletter list. | **Pass (minimal).** Simulated failure set status=deadletter, attempts incremented, error recorded. | Not evidenced. |
| Operational simplicity | Adds Redis service/ops (another stateful component). | **Simplest initial ops.** Reuses approved PostgreSQL; no new stateful service. | Good Symfony fit but adds framework wiring/config complexity. |
| DDD boundary fit | Good if wrapped behind port. | Good if wrapped behind port. | Good if Messenger handlers/dispatch isolated behind app ports. |
| Approved-stack fit | Neutral/generic. | Strong (uses approved PostgreSQL). | Strong for approved Symfony control plane. |

## Evidence

### Environment / host constraint

- Docker-only. No host Redis/Python/PostgreSQL worker runtime used.
- Images/digests:
  - `redis:7.4.2-alpine` -> `redis@sha256:02419de7eddf55aa5bcf49efb74e88fa8d931b4d77c07eff8a6b2144472b6952`
  - `postgres:16.4-alpine` -> `postgres@sha256:5660c2cbfea50c7a9127d17dc4e48543eedd3d7a41a595a2dfa572471e37e64c`
  - `python:3.12-alpine3.20` -> `python@sha256:25849f9599e06dfe4d11b552e06f5ac4cc2ad342054eb81f7877e611f6f87c66`
- Pinned packages:
  - Candidate A worker: `redis==5.2.1`
  - Candidate B worker: `psycopg[binary]==3.2.3`

PoC source: `investigations/poc/inv-006-background-processing/`.

### Candidate A: Redis-backed queue (PoC executed)

Files: `investigations/poc/inv-006-background-processing/candidate-a-redis/run.sh`, `worker.py`.

Exact command:
- `bash investigations/poc/inv-006-background-processing/candidate-a-redis/run.sh`

Observed result: **PASS (minimal queue semantics)**.
- Enqueued 3 jobs (`job-1`, `job-2 fail_once`, `job-3`).
- Worker processed `job-1` and `job-3`; routed `job-2` to deadletter.
- `jobs` queue empty at end; done/deadletter lists contained expected entries.
- Limitation: PoC models deadletter by list move, not durable attempt ledger/retry policy.

Evidence log: `/tmp/opencode/inv006-a.log`.

### Candidate B: PostgreSQL-backed queue (PoC executed)

Files: `investigations/poc/inv-006-background-processing/candidate-b-postgres/run.sh`, `worker.py`.

Exact command:
- `bash investigations/poc/inv-006-background-processing/candidate-b-postgres/run.sh`

Observed result: **PASS (minimal durable queue semantics)**.
- Created `jobs` table (status, attempts, available_at, processed_at, last_error, JSON payload).
- Enqueued 3 jobs.
- Worker used `FOR UPDATE SKIP LOCKED` claim pattern.
- `job-1`/`job-3`: status `done`, attempts 1, processed timestamp set.
- `job-2`: status `deadletter`, attempts 1, error recorded, not processed.
- Limitation: minimal PoC worker (Python) demonstrates queue semantics; production integration should use approved Symfony control-plane mechanism.

Evidence log: `/tmp/opencode/inv006-b.log`.

## Proof of Concept / Spike

- **Scope**: Minimal Docker-only enqueue/claim/process/fail visibility spike for Redis and PostgreSQL queue patterns. No business job feature, no scheduler, no Symfony Messenger wiring.
- **Commands run**:
  - `bash investigations/poc/inv-006-background-processing/candidate-a-redis/run.sh`
  - `bash investigations/poc/inv-006-background-processing/candidate-b-postgres/run.sh`
- **Result**: **EVIDENCE CAPTURED**. Both candidates can process background jobs in Docker. Candidate B provides durable state/audit fields with no extra stateful service and aligns with approved PostgreSQL.
- **Constraints observed**:
  - Candidate A adds an extra stateful runtime component (Redis) not otherwise required.
  - Candidate B requires careful polling/locking/retry design; PoC is minimal and not a production worker framework.
  - Symfony Messenger (Doctrine transport) is the likely implementation fit for approved Symfony control plane but was not PoC’d here.

## Risks / Tradeoffs

- **PostgreSQL queue**: polling/load and table growth if poorly designed; mitigated by indexes, claim strategy, retention/cleanup, and later Messenger/worker hardening.
- **Redis queue**: simple/fast but extra infra and weaker default audit trail unless explicitly designed.
- **Deferred Messenger PoC**: framework integration details unproven; mitigated by keeping transport behind application port.

## Recommendation

**Approved selection: Candidate B — PostgreSQL-backed durable job queue as the initial background-processing foundation**, implemented behind an application job-dispatch/handler port. Prefer Symfony Messenger with Doctrine/PostgreSQL transport for Symfony control-plane integration when implementation begins (follow-up validation), while keeping domain/application logic transport-agnostic. Approved by Mohamed Chehimi (sole maintainer; recorded consensus), 2026-12-11.

Rationale: reuses approved PostgreSQL, provides durable auditable job state, passes Docker-only PoC, and minimizes Feature 0 operational surface. Redis remains a viable future transport if throughput/latency evidence requires it.

## Unresolved Questions

- Symfony Messenger Doctrine transport configuration/operational PoC in the approved Symfony baseline.
- Retry/backoff/dead-letter policy and max-attempt rules.
- Job idempotency keys/deduplication strategy for analysis recalculation.
- Worker concurrency, heartbeats, stuck-job reclaim/timeout policy.
- Observability schema (job/run correlation IDs, metrics, logs).

## References

- Spec: `specs/001-project-foundation/spec.md`
- Constitution: `.specify/memory/constitution.md`
- Roadmap: `roadmap.md`
- ADR: `docs/adr/0007-background-processing-strategy.md` (Accepted)
- PoC: `investigations/poc/inv-006-background-processing/`
