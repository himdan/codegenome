# INV-007: Infrastructure / Local Runtime Baseline Investigation

- **ID**: INV-007
- **Area**: infrastructure
- **Status**: approved
- **Owner**: Mohamed Chehimi (sole maintainer)
- **Target milestone**: Feature 0 sign-off
- **Decision ADR**: ADR-0008 (Accepted)

## Requirement / Context

Select and validate the infrastructure/local runtime baseline for CodeGenome Feature 0. Feature 0 must be reproducible in a clean Docker Compose-capable environment and must not introduce unjustified infrastructure (FR-004/SC-008). The foundation currently needs reproducible local commands/workflow and Docker-based PoC execution; it does **not** implement business ingestion/analysis services.

Constraints: reproducibility/pinned versions, operational simplicity, DDD boundary safety (infra as adapters), Docker Compose baseline (spec clarification), testability/CI operability, no host toolchain dependence for project tech where avoidable.

**Host constraint (confirmed):** Docker is the execution baseline; PoCs and frontend/backend validation are Docker-only.

## Candidates

- **Candidate A (preferred provisional): Docker + Docker Compose v2 minimal baseline (no always-on app services in Feature 0)** — use Docker/Compose as reproducible execution substrate; keep `compose.yaml` absent until a justified runtime component is approved/needed. Scripts report explicit `no-runtime-service` status.
- **Candidate B: Full local runtime stack now (Compose services for app/db/worker/frontend scaffolding)** — pre-provision services before business features.
- **Candidate C (not selected): Host-installed toolchains / local Kubernetes / VM-first workflow** — conflicts with Docker-only/no-host-toolchain constraint and/or exceeds Feature 0 simplicity.

## Evaluation Criteria

- Reproducibility and pinned-version discipline
- Docker Compose operability (clean environment)
- Operational simplicity / minimal unjustified infrastructure
- Fit with Feature 0 scope (no business runtime required)
- Testability/CI operability
- DDD boundary fit (infrastructure details isolated)

## Comparative Matrix (evidence + assessment)

| Criterion | Docker+Compose minimal baseline (A) | Full stack now (B) | Host/K8s/VM-first (C) |
|---|---|---|---|
| Docker Compose baseline | **Pass.** Docker/Compose available and runnable. | Pass, but larger surface. | Poor fit / non-baseline. |
| Reproducibility | **Pass.** Pinned-image command/compose PoC executed. | Mixed (more moving parts to pin/maintain). | Weak (host drift) / high complexity. |
| Feature 0 scope fit | **Strong.** Matches “no runtime service required” decision. | Weak. Introduces unjustified services. | Weak. |
| Operational simplicity | **Strong.** No persistent services to operate. | Lower (ports, volumes, service health). | Low. |
| Unjustified infrastructure risk | **Low.** | **High.** | High. |
| CI/local parity | Good (Docker/Compose already used by PoCs). | Good but heavier. | Poorer / complex. |

## Evidence

### Environment

- Host Docker (observed): `Docker version 29.10.1, build c48360f`
- Compose (observed): `Docker Compose version v5.8.1`
- Docker engine/server (observed): `29.10.1`

### Candidate A: Docker + Compose minimal baseline (PoC executed)

Files: `investigations/poc/inv-007-infrastructure/compose.yaml`, `investigations/poc/inv-007-infrastructure/run.sh`.

Exact command:
- `bash investigations/poc/inv-007-infrastructure/run.sh`

Observed result: **PASS**.
- `docker compose config --quiet` succeeded for minimal compose file.
- `docker compose up --abort-on-container-exit --exit-code-from smoke` ran pinned `alpine:3.20.3` smoke service.
- Container output included `infra-smoke-ok` and exited with code 0.
- Compose network/container were created and cleaned up (`down --remove-orphans`).

Pinned image evidence:
- `alpine:3.20.3` -> `alpine@sha256:1e42bbe2508154c9126d48c2b8a75420c3544343bf86fd041fb7527e017a4b4a`

Evidence log: `/tmp/opencode/inv007.log`.

### Existing Feature 0 baseline scripts (consistency check)

Observed implementation already aligns with Candidate A:
- `scripts/start.sh` / `scripts/stop.sh` / `scripts/status.sh` report explicit no-runtime-service behavior when no `compose.yaml` exists.
- `scripts/bootstrap.sh` checks `git`, `docker`, `docker compose` (v2).
- `docs/runbooks/local-development.md` records T033 decision: no runtime service required for Feature 0; no `compose.yaml` unless justified.

## Proof of Concept / Spike

- **Scope**: Minimal Docker Compose config+run smoke using pinned image; confirm clean create/run/cleanup in Docker-only environment. No app/db/worker services added.
- **Commands run**:
  - `bash investigations/poc/inv-007-infrastructure/run.sh`
- **Result**: **EVIDENCE CAPTURED (PASS)** for minimal Docker+Compose baseline.
- **Constraints observed**:
  - Local runtime substrate is Docker/Compose (available and working).
  - Feature 0 does not justify persistent app/db/worker compose services; adding them now would violate “no unjustified infrastructure”.
  - Future runtime services must be added only via approved ADR/investigation and then reflected in `compose.yaml` + runbooks/scripts.

## Risks / Tradeoffs

- **Minimal baseline now**: no always-on local stack to demo business behavior (acceptable; no business behavior in Feature 0).
- **Deferred compose services**: first real runtime feature will need compose/runbook updates; mitigated by explicit T033 decision and scripts already supporting compose when present.
- **Docker version drift**: host Docker versions may differ; mitigate by documenting minimum capability (Docker + Compose v2) and pinning images/digests in compose files when added.

## Recommendation

**Approved selection: Candidate A — Docker + Docker Compose v2 minimal baseline for Feature 0, with no persistent runtime services and no `compose.yaml` until justified by an approved ADR/feature need.** Approved by Mohamed Chehimi (sole maintainer; recorded consensus), 2026-12-12.

Rationale: satisfies Docker Compose baseline and reproducibility with minimal operational surface; aligns with existing scripts/runbook and Feature 0 no-unjustified-infrastructure rule.

## Unresolved Questions

- Minimum supported Docker/Compose versions to document formally for onboarding.
- Whether CI should run a Docker Compose smoke job once a real `compose.yaml` is introduced.
- Standard image pinning policy (tag+digest) and update cadence for future service images.

## References

- Spec: `specs/001-project-foundation/spec.md`
- Constitution: `.specify/memory/constitution.md`
- Roadmap: `roadmap.md`
- ADR: `docs/adr/0008-infrastructure-baseline.md` (Accepted)
- Runbook: `docs/runbooks/local-development.md`
- PoC: `investigations/poc/inv-007-infrastructure/`
