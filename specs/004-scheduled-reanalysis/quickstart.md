# Quickstart: Scheduled Background Re-analysis

**Feature**: `004-scheduled-reanalysis`
**Status**: Implemented and validated (2026-12-17)

## Run locally

```bash
docker compose up -d analysis-scheduler analysis-worker
```

Both services wait for PostgreSQL health and poll continuously. For a single
manual pass:

```bash
docker compose run --rm php php bin/console app:analysis:schedule-reanalysis --once
docker compose run --rm php php bin/console app:analysis:worker --once --limit=5
```

Configuration is via `ANALYSIS_REANALYSIS_*` environment variables (interval,
poll, claim limit, max attempts, backoff, actor); see the local-development
runbook for defaults.

## Validation record

Validated 2026-12-17 with Docker-only commands (no host PHP/Composer/Python/
PostgreSQL CLIs).

### Gates

| Command | Result |
|---|---|
| `./scripts/verify.sh --gate all` | Passed: docs/ADR check OK, PHP-CS-Fixer 0/103 fixable, PHPStan no errors, parser unittest 5/5 OK, PHPUnit 74 tests / 470 assertions OK (1 third-party Doctrine deprecation). |
| `docker compose run --rm -u "$(id -u):$(id -g)" php php vendor/bin/phpunit --testsuite integration --filter ReanalysisTest` | 3 tests / 50 assertions OK (drift+dedupe+background metadata; stale-running reclaim; retry/backoff/dead-letter). |
| `docker compose run --rm -e PYTHONPATH=/app/parser php /opt/parser-venv/bin/python -m unittest discover -s /app/parser/tests` | 6 tests OK (added empty-file measured-zeros assertion). |

### End-to-end evidence (Docker services)

- Registered and ingested a local PHP fixture, ran an initial analysis
  (watermark at `ap_780a7126741acef3ccc647bf58`).
- Simulated profile drift by setting the watermark `profile_id` to `ap_drifted`.
- `app:analysis:schedule-reanalysis --once`: `repositories_scanned=6`,
  `jobs_enqueued=1`, `jobs_already_pending=0`; a second identical run enqueued
  `0` and reported `jobs_already_pending=1` (no duplicates).
- `app:analysis:worker --once`: `jobs_claimed=1`, `jobs_succeeded=1`,
  `jobs_failed=0`; job reached `done` with an `analysis_run_id`.
- Resulting run verified `trigger_type=scheduled`,
  `execution_mode=asynchronous`, `analysis_mode=full`, `status=succeeded`; the
  watermark advanced back to the current profile id.
- `docker compose up -d analysis-scheduler analysis-worker` started both
  services successfully after PostgreSQL became healthy.

### Retry/backoff/dead-letter evidence (integration fixture)

- A job pointed at a missing repository failed with sanitized category
  `not_ingested`; attempt 1 left it `pending` with exponential backoff, and a
  subsequent claim found no due job.
- After two more forced attempts the job reached `dead_letter` with a
  `finished_at` timestamp; error messages contained no `/tmp/` paths.

Artifacts: jobs are persisted in `analysis_reanalysis_job`; successful
background runs are ordinary `analysis_run` rows with `scheduled`/
`asynchronous` metadata and their parser JSONL artifact, so auditability is
identical to manual runs.
