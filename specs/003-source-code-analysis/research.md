# Phase 0 Research: Source Code Analysis

**Feature**: `003-source-code-analysis`
**Date**: 2026-12-13
**Purpose**: Resolve planning unknowns for Feature 2 within the accepted ADRs, the clarified spec, and the constitution.

## R-001: Snapshot materialization

- **Decision**: Read file content directly from the existing Git object store for the analyzed commit. The ingestion Git adapter gains `ls-tree -r -z -l <commit>` for path/blob/mode/size and `cat-file --batch` for blob content, over the same local path or bare HTTPS cache used by Feature 1. No second clone, working-tree checkout, or persisted snapshot store is created. The analyzed commit and a deterministic `tree_fingerprint` (SHA-256 over sorted `path\0blob_sha` entries) are recorded on each commit summary.
- **Rationale**: The file contents already exist in the Git cache; copying them would duplicate storage and introduce a second source of truth. `cat-file --batch` reads many blobs through one process, which keeps per-run overhead low. The tree fingerprint proves which snapshot produced the totals and supports replay.
- **Alternatives considered**:
  - *Persist a snapshot directory per analysis run*: rejected (storage growth, cleanup policy, no added reproducibility over a recorded commit + tree fingerprint).
  - *Analyze the working tree*: rejected (not reproducible, may contain uncommitted content).
  - *Analyze diff text only*: rejected (cannot measure file-level totals, generated markers, or structural fingerprints reliably).

## R-002: Parser runtime and grammar packaging (ADR-0006 follow-up)

- **Decision**: Run tree-sitter in a pinned Python 3.12+ CLI process inside the existing PHP Docker image. Use maintained PyPI grammar packages instead of the deprecated `tree-sitter-languages` bundle:

  | Package | Pin |
  |---|---|
  | `tree-sitter` | `0.27.0` |
  | `tree-sitter-python` | `0.25.0` |
  | `tree-sitter-php` | `0.25.2` |
  | `tree-sitter-javascript` | `0.25.0` |
  | `tree-sitter-typescript` | `0.23.2` |

  The Dockerfile installs `python3`, creates `/opt/parser-venv`, and installs a hashed `requirements-parser.txt`. The adapter invokes `/opt/parser-venv/bin/python -m codegenome_parser.cli` with a bounded JSONL batch on stdin and parses JSONL responses. Grammars are loaded with `Language(tree_sitter_<lang>.language())` / `language_php()` / `language_typescript()` / `language_tsx()`.
- **Rationale**: The PoC used the archived `tree-sitter-languages` bundle; the maintained PyPI packages are published by the tree-sitter project, ship `musllinux` wheels, and are exact-version pin-able. One process per batch avoids per-file interpreter startup. Keeping the parser in the application image avoids a new service while preserving the `SourceParserPort` boundary.
- **Evidence**: PyPI metadata for the pinned versions lists `musllinux_1_2_x86_64` / `linux` wheels for CPython 3.11–3.14 and `abi3` grammar wheels. A Docker check on `python:3.12-alpine3.20` parsed Python, PHP, and JavaScript fixtures with `has_error=false` using the API above.
- **Alternatives considered**:
  - *Keep `tree-sitter-languages`*: rejected (archived, deprecated API, unresolved ADR-0006 follow-up).
  - *Separate parser container*: deferred; adds a service and orchestration for no v1 benefit.
  - *PHP-native parser per language*: rejected (cannot satisfy polyglot scope without a parser matrix).

## R-003: Analysis scope, reuse, and commit totals

- **Decision**: Analysis is change-scoped and content-addressed. For each commit in scope, list the full tree, but only analyze `(path, blob_sha)` pairs that have no file analysis for the current profile. Unchanged content reuses its most recent successful file analysis. Per-commit totals are computed from the full tree membership at run time and stored on the commit summary together with the tree fingerprint; per-file evidence links are stored for changed files. A changed file whose content already has evidence reuses it and records a `reused` link with its formatting assessment.
- **Rationale**: Matches the clarification, keeps runtime proportional to new content, and still yields complete per-commit totals. Storing every file membership for every commit would multiply rows without adding information that cannot be deterministically derived from the commit tree and profile.
- **Alternatives considered**:
  - *Store per-file links for every file in every commit*: rejected (storage blow-up; reconstructed from `path + blob_sha + profile`).
  - *Analyze only diff paths and omit commit totals*: rejected (SC-001 and commit-level evidence need totals).
  - *Deduplicate by blob only, ignoring path*: rejected (spec requires the same content under different paths to be measured/traced independently).

