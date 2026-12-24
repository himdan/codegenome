# Quickstart: Code Lineage Engine

**Feature**: `005-code-lineage`
**Status**: Implemented and validated (2026-12-23)

## Run locally

Run lineage explicitly after ingestion and analysis:

```bash
docker compose run --rm php php bin/console app:repository:register \
  --source=/absolute/path/to/repository --name="Example Repository"

docker compose run --rm php php bin/console app:ingestion:run --repository=<repositoryId>
docker compose run --rm php php bin/console app:analysis:run --repository=<repositoryId>

docker compose run --rm php php bin/console app:lineage:run --repository=<repositoryId>
docker compose run --rm php php bin/console app:lineage:status --repository=<repositoryId>
docker compose run --rm php php bin/console app:lineage:status --repository=<repositoryId> --commit=<sha>
docker compose run --rm php php bin/console app:lineage:status --repository=<repositoryId> --entity=<lineageEntityId>
```

`app:lineage:run` processes only commits after the lineage watermark, uses the
profile from the analysis watermark, and never mutates Feature 2 evidence or
Feature 4 scheduling. Configuration lives in
`backend/config/packages/lineage.yaml` (`LINEAGE_RULE_VERSION`,
`LINEAGE_MATCH_THRESHOLD`). See ADR-0011 and the local-development runbook.

## Validation record

Validated 2026-12-23 with Docker-only commands (no host PHP/Composer/Python/
PostgreSQL CLIs).

### Gates

| Command | Result |
|---|---|
| `./scripts/verify.sh --gate all` | Passed: docs/ADR check OK (including ADR-0011), PHP-CS-Fixer 0/115 fixable, PHPStan no errors, parser unittest 6/6 OK, PHPUnit 102 tests / 614 assertions OK (1 PHPUnit deprecation). |
| `docker compose run --rm -e DATABASE_URL='pgsql://codegenome:codegenome@postgres:5432/codegenome_test?serverVersion=16&charset=utf8' -u "$(id -u):$(id -g)" php php vendor/bin/phpunit --testsuite integration --filter 'Lineage'` | 18 tests / 105 assertions OK. |

### Integration coverage

- `EntityIdentityTest`: stable identity across commits (including incremental
  runs where entities were untouched at the watermark), `modified`/`created`
  events, deterministic replay with byte-identical `lineage_entity`,
  `lineage_event` and `lineage_watermark` rows after a full lineage reset, zero
  cross-profile links.
- `RefactorLineageTest`: move and rename (no `created`), move-only, split and
  merge, extraction (no conflicting `deleted`), copy; all links carry
  source/target ids, paths, fingerprints, rule version and evidence type.
- `AmbiguityAndFailureTest`: tied candidates reported as `ambiguous` with all
  candidates (`probabilistic`), `unlinked`/`unknown` with confidence `0.0` and
  `unlinked_events` count, full re-analysis without duplicate records,
  duplicate run conflict, retry after an interrupted run, commit metadata from
  the latest analysis run, precondition error without analysis, `pending` status
  when analysis is ahead of lineage.

Artifacts: `lineage_entity`, `lineage_event`, `lineage_run` and
`lineage_watermark` tables; console output from `app:lineage:status` exposes
full event provenance.
