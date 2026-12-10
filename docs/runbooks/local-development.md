# Local Development Runbook (Foundation)

**Status**: Draft (scaffold)  
**Owner**: Maintainer group

## Baseline local components (T033 decision)

**Decision (Feature 0 default):** No runtime service is required for Feature 0.

- Rationale: Feature 0 delivers governance, architecture, ADR/investigation, and workflow artifacts only (FR-001/FR-002). Adding a database/service/runtime would be unjustified infrastructure (FR-004).
- Implication: No `compose.yaml` is required at this stage.
- Revisit trigger: A future approved ADR/investigation justifies a runtime component (e.g., database) for an implemented feature; then add `compose.yaml` and update this runbook.

## Health/status command expectations (no-runtime-service path)

- `scripts/start.sh` MUST exit 0 and report that no runtime service is required for Feature 0.
- `scripts/stop.sh` MUST exit 0 and report no runtime service to stop.
- `scripts/status.sh` MUST exit 0 and report `status: no-runtime-service (baseline)` with clear actionable output.
- When a justified runtime service is later added, commands must manage real service health and return non-zero on failure.

## Standard workflow (entry points)

| Workflow | Entrypoint | Expected outcome |
|---|---|---|
| bootstrap | `scripts/bootstrap.sh` | Prereqs checked; repo ready |
| start | `scripts/start.sh` | Baseline components started or explicit no-runtime-service message |
| stop | `scripts/stop.sh` | Baseline components stopped or explicit no-runtime-service message |
| status | `scripts/status.sh` | Clear health/status output |
| test | `scripts/test.sh` | Foundation tests/checks pass (or actionable failure) |
| verify | `scripts/verify.sh` | Required quality gates pass (or actionable failure) |

## Troubleshooting (foundation baseline)

- If `docker` is missing: install Docker Engine/Desktop and retry.
- If `docker compose` is missing: install Compose v2 plugin and retry.
- If a script is not executable: run `chmod +x scripts/*.sh`.
- If a future `compose.yaml` exists but fails: run `docker compose ps` and `docker compose logs` (to be documented when service is introduced).
