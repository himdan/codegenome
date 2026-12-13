# Validation Runbook

**Status**: Active (Feature 1)
**Owner**: Maintainer group

## Purpose

Reproducible validation procedure for the current implemented slice
(Feature 1: repository registration + Git evidence ingestion).

## Clean-environment procedure

Run on a clean Docker Compose-capable environment:

```bash
./scripts/bootstrap.sh
./scripts/start.sh
./scripts/status.sh

docker compose run --rm php php bin/console doctrine:migrations:migrate --no-interaction
docker compose exec -T postgres createdb -U codegenome codegenome_test
docker compose run --rm \
  -e DATABASE_URL='pgsql://codegenome:codegenome@postgres:5432/codegenome_test?serverVersion=16&charset=utf8' \
  php php bin/console doctrine:migrations:migrate --no-interaction --env=test

./scripts/test.sh
./scripts/verify.sh
```

## Expected outcomes

- bootstrap: prerequisites checked, image built, dependencies installed.
- start/status: PostgreSQL healthy, PHP service running.
- test: docs conformance + PHPUnit (unit + PostgreSQL integration) pass.
- verify: docs conformance + PHP-CS-Fixer format check + PHPStan (level 8) +
  PHPUnit pass. The format gate runs `vendor/bin/php-cs-fixer fix --dry-run`
  and fails with a diff when any file is not formatted, so style regressions
  are blocked rather than silently accepted.

## Feature 1 validation scenarios

| Scenario | How to validate | Expected |
|---|---|---|
| Register local/HTTPS repository, duplicate registration | `app:repository:register` twice with equivalent sources | One canonical record; second response `created: false` |
| Reject invalid source | `--source` with SSH, `http://`, missing value, or embedded credentials | Non-zero exit, actionable message, no record |
| Initial ingestion | `app:ingestion:run --repository=<id>` on a fixture repo | Run `succeeded`; commit/file-change evidence and watermark persisted |
| Rename/binary/merge evidence | Fixture with rename, binary file, merge commit | Rename/copy metadata preserved; binary marker set; merge parents preserved |
| Idempotent re-run | Run again with no new commits | `commitsIngested = 0`, no duplicate evidence rows |
| Incremental run | Add commits, run again | Only new commits ingested; watermark advances once |
| History rewrite | Rewrite fixture history, run again | Run failed `conflict`; repository/watermark marked conflict; prior evidence intact; further runs blocked with `conflict_state` |
| Conflict resolution | `app:repository:resolve-conflict` with actor/reason | Audit row recorded; repository active; watermark removed for explicit re-baseline |
| Limit exceeded | `--max-commits=1` on a multi-commit repo | Run failed `limit_exceeded`; no partial evidence |
| Unreachable source | Ingest a missing path | Run failed `source_unreachable`; safe diagnostics; prior evidence intact |
| Secret safety | Inspect registration/run output and stored errors | No credentials or token-like values persisted or printed |

## Evidence to record

- Date/time, machine/OS, Docker/Compose versions
- Command outputs (logs/artifacts)
- Pass/fail per gate
- Links to any failing issue/remediation

## Feature 1 validation record (2026-12-13)

- Environment: Linux (local dev machine); Docker + Docker Compose v2; PHP 8.3.37 container; PostgreSQL 16.4.
- Commands run:
  - `./scripts/bootstrap.sh` — PASS (after regenerating `backend/composer.lock` inside the PHP 8.3 runtime container)
  - `./scripts/start.sh` / `./scripts/status.sh` — PASS (`php` up, `postgres` healthy)
  - `php bin/console lint:container` / `lint:yaml config` — PASS
  - `doctrine:migrations:migrate` (dev + test) — PASS
  - `app:repository:register` local path, normalized HTTPS, duplicate, embedded-credential rejection — PASS
  - `app:ingestion:run` initial, idempotent re-run, incremental, rename/binary/merge, limit, unreachable, history-rewrite conflict, resolution — PASS
  - `./scripts/test.sh` — PASS (45 tests, 268 assertions)
  - `./scripts/verify.sh` — PASS (PHP-CS-Fixer format check + PHPStan level 8 + PHPUnit + docs).
- Notes: Raw Git evidence artifacts are written under `backend/var/ingestion-runs/<runId>/` and referenced by `ingestion_run.raw_evidence_ref`. No credentials are persisted.

## Feature 0 sign-off evidence

- [x] All 7 required technology areas have approved ADRs with investigation+PoC evidence (ADR-0002..0008 accepted; ADR-0001 architecture accepted)
- [x] 0 required areas pending at sign-off
- [x] No unjustified infrastructure (no compose.yaml; no runtime service added; baseline documented)
- [x] SC-001..SC-008 evidence attached (see `docs/governance/feature-0-signoff.md`)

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
