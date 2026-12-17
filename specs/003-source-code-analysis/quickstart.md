# Quickstart / Validation Guide: Source Code Analysis (Feature 2)

**Feature**: `003-source-code-analysis`
**Status**: Implemented and validated (2026-12-17)

Validate the delivered Feature 2 slice (language/LOC, structural entities/complexity, generated and formatting detection, incremental and safe-failure behavior) end-to-end. See [data-model.md](data-model.md) and [contracts/](contracts/) for field-level detail.

## Prerequisites

- Docker + Docker Compose (ADR-0008)
- Feature 1 ingestion working (registered repository with commit/file-change evidence)
- Docker image rebuilt after the parser runtime and pinned grammars are added
- A disposable local Git fixture with PHP, Python, JavaScript, TypeScript, unsupported, binary, generated/vendored, empty, and comment-only files
- No host PHP, Python, Composer, or PostgreSQL client required

## Command entry points

- `./scripts/bootstrap.sh` — rebuild dependencies, including the parser venv
- `./scripts/start.sh` / `./scripts/status.sh` — services
- `./scripts/test.sh` — docs checks + PHPUnit + parser self-test
- `./scripts/verify.sh` — docs + formatter + PHPStan + PHPUnit + parser self-test
- `app:analysis:run` — analyze the ingested default-branch head or a specific commit
- `app:analysis:status` — inspect runs, watermark, completeness, failures, and per-file evidence

## Scenario 1 — Language and LOC evidence (US1 / SC-001, SC-002)

1. Register and ingest the fixture repository (Feature 1).
2. Run analysis:
   ```bash
   docker compose run --rm php php bin/console app:analysis:run \
     --repository=<repositoryId>
   ```
3. Inspect the analyzed commit:
   ```bash
   docker compose run --rm php php bin/console app:analysis:status \
     --repository=<repositoryId> --commit=<sha> --files
   ```

**Verified outcome**

- Every supported-language file has `language`, `total/blank/comment/code` counts matching hand-verified expectations, with `exactness=exact`, `evidence=observed`, and `total = blank + comment + code`.
- A mixed code+comment line counts as code; a comment-only line counts as comment; a whitespace-only line counts as blank.
- Unsupported, binary, and undecodable files are `unsupported`/`not_analyzable` with `loc=null` and a reason; no zero measurements.
- Empty and comment-only files report measured zeros/comment counts, not unknown.
- Re-running the same commit produces identical canonical measurements (identical fingerprints, zero new file analyses).

## Scenario 2 — Structural entities and complexity (US2 / SC-004)

1. Analyze a fixture with nested classes, functions, methods, interfaces, and namespaces/modules across PHP, Python, JavaScript, and TypeScript.
2. Inspect per-file evidence:
   ```bash
   docker compose run --rm php php bin/console app:analysis:status \
     --repository=<repositoryId> --commit=<sha> --files
   ```

**Verified outcome**

- Each expected entity appears once (plus intentional duplicates by ordinal) with correct `kind`, `qualified_name`, 1-based start/end positions, and parent relationship.
- Methods are children of their class; nested functions/classes are children of the enclosing entity.
- Every entity records `structural_complexity_v1` values: `branch_points`, `max_nesting_depth`, `complexity_value = 1 + branch_points`, `evidence=observed`.
- Unsupported files report `entity_status=unknown`, never an empty entity list as fact.
- A deliberately malformed supported file records `parse_failed` with a safe reason, other files still complete, and the run is `partial` (SC-007).

## Scenario 3 — Generated/vendored and formatting-only separation (US3 / SC-005, SC-006)

1. Analyze a fixture containing `vendor/`/`dist/`, a `*.min.js`, a marker-bearing generated file, and normal authored files.
2. Create a formatting-only commit (whitespace/comment-only change) and a semantic commit (condition or expression change).
3. Re-run analysis and inspect both commits.

**Verified outcome**

- Generated/vendored/minified files have `generated_label` and basis/evidence `inferred`; raw LOC remains stored.
- Default `authored` totals exclude generated/vendored/minified; raw totals include them; both completeness states are visible.
- The formatting-only commit is labeled `formatting_only` with `basis=structural_fingerprint_equal` and `evidence=inferred`.
- The semantic commit is labeled `semantic_change`.
- Added/deleted/unsupported/parse-failed comparisons are `unknown` (or `not_applicable` for non-changes), never guessed.
- Mixed commits produce per-file labels; no commit-wide override.

## Scenario 4 — Incremental and version-guarded re-analysis (US4 / SC-008, SC-012)

1. Re-run analysis with no new commits.
2. Add `N` ingested commits, then re-run.
3. Change the parser/profile configuration or pin a new grammar version and re-run without and with `--reanalyze`.

**Verified outcome**

- Unchanged re-run: zero new file analyses, existing evidence unchanged.
- After new commits: only `N` commits are summarized; `filesReused` reflects unchanged content; the watermark advances once.
- Profile change without `--reanalyze`: run fails `profile_mismatch`, no evidence committed, prior set intact.
- Profile change with `--reanalyze`: a new profile/evidence set is created over the full ingested range; prior evidence remains queryable via `--profile`; default reads use the new completed set; no mixed-profile totals.
- Analysis watermark not an ancestor of the target (history rewrite): run fails `history_rewrite`; `--reanalyze` is required; prior evidence intact.

## Scenario 5 — Safe limits and partial failure (US4 / SC-009)

