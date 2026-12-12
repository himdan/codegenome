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

## Feature 0 sign-off evidence

- [x] All 7 required technology areas have approved ADRs with investigation+PoC evidence (ADR-0002..0008 accepted; ADR-0001 architecture accepted)
- [x] 0 required areas pending at sign-off
- [x] No unjustified infrastructure (no compose.yaml; no runtime service added; baseline documented)
- [ ] SC-001..SC-008 evidence attached (SC-001/SC-003/SC-004/SC-005/SC-008 partially evidenced by this run + ADR/investigation records; full FR/SC review still to be recorded in sign-off checklist)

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

## Validation run record (2026-12-12)

- Date/time: 2026-12-12T09:38:57+01:00
- Environment: Linux `defcon5` 6.8.0-155-generic x86_64; Docker `29.10.1`; Docker Compose `v5.8.1`
- Commands run:
  - `./scripts/bootstrap.sh` — PASS (prereqs ok; reported `.env` may be copied from `.env.example`)
  - `./scripts/start.sh` — PASS (explicit no-runtime-service baseline; no `compose.yaml`)
  - `./scripts/status.sh` — PASS (`status: no-runtime-service (baseline)`)
  - `./scripts/test.sh` — PASS (foundation docs/ADR conformance check passed)
  - `./scripts/verify.sh` — PASS (docs/ADR conformance gate passed; format/lint/typecheck reported as approved-tooling/pending-project-scaffold with actionable remediation per ADR-0002/ADR-0003)
- Evidence:
  - Command outputs captured in this session (see terminal transcript).
  - ADR index: `docs/adr/README.md` (ADR-0001..0008 Accepted).
  - Investigation index: `investigations/README.md` (INV-001..007 approved).
  - Sign-off checklist: `docs/governance/feature-0-signoff.md`.
- Notes: No unjustified infrastructure added. Code format/lint/typecheck commands remain pending because no backend/frontend application scaffold/config exists yet; approved tooling is recorded and verify reports this explicitly (no silent pass).