## R-004: LOC measurement rules

- **Decision**: Measure total, blank, comment, and code lines with one category per physical line and code winning:
  - Split content on `\n`; strip one trailing `\r` per line; a trailing newline does not create an extra line.
  - Blank when the line contains only whitespace.
  - Comment when every non-whitespace character lies inside a tree-sitter `comment` node span.
  - Code otherwise.
  - Invariant: `total = blank + comment + code`.
  - `exactness` is `exact` for a clean parse, `approximate` when a parse error prevents complete comment-span knowledge, and `unknown` for unsupported/binary/undecodable files.
- **Rationale**: Matches the clarification, gives a checkable arithmetic invariant, and uses the parser's comment spans rather than fragile per-language string scanning. Code-wins avoids mixed-line double counting.
- **Alternatives considered**:
  - *Count mixed code/comment lines twice*: rejected (breaks total invariant).
  - *Regex-only comment detection*: rejected (strings/heredocs would be misclassified).

## R-005: Structural complexity definition v1

- **Decision**: Record per entity a named, versioned definition `structural_complexity_v1`:
  - `branch_points`: number of branch nodes in the entity subtree, excluding nested function/class entity bodies, using the registry's per-language `branch_nodes` list (for example `if_statement`, `for_statement`, `while_statement`, `switch_case`, `catch_clause`, `conditional_expression`, boolean operators).
  - `max_nesting_depth`: maximum depth of nested branch-bearing constructs inside the entity.
  - `complexity_value = 1 + branch_points` (McCabe-like).
  - Store the definition id and all three values with the entity; evidence type `observed` because they derive directly from the parsed AST.
- **Rationale**: Uses indicators the spec names (branch points, nesting depth), is simple to verify, and preserves raw indicators alongside the derived value. Excluding nested entities prevents outer functions from absorbing inner function complexity.
- **Alternatives considered**:
  - *Cognitive-complexity weighting*: deferred (needs a validated language-specific model).
  - *Single unversioned McCabe number*: rejected (spec requires raw indicators and a versioned definition).

## R-006: Generated and vendored code detection

- **Decision**: Detect in PHP from configurable profile rules:
  - Path conventions: `vendor/`, `third_party/`, `node_modules/`, `dist/`, `build/`, `generated/`, `*.min.js`, `*.min.css`, `*.lock`, `*.pb.go`, `*.g.dart`.
  - Marker scan of the first 5 lines (configurable): `@generated`, `code generated`, `do not edit`, `automatically generated`.
  - Result label: `generated`, `vendored`, `minified`, or `authored`; basis is a list of matched rule ids; evidence `inferred`. Absence of markers yields `authored` with basis `no_marker` and evidence `inferred`.
  - Raw LOC and entity measurements are still stored. Default authored totals exclude every label other than `authored`.
- **Rationale**: Markers and paths are deterministic and inspectable; inferred evidence is honest about heuristics. Excluding generated/vendored from authored totals matches the clarification while preserving raw values.
- **Alternatives considered**:
  - *Content-entropy minification detection*: deferred (probabilistic and language-sensitive).
  - *Label-only without total separation*: rejected (clarified requirement).

## R-007: Formatting-only change detection

- **Decision**: Compare the current blob and its first-parent blob when both are supported-language files and both analyses are known under the same profile. The parser returns a deterministic `structural_fingerprint`: SHA-256 over a canonical traversal of named AST nodes, excluding comment nodes, node positions, and whitespace, while including identifiers and literals. Equal fingerprint with different blob SHA => `formatting_only` (evidence `inferred`); unequal => `semantic_change` (evidence `inferred`); missing parent, unsupported language, or failed parse => `unknown` with a reason. Store the comparison basis and both blob SHAs on the per-change link.
- **Rationale**: Reformatting preserves AST shape and identifiers, while any semantic edit changes the shape or token text. Reusing the parse output avoids a second content comparison implementation. Honest `unknown` prevents guessing on unsupported/added/deleted files.
- **Alternatives considered**:
  - *Diff ignoring whitespace only*: rejected (comments and token spacing still count as changes; no structural evidence).
  - *Normalize identifiers away*: rejected (renames would be mislabeled formatting-only).
  - *Treat added/deleted files as formatting-only*: rejected.