1. Run with `--max-files=1` on a multi-file fixture.
2. Run with `--max-file-size-bytes` below a fixture file size.
3. Run with `--max-runtime-seconds=1` on a larger fixture.

**Verified outcome**

- Each run fails `limit_exceeded` with an actionable message naming the limit.
- No analysis evidence is committed for the failed run; the watermark and prior evidence are unchanged.
- A non-limit parse failure produces `partial`, commits unaffected file evidence, reports failure counts/categories, and advances the watermark.

## Scenario 6 — Blocked conflict and missing ingestion evidence

1. Put a repository into Feature 1 conflict state, then run analysis.
2. Target a commit that has no Feature 1 commit evidence.

**Verified outcome**

- Analysis is blocked with `conflict` / `ingestion_evidence_missing`; no runs, measurements, or watermark changes.
- Diagnostics are sanitized and actionable.

## Validation checks

- **DB invariants**: unique profile fingerprint; unique file analysis per repository+path+blob+profile; unique commit summary per run+commit; unique change link per run+commit+path+blob; one watermark per repository+scope.
- **Evidence integrity**: no measurement lacks evidence type/profile/run; unknown never stored as zero; completeness reflects unknown files; authored totals exclude generated/vendored.
- **Reproducibility**: golden fixture counts, entity lists, and fingerprints; repeat-run equality; parser version pinning; tree fingerprint stored.
- **Security**: no source content/credentials in diagnostics or artifacts; sanitized parser errors; no host tooling.
- **Tests**: unit tests for LOC/generated/formatting/complexity/profile rules; parser contract test; PostgreSQL integration tests for the scenarios above; opt-in 1,000-file performance validation.

## Validation record

Validated 2026-12-17 with Docker-only commands (no host PHP/Composer/Python/PostgreSQL CLIs).

### Gates

| Command | Result |
|---|---|
| `./scripts/verify.sh --gate all` | Passed: docs/ADR check OK, PHP-CS-Fixer 0/95 fixable, PHPStan no errors, parser unittest 5/5 OK, PHPUnit 72 tests / 427 assertions OK (1 third-party Doctrine deprecation). |
| `docker compose run --rm -e PYTHONPATH=/app/parser php /opt/parser-venv/bin/python -m unittest discover -s /app/parser/tests` | 5 tests OK (LOC categories, entities/complexity, fingerprints, parse-failure evidence). |
| `docker compose run --rm php php vendor/bin/phpunit` | 72 tests / 427 assertions OK, including 10 Feature 2 integration tests and 8 Feature 2 unit tests. |

### Scenario 1–4 evidence (integration fixtures)

- `GoldenLanguageLocTest`: 6 files total, 2 supported analyzed with `observed` exact LOC, 1 unsupported with `total_lines = NULL`, completeness `complete`, versions populated.
- `EntityExtractionTest`: nested PHP entities with contiguous 1-based ordinals, `class`/`method` kinds, `structural_complexity_v1`, `complexity_value = 1 + branch_points`, class parent links.
- `DetectionAndIncrementalTest`: `vendor/`, `*.min.js`, and marker-bearing files labeled `vendored`/`generated` with `inferred` basis; raw totals exceed authored totals; whitespace-only commit labeled `formatting_only` with basis `observed:structural_fingerprint_equal`; unchanged rerun adds no commits/files; watermark profile mismatch fails `profile_mismatch`.
- `AnalysisFailureAndLimitTest`: unregistered repository and missing ingestion evidence fail with sanitized errors; history rewrite fails `history_rewrite`; no file/entity evidence written on failure.

### Scenario 5–6 and scale evidence (1000-file opt-in fixture)

Fixture: 1,000 files (250 each PHP, Python, JavaScript, TypeScript) in one commit, registered at `/app/var/perf-fixture`.

| Measurement | Result |
|---|---|
| Feature 1 ingestion | `succeeded`, 1 commit, 1,000 file changes, ~1 s. |
| Analysis (SC-011) | `succeeded` in 117 s (started 11:50:12Z, finished 11:52:09Z), within the 300 s default budget. |
| Analysis counts | `files_total=1000`, `files_analyzed=1000`, `files_failed=0`, `files_unsupported=0`, `entity_count=1250`, `raw_total_lines=4750`, `authored_total_lines=4750`. |
| Completeness | `raw_loc=complete`, `authored_loc=complete`. |
| Parser versions | `python-3.14.11`, `tree-sitter-0.27.0`, grammars `php 0.25.2`, `python 0.25.0`, `javascript 0.25.0`, `typescript/tsx 0.23.2`; profile fingerprint `780a7126741acef3ccc647bf58…`. |
| Idempotent rerun | `commits_discovered=0`, no new file/entity rows, ~0 s. |
| Limit fail-safe | With `ANALYSIS_MAX_FILES_PER_RUN=1` and a new commit, run failed `limit_exceeded` ("Commit tree exceeds the configured file limit."); `analysis_commit` count unchanged (5 before, 5 after), no evidence or watermark change. |

Artifacts: deterministic parser JSONL under `backend/var/analysis-runs/<runId>-parser.jsonl`, referenced by `analysis_run.parser_artifact_ref`. Diagnostics were checked to contain no `/tmp/` paths or credential names.

## References

- Spec: [spec.md](spec.md)
- Plan: [plan.md](plan.md)
- Research: [research.md](research.md)
- Data model: [data-model.md](data-model.md)
- Contracts: [contracts/](contracts/)
- Feature 1 evidence flow: [../002-git-repo-ingestion/quickstart.md](../002-git-repo-ingestion/quickstart.md)
