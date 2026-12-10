# Quickstart / Validation Guide: Project Foundation

**Feature**: `001-project-foundation`  
**Purpose**: Validate Feature 0 foundation outcomes without implementing business
features.

## Prerequisites

- Git
- A Docker Compose-capable environment (Docker + Docker Compose)
- Repository access

## 1. Verify governance and decision artifacts

Confirm these exist and are linked from `docs/README.md` (or equivalent index):

- Roadmap and constitution references
- Domain glossary (`docs/glossary.md`) with required terms (FR-007)
- Architecture foundation doc (`docs/architecture/`)
- ADR index/template/records (`docs/adr/`)
- Investigation records (`investigations/`) for all required areas
- Runbooks (`docs/runbooks/`)

Expected: a reviewer can locate authoritative artifacts in under 5 minutes (SC-007).

## 2. Verify ADR/investigation completeness

Check:

- Every required technology area has an investigation record with criteria,
  evidence, and PoC/spike result (FR-016/FR-017).
- Every approved selection has an ADR with status/context/alternatives/rationale/
  consequences/references (FR-018/FR-029).
- No required technology area is pending at Feature 0 sign-off (SC-004).
- Superseded ADRs are bidirectionally linked (AC-019).

Expected: 0 undocumented significant decisions; 0 pending required selections.

## 3. Bootstrap a clean environment

From a clean checkout on a Docker Compose-capable machine:

1. Run prerequisite check / bootstrap command (documented in runbook).
2. Run start command.
3. Run status/health command.

Expected:

- No undocumented manual steps (FR-035, AC-021).
- Required components start/stop/report health (AC-022).
- Setup completes within 60 minutes (SC-001).

## 4. Run tests and quality gates

Run the documented local commands:

- test command
- quality/verify command (format, lint, static/type check as applicable, tests,
  docs/ADR conformance)

Expected:

- Same required gates used locally and in CI (FR-024, FR-037, AC-015).
- Clear pass/fail output per gate; failures actionable (FR-041).
- 100% required gates pass for Feature 0 sign-off (SC-006).

## 5. Verify CI parity

Open/inspect the CI workflow and a recent run for a foundation change.

Expected:

- CI executes required gates and reports per-gate status (AC-025).
- Required gate failure blocks merge/acceptance (AC-026).

## 6. Feature 0 sign-off checklist

Feature 0 is complete only when all are true:

- Areas 1-7 have approved artifacts and pass acceptance criteria.
- Architecture/stack/developer-stack significant decisions are approved as ADRs.
- No unjustified infrastructure/components.
- A developer can bootstrap, start components, run tests/quality checks, and
  follow the documented workflow on a clean Docker Compose-capable environment.

## References

- [spec.md](spec.md)
- [research.md](research.md)
- [data-model.md](data-model.md)
- [contracts/](contracts/)
