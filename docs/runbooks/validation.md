# Validation Runbook (Feature 0)

**Status**: Draft  
**Owner**: Maintainer group

## Purpose

Reproducible validation procedure for Feature 0 foundation.

## Clean-environment procedure

Run on a clean Docker Compose-capable environment:

```bash
./scripts/bootstrap.sh
./scripts/start.sh
./scripts/status.sh
./scripts/test.sh
./scripts/verify.sh
```

## Expected outcomes

- bootstrap: prerequisites checked; exits 0 when satisfied.
- start: starts services or reports explicit no-runtime-service baseline.
- status: reports health/status clearly.
- test: runs foundation checks (currently docs conformance).
- verify: runs required gates; pending tooling gates must be clearly reported until ADR-approved.

## Evidence to record

- Date/time, machine/OS, Docker/Compose versions
- Command outputs (logs/artifacts)
- Pass/fail per gate
- Links to any failing issue/remediation

## Feature 0 sign-off evidence (to complete)

- [ ] All 7 required technology areas have approved ADRs with investigation+PoC evidence
- [ ] 0 required areas pending at sign-off
- [x] No unjustified infrastructure (no compose.yaml; no runtime service added; baseline documented)
- [ ] SC-001..SC-008 evidence attached

## Validation run record (2026-04-06)

- Environment: Linux (local dev container), Docker/Docker Compose available (bootstrap checks passed)
- Commands run:
  - `./scripts/bootstrap.sh` — PASS (prereqs ok, .env created from example)
  - `./scripts/start.sh` — PASS (explicit no-runtime-service baseline)
  - `./scripts/status.sh` — PASS (no-runtime-service reported)
  - `./scripts/test.sh` — PASS (foundation docs/ADR conformance check passed)
  - `./scripts/verify.sh` — PASS (docs gate passed; format/lint/typecheck reported as pending approved tooling ADRs)
  - `./scripts/check-foundation-docs.sh` — PASS (after grep fix)
- Notes: Technology selection ADRs/investigation PoC evidence not complete; Feature 0 cannot be signed off until all 7 required areas are approved with evidence.
