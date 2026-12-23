# Local Development Runbook

**Status**: Active (Features 1–5)
**Owner**: Maintainer group

## Repository layout

| Path | Purpose |
|---|---|
| `backend/` | Symfony/PHP backend (modular monolith; Feature 1 ingestion module) |
| `frontend/` | Reserved for the future Angular frontend (not scaffolded yet) |
| `compose.yaml` | Docker Compose baseline: `php` app, `analysis-scheduler` + `analysis-worker` containers, PostgreSQL 16 |
| `scripts/` | Canonical workflow entry points |
| `specs/` | Spec Kit feature specifications, plans, tasks, contracts |
| `docs/` | ADRs, investigations, governance, runbooks |
| `investigations/` | Technology investigations and PoC evidence |

Host PHP/Composer/PostgreSQL clients are not required. All application,
database, and test commands run in Docker through the project scripts
(ADR-0008).

## Standard workflow

| Workflow | Entry point | What it does |
|---|---|---|
| bootstrap | `./scripts/bootstrap.sh` | Validates prerequisites, creates `.env` if missing, builds/starts PostgreSQL, installs Composer dependencies from `backend/composer.lock` in Docker |
| start | `./scripts/start.sh` | Starts `postgres` + `php` services (add `-d analysis-scheduler analysis-worker` for background re-analysis) |
| stop | `./scripts/stop.sh` | Stops the Compose services |
| status | `./scripts/status.sh` | Prints Compose service status |
| test | `./scripts/test.sh` | Runs docs/ADR conformance + PHPUnit in Docker |
| verify | `./scripts/verify.sh` | Runs docs gate + PHP-CS-Fixer format check + PHPStan + PHPUnit |

## Database setup

The `php` container talks to PostgreSQL through the Compose network:

- Default development database: `codegenome`
- Test database used by PHPUnit: `codegenome_test` (set in `backend/phpunit.xml.dist`)

Apply migrations to the development database:

```bash
docker compose run --rm php php bin/console doctrine:migrations:migrate --no-interaction
```

Create and migrate the test database once per fresh volume:

```bash
docker compose exec -T postgres createdb -U codegenome codegenome_test
docker compose run --rm \
  -e DATABASE_URL='pgsql://codegenome:codegenome@postgres:5432/codegenome_test?serverVersion=16&charset=utf8' \
  php php bin/console doctrine:migrations:migrate --no-interaction --env=test
```

## Feature 1 console commands

All commands print JSON and return a non-zero exit code on failure.

### Register a repository

```bash
docker compose run --rm php php bin/console app:repository:register \
  --source=/absolute/path/to/repository \
  --name="Example Repository"
```

```bash
docker compose run --rm php php bin/console app:repository:register \
  --source=https://github.com/org/repo.git
```

- Supported sources: local filesystem path and HTTPS URL.
- SSH/scp syntax, `http://`, and URLs with embedded credentials are rejected.
- Equivalent HTTPS forms normalize to one canonical identity; re-registration returns the existing record with `"created": false`.
- A local path can be linked to an existing canonical repository with
  `--alias-of=<repositoryId>`.

### Run ingestion

```bash
docker compose run --rm php php bin/console app:ingestion:run \
  --repository=<repositoryId-or-canonical-identity> \
  --actor=maintainer@example.com
```

The run is synchronous in v1 but always creates an `IngestionRun` record with
queued → running → succeeded/failed transitions. Scope is the default
branch head only.

Optional limit overrides (must be positive): `--max-commits`,
`--max-runtime-seconds`.

### Inspect status

```bash
docker compose run --rm php php bin/console app:ingestion:status --repository=<id>
docker compose run --rm php php bin/console app:ingestion:status --run=<runId>
docker compose run --rm php php bin/console app:repository:status --repository=<id>
```

Status output includes the last run, last successful run, watermark, and a safe
last-error summary. Error messages are sanitized; credentials are never
persisted or printed.

## Feature 2 analysis commands

Run these only after a successful Feature 1 ingestion. All commands print JSON
and return a non-zero exit code on failure.

### Run analysis

```bash
docker compose run --rm php php bin/console app:analysis:run \
  --repository=<repositoryId-or-canonical-identity>
```

Options:

- `--commit=<sha>` / `--scope=<ref>`: target a specific ingested commit or scope
  (default: current default-branch head).