## R-008: Analysis profile, version-change guard, and immutability

- **Decision**: Compute an immutable **analysis profile** from:
  - registry/profile JSON canonical hash,
  - parser package versions and Python runtime version,
  - grammar package versions per language,
  - complexity definition id and formula,
  - formatting comparison rule version,
  - generated-code rule version.

  Profile fingerprint = SHA-256 of canonical JSON with sorted keys. Store one `analysis_profile` row per distinct fingerprint. Every run and file analysis references its profile. At run start:
  - no watermark => full analysis under the current profile;
  - watermark profile equals current => incremental analysis after the watermark;
  - watermark profile differs => fail `profile_mismatch` unless `--reanalyze` is supplied; with `--reanalyze`, analyze the full ingested range under the new profile, create new evidence, and move the watermark to the new profile/head. Prior evidence is never updated or deleted.
  Status reads default to the latest completed run's profile (`succeeded` or `partial`); `--profile` inspects an older set.
- **Rationale**: Matches the clarification and constitution IX, prevents mixed-version totals, and keeps corrections append-only.
- **Alternatives considered**:
  - *Overwrite prior evidence*: rejected (audit loss).
  - *Mix newest per-file rows across profiles*: rejected (corrupts totals).
  - *Auto re-baseline on version change*: rejected (spec requires explicit operator decision).

## R-009: Persistence, idempotency, and transactional boundaries

- **Decision**: New PostgreSQL tables: `analysis_profile`, `analysis_run`, `analysis_commit`, `analysis_commit_file`, `file_analysis`, `structural_entity`, `analysis_watermark`. Natural keys:
  - profile fingerprint unique;
  - run `(repository_id, started_at)` is informational, no dedupe;
  - commit summary unique `(analysis_run_id, commit_sha)`;
  - file analysis unique `(repository_id, path, blob_sha, profile_id)`;
  - entity unique `(file_analysis_id, ordinal)`;
  - change link unique `(analysis_run_id, commit_sha, path, blob_sha)`;
  - watermark unique `(repository_id, scope_ref)`.

  All evidence for a run is written in one transaction at the end. Limits abort before persistence. A failed run leaves prior evidence and watermark untouched.
- **Rationale**: Idempotent under retries, auditable, and consistent with the ingestion persistence pattern.
- **Alternatives considered**:
  - *Per-file commits during the run*: rejected (limit/failure partial evidence).
  - *Application-only uniqueness*: rejected (races).

## R-010: Limits and failure isolation

- **Decision**: Configurable limits with conservative defaults:
  - `max_files_per_run` = 5000 analyzed files;
  - `max_file_size_bytes` = 1 MiB per file;
  - `max_runtime_seconds` = 300.

  A limit breach (including one oversized file) fails the run with `limit_exceeded`, commits no analysis evidence, and leaves prior evidence/watermark intact. Per-file parse failures are not limits: they record `parse_failed` with sanitized diagnostics, other files continue, and the run ends `partial` with the watermark advanced. Unsupported, binary, undecodable, symlink, and submodule entries are explicit not-analyzable outcomes and contribute to partial completeness, not to zero measurements.
- **Rationale**: Matches FR-025/SC-009 and SC-007 while distinguishing operator limits from per-file evidence gaps.
- **Alternatives considered**:
  - *Skip oversized files and continue*: rejected (clarified SC-009 requires a safe run failure).
  - *Retry failed files forever*: rejected (watermark would never advance); failed files are retried only when content or profile changes.

## R-011: Diagnostics and secret redaction

- **Decision**: Reuse `SourceReferenceSanitizer`. Persist only categories, safe messages, file paths, line/column, and parser error node types. Do not persist source content, full Git remotes with credentials, or environment dumps. Parser stderr is summarized to a safe first line; raw parser artifacts contain normalized measurements only, not file contents. Delete temporary parser batch files after each invocation.
- **Rationale**: FR-023 and constitution I/VI; parser failures often echo source lines.
- **Alternatives considered**:
  - *Persist raw tree-sitter error output*: rejected (may echo source/secret-bearing text).
  - *No artifacts*: rejected (FR-020 wants a replayable fingerprint/reference).

## R-012: Operator entry points and inspection