- `--mode=change|full`: change-scoped (default) or full-range analysis.
- `--reanalyze`: required when the analysis profile fingerprint changed; creates
  a new evidence set over the full ingested range and keeps all prior evidence.

A run produces language/LOC evidence, structural entities (PHP/Python/JS/TS),
generated/vendored labels, and formatting-only vs semantic change labels. LOC is
one category per physical line (`total = blank + comment + code`, code wins);
missing evidence is reported as `unknown`/inferred, never as zero.

### Inspect analysis status

```bash
docker compose run --rm php php bin/console app:analysis:status --repository=<id>
docker compose run --rm php php bin/console app:analysis:status --run=<runId>
docker compose run --rm php php bin/console app:analysis:status --repository=<id> --files --profile=<profileId>
```

Output includes counts, completeness (`raw_loc`, `authored_loc`), profile id and
fingerprint, parser/grammar versions, and sanitized per-file/entity/failure
drill-down. `--profile` queries a prior immutable evidence set; without it, the
latest complete set is read.

### Limits and artifacts

Limits are defined in `backend/config/packages/analysis.yaml`: 5,000 files per
run, 1 MiB per file, 300 s runtime. Exceeding a limit fails the run with category
`limit_exceeded`, commits no evidence, and leaves the watermark unchanged. A
parse failure instead produces a `partial` run with evidence for the unaffected
files. Deterministic parser JSONL artifacts are stored at
`backend/var/analysis-runs/<runId>-parser.jsonl` and referenced by the run.

Run the parser and PHP test suites with `./scripts/test.sh`, and all gates with
`./scripts/verify.sh --gate all`.

## Feature 3 code lineage commands

Run `app:lineage:run` explicitly after a successful analysis. It does not run
analysis or change Feature 2 measurements or Feature 4 scheduling, and it is not
part of the 300 s analysis budget. All commands print JSON.

```bash
docker compose run --rm php php bin/console app:lineage:run \
  --repository=<repositoryId-or-canonical-identity>

docker compose run --rm php php bin/console app:lineage:status --repository=<id>
docker compose run --rm php php bin/console app:lineage:status --repository=<id> --commit=<sha>
docker compose run --rm php php bin/console app:lineage:status --repository=<id> --entity=<lineageEntityId>
```

The run walks only unprocessed commits after the lineage watermark, using the
profile of the analysis watermark. It emits append-only events
(`created`, `modified`, `moved`, `renamed`, `extracted`, `split`, `merged`,
`copied`, `deleted`, `unlinked`, `ambiguous`) with evidence type, confidence,
`rule_version`, source/target identities, paths, fingerprints and candidate
lists. Ambiguous ties are `probabilistic`; missing evidence is `unknown`
(confidence `0.0`), never zero or a fabricated parent. Status reports `pending`
when analysis is ahead of lineage. See ADR-0011.

Configuration is in `backend/config/packages/lineage.yaml`:

| Setting | Env var | Default |
|---|---|---|
| Matching rule version | `LINEAGE_RULE_VERSION` | `lineage_rules_v1` |
| Minimum confidence threshold | `LINEAGE_MATCH_THRESHOLD` | `0.75` |

## Background re-analysis (Feature 4)

When the pinned analysis profile changes, a scheduler detects drift per
repository and enqueues one durable job; a worker re-analyzes those
repositories asynchronously with the new profile. Nothing is scheduled when the
profile is unchanged, and repositories never analyzed are left to the explicit
`app:analysis:run` path. See ADR-0010.

### Run scheduler and worker in Docker

```bash
docker compose up -d analysis-scheduler analysis-worker
```

Both services wait for PostgreSQL health and run continuously. To run one pass
manually (also useful in tests):

```bash
docker compose run --rm php php bin/console app:analysis:schedule-reanalysis --once
docker compose run --rm php php bin/console app:analysis:worker --once --limit=5
```

Scheduler output reports `repositories_scanned`, `jobs_enqueued`, and
`jobs_already_pending`. Worker output reports claimed/processed/succeeded/failed
jobs and per-job run ids. A successful background run is tagged
`trigger_type=scheduled`, `execution_mode=asynchronous`, `analysis_mode=full`,
and advances the watermark to the current profile; prior evidence sets remain
queryable via `app:analysis:status --profile=<profileId>`.

Failed jobs retry with exponential backoff and become `dead_letter` after the
configured maximum attempts (no auto-recovery). Inspect queue state directly:

```bash
docker compose exec -T postgres psql -U codegenome -d codegenome \
  -c "SELECT id, repository_id, status, attempts, error_category, analysis_run_id FROM analysis_reanalysis_job ORDER BY created_at;"
```

### Configuration

| Setting | Env var | Default |
|---|---|---|
| Scheduler scan interval (s) | `ANALYSIS_REANALYSIS_INTERVAL_SECONDS` | 60 |
| Worker idle poll (s) | `ANALYSIS_REANALYSIS_POLL_SECONDS` | 5 |
| Jobs claimed per batch | `ANALYSIS_REANALYSIS_CLAIM_LIMIT` | 1 |
| Max attempts before dead-letter | `ANALYSIS_REANALYSIS_MAX_ATTEMPTS` | 3 |
| Retry backoff base (s) | `ANALYSIS_REANALYSIS_BACKOFF_SECONDS` | 60 |
| Requested-by actor | `ANALYSIS_REANALYSIS_ACTOR` | scheduler |
| Stale-running reclaim window (s) | `ANALYSIS_REANALYSIS_STALE_AFTER_SECONDS` | 900 |

A job left `running` by a crashed worker is re-claimed after the stale window; set it above the 300 s analysis limit plus normal retry overhead.

## Code formatting

Backend PHP is formatted with PHP-CS-Fixer (`@PSR12` + `declare_strict_types`).
The configuration lives in `backend/.php-cs-fixer.dist.php` and scans
`backend/src`, `backend/tests`, and `backend/migrations`.

```bash
# Check only (the same command used by the verify format gate)
docker compose run --rm php vendor/bin/php-cs-fixer fix --dry-run --diff

# Apply fixes
docker compose run --rm php composer cs:fix
```

The format gate is blocking: `./scripts/verify.sh` fails and prints the diff for
any file that is not formatted.

## Safe ingestion limits (FR-026)

| Setting | Env var | Default |
|---|---|---|
| Max commits per run | `INGESTION_MAX_COMMITS_PER_RUN` | 5000 |
| Max changed files per commit | `INGESTION_MAX_CHANGED_FILES_PER_COMMIT` | 5000 |
| Max run time (seconds) | `INGESTION_MAX_RUNTIME_SECONDS` | 300 |

Limits are enforced before any evidence is committed. A limit breach fails the
run with `limit_exceeded`, keeps prior evidence intact, and commits no partial
commit/file-change rows. Resumable/chunked ingestion is deferred.

## HTTPS credentials

Remote credentials are supplied only at runtime:

- Set `CODEGENOME_GIT_HTTPS_TOKEN` in the environment (or `.env`, which is ignored).
- The adapter passes the token to `git clone`/`git fetch` as an
  `http.extraHeader` and never writes it to the database, logs, or evidence.
- Never embed credentials in a registered repository URL; registration rejects them.

## History-rewrite conflicts (FR-021, AC-006)

If the watermark commit is no longer an ancestor of the default-branch head:

1. The run fails with category `conflict` and `conflictDetected: true`.
2. The repository is marked `conflict`; further ingestion is blocked with
   `conflict_state` until an operator acts.
3. Prior evidence is preserved unchanged.

An operator must record an explicit resolution:

```bash
docker compose run --rm php php bin/console app:repository:resolve-conflict \
  --repository=<id> \
  --actor=maintainer@example.com \
  --reason="Force-push reviewed; re-baseline approved." \
  --note="Optional sanitized context"
```

Resolution is auditable (`ingestion_conflict_resolution` stores actor, reason,
note, previous watermark SHA, run context, timestamp). It clears the repository
conflict state and removes the stale watermark so the next run performs an
explicitly approved re-baseline scan. Existing evidence is never deleted, and
re-ingested commits are skipped idempotently. There is no automatic history
reconciliation.

## Troubleshooting

- `docker: command not found` / compose missing: install Docker Engine or
  Docker Desktop with the Compose v2 plugin.
- `Unable to read the "/app/.env" environment file`: `backend/.env` must exist;
  it is committed with non-secret defaults.
- Composer platform errors after changing the PHP base image: regenerate the
  lock inside the runtime container (see ADR-0003) and re-run bootstrap.
- Database connection errors: run `./scripts/start.sh` and confirm
  `./scripts/status.sh` shows PostgreSQL healthy.