- **Decision**: Symfony Console commands:
  - `app:analysis:run --repository=<id|canonical> [--commit=<sha>] [--actor=...] [--max-files=N] [--max-file-size-bytes=N] [--max-runtime-seconds=N] [--reanalyze]`
  - `app:analysis:status --repository=<id|canonical> [--commit=<sha>] [--profile=<id>] [--files]`

  `run` returns a JSON result with run/profile ids, commit range, counts, completeness, failures, and parser versions; `status` returns repository watermark, latest completed profile/run, commit totals, and optional per-file evidence. HTTP/API/UI stay deferred.
- **Rationale**: Matches the Feature 1 operator pattern, Docker-only, and gives SC-010 drill-down without new surface.
- **Alternatives considered**:
  - *HTTP API now*: deferred (no delivery need).
  - *SQL-only inspection*: rejected (not product behavior, violates SC-010).

## R-013: Execution model and async compatibility

- **Decision**: Execute synchronously in v1 with `analysis_run` states `queued`, `running`, `succeeded`, `partial`, `failed`, `canceled`, and stored trigger/scope/timestamps. The handler takes a command DTO and writes a terminal run, so a later Messenger worker can invoke the same handler unchanged (ADR-0007).
- **Rationale**: Simplest working slice consistent with Feature 1 and the background-processing ADR.
- **Alternatives considered**:
  - *Worker/queue first*: rejected (not required by v1).
  - *No run record*: rejected (breaks audit and async migration).

## R-014: Language registry and supported languages

- **Decision**: Support PHP, Python, JavaScript, and TypeScript/TSX. Detection is by lowercase file extension and a declared registry (`.php`, `.py`, `.js`, `.mjs`, `.cjs`, `.ts`, `.tsx`). Unknown extensions and extensionless files are `unsupported` with language `unknown`. Initial grammars: PHP (`language_php`), Python, JavaScript, TypeScript, TSX (`language_tsx`). The registry maps entity node types, comment node types, branch node types, and nesting nodes per language. Registry version is the profile JSON hash.
- **Rationale**: Matches the clarification and the validated parsing strategy; all other languages remain explicitly unknown and additive via the registry.
- **Alternatives considered**:
  - *Shebang detection*: deferred (extension coverage is sufficient for the confirmed set).
  - *Add more languages now*: rejected (scope creep, more grammar pins and fixtures).

## R-015: Cross-context access

- **Decision**: `Analysis` owns `SourceParserPort`, `RepositoryEvidencePort`, and `AnalysisStorePort`. `RepositoryEvidencePort` is implemented by an ingestion-infrastructure adapter that uses repository/watermark stores and a new `GitSnapshotPort` on the existing Git adapter. The analysis domain imports only its own ports and value types.
- **Rationale**: Constitution VII; avoids DB reach-through and keeps Git/Python details in infrastructure.
- **Alternatives considered**:
  - *Analysis queries ingestion tables directly*: rejected (boundary violation).
  - *Share the ingestion domain model*: rejected (couples contexts).

## R-016: Determinism and fingerprints

- **Decision**: Sort tree entries by path, entities by start position then kind/name, and JSON object keys; use SHA-256 over canonical JSON/S-expressions with no timestamps. The same content + profile + parser versions must yield identical `ast_fingerprint`, `structural_fingerprint`, entity rows, and LOC. Golden fixture tests assert exact values and repeat-run equality.
- **Rationale**: FR-004/FR-020/SC-003; tree-sitter is deterministic for fixed inputs and grammar versions.
- **Alternatives considered**:
  - *Hash raw parser JSON without canonicalization*: rejected (ordering/config drift would break comparisons).

## Resolved planning unknowns

- Snapshot strategy: on-demand Git object reads + commit tree fingerprint; no persisted snapshots.
- Parser packaging: maintained pinned PyPI grammars in a Python venv in the existing Docker image (ADR-0006 follow-up resolved; record as ADR-0009 during implementation).
- Complexity formula: `structural_complexity_v1 = 1 + branch_points`, plus raw branch points and max nesting depth.
- Numeric limits: 5,000 files/run, 1 MiB/file, 300 seconds, configurable by environment.
- Status/read semantics: latest completed (`succeeded`/`partial`) profile unless an older profile is explicitly requested.
- No unresolved planning unknowns remain; Phase 1 design can proceed.
