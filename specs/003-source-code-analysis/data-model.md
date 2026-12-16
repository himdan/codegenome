# Data Model: Source Code Analysis

**Feature**: `003-source-code-analysis`
**Date**: 2026-12-13
**Source**: [spec.md](spec.md), [research.md](research.md), [plan.md](plan.md), ADR-0001/0004/0006/0007

## Purpose

Planning-level data model for language/LOC/structural analysis. This is not an ORM migration; it defines domain entities, fields, invariants, and relationships for implementation. Table and column names are the intended PostgreSQL names.

## Evidence vocabulary

Every measurement or assessment carries `evidence_type`:

| Value | Meaning in this feature |
|---|---|
| `observed` | Directly read from Git content or computed from a clean parsed AST (for example LOC counts, entity positions, branch counts). |
| `inferred` | Rule-based classification (language by extension, generated/vendored by marker/path, formatting-only by fingerprint comparison, authored absence of markers). |
| `probabilistic` | Reserved; not used in v1. |
| `unknown` | Not measurable or insufficient evidence (unsupported, binary, undecodable, parse failed, comparison basis missing). |

`unknown` is never converted to `0`. Null numeric fields mean not measured; zero is a measured zero.

## Entities

### 1. AnalysisProfile

Immutable snapshot of every input that can change analysis results.

| Field | Type | Required | Notes |
|---|---|---|---|
| `id` | ULID (varchar 26) | yes | Stable profile id |
| `fingerprint` | char(64) | yes, unique | SHA-256 over canonical profile JSON |
| `registry_version` | char(64) | yes | Hash of language/generated/complexity/LOC registry |
| `parser_bundle_version` | varchar(128) | yes | For example `tree-sitter-0.27.0+python-3.14.11` |
| `python_version` | varchar(32) | yes | Runtime version recorded for audit |
| `grammar_versions` | JSONB | yes | `{"php":"0.25.2","python":"0.25.0",...}` |
| `complexity_definition` | varchar(64) | yes | `structural_complexity_v1` |
| `formatting_rule_version` | varchar(64) | yes | Versioned comparison rule id |
| `generated_rules_version` | varchar(64) | yes | Versioned generated/vendored rule id |
| `profile_payload` | JSONB | yes | Canonical profile/config snapshot (sanitized) |
| `created_at` | timestamptz | yes | First time this profile was used |

**Validation/invariants**
- Immutable once written; a changed input produces a new fingerprint/row.
- Same fingerprint must always decode to the same payload (canonical JSON with sorted keys).
- Profile creation is idempotent by `fingerprint`.

### 2. AnalysisRun

One analysis attempt for one repository scope/commit range.

| Field | Type | Required | Notes |
|---|---|---|---|
| `id` | ULID | yes | Run id |
| `repository_id` | ULID | yes | FK to `repository_registration` |
| `profile_id` | ULID | yes | FK to `analysis_profile` |
| `trigger_type` | enum(`manual`,`system`,`scheduled`) | yes | v1 `manual` |
| `execution_mode` | enum(`sync`,`async`) | yes | v1 `sync`, async-compatible |
| `analysis_mode` | enum(`incremental`,`full`,`single_commit`,`reanalyze`) | yes | How the range was chosen |
| `requested_scope` | varchar(255) | yes | `default_branch_head` |
| `requested_commit_sha` | varchar(64) | no | Set for `--commit` runs |
| `from_commit_sha` | varchar(64) | no | Exclusive lower bound (watermark), null for full |
| `resolved_head_sha` | varchar(64) | no | Target commit/head |
| `status` | enum(`queued`,`running`,`succeeded`,`partial`,`failed`,`canceled`) | yes | Auditable transitions |
| `started_at` | timestamptz | no | Set when running |
| `finished_at` | timestamptz | no | Set on terminal state |
| `actor` | varchar(255) | no | Operator/system actor |
| `config_snapshot` | JSONB | no | Limits/options in effect (sanitized) |
| `parser_runtime_version` | varchar(128) | no | Reported by parser CLI |
| `commits_discovered` | int | yes default 0 | Commits in range |
| `commits_analyzed` | int | yes default 0 | Commits summarized |
| `commits_skipped` | int | yes default 0 | Idempotent/no-op commits |
| `files_total` | int | yes default 0 | Tree entries seen |
| `files_analyzed` | int | yes default 0 | New/reparsed file analyses |
| `files_reused` | int | yes default 0 | Evidence reused by content+profile |
| `files_unsupported` | int | yes default 0 | Unsupported language |
| `files_not_analyzable` | int | yes default 0 | Binary/undecodable/symlink/submodule |
| `files_failed` | int | yes default 0 | Parse failures |
| `files_generated` | int | yes default 0 | Generated/vendored/minified labels |
| `formatting_only_files` | int | yes default 0 | Change-level assessments |
| `semantic_change_files` | int | yes default 0 | Change-level assessments |
| `unknown_formatting_files` | int | yes default 0 | Change-level assessments |
| `entity_count` | int | yes default 0 | Extracted entities |
| `raw_loc_completeness` | enum(`complete`,`partial`,`unknown`) | yes default `unknown` | Aggregate raw LOC sufficiency |
| `authored_loc_completeness` | enum(`complete`,`partial`,`unknown`) | yes default `unknown` | Aggregate authored LOC sufficiency |
| `error_category` | varchar(64) | no | `validation`,`not_ingested`,`conflict`,`history_rewrite`,`profile_mismatch`,`limit_exceeded`,`ingestion_evidence_missing`,`internal` |
| `safe_error_message` | text | no | Sanitized, no secrets |
| `parser_artifact_ref` | text | no | `backend/var/analysis-runs/<runId>/parser-output.jsonl` |
| `created_at` | timestamptz | yes | Audit |

**State transitions**
- `queued -> running -> succeeded`
- `queued -> running -> partial`
- `queued -> running -> failed`
- `queued -> canceled` (future cancellation)
- Terminal states are immutable; a rerun is a new `AnalysisRun`.
- Invalid transitions (for example `succeeded -> running`) are rejected.

**Status definitions**
- `succeeded`: every requested file produced a complete measurement (no unsupported/binary/undecodable/parse-failed entries).
- `partial`: all commits were processed and evidence committed, but at least one file is explicitly unknown/unsupported/not analyzable/failed. The watermark advances.
- `failed`: no new analysis evidence committed (limit, profile mismatch, conflict, missing ingestion evidence, internal). The watermark is unchanged.

### 3. AnalysisCommit

Per-commit summary inside a run. Stores snapshot identity and totals across the full commit tree, including reused file evidence.

| Field | Type | Required | Notes |
|---|---|---|---|
| `id` | ULID | yes | |
| `analysis_run_id` | ULID | yes | FK, `ON DELETE CASCADE` |
| `repository_id` | ULID | yes | FK |
| `commit_sha` | varchar(64) | yes | Analyzed commit |
| `parent_sha` | varchar(64) | no | First parent used for change comparison |
| `tree_fingerprint` | char(64) | yes | SHA-256 over sorted `path\0blob_sha` |
| `files_total` | int | yes | Entries in tree |
| `files_analyzed` | int | yes | New/reparsed in this commit |
| `files_reused` | int | yes | Reused in this commit |
| `files_unsupported` | int | yes | |
| `files_not_analyzable` | int | yes | |
| `files_failed` | int | yes | |
| `files_generated` | int | yes | Generated/vendored/minified |
| `raw_total_lines` | bigint | no | Null when unknown |
| `raw_blank_lines` | bigint | no | |
| `raw_comment_lines` | bigint | no | |
| `raw_code_lines` | bigint | no | |
| `raw_loc_completeness` | enum(`complete`,`partial`,`unknown`) | yes | |
| `authored_total_lines` | bigint | no | Excludes generated/vendored/minified |
| `authored_blank_lines` | bigint | no | |
| `authored_comment_lines` | bigint | no | |
| `authored_code_lines` | bigint | no | |
| `authored_loc_completeness` | enum(`complete`,`partial`,`unknown`) | yes | |
| `entity_count` | int | no | Null when entity extraction unknown |
| `formatting_only_files` | int | yes default 0 | |
| `semantic_change_files` | int | yes default 0 | |
| `unknown_formatting_files` | int | yes default 0 | |
| `created_at` | timestamptz | yes | |

**Validation/invariants**
- Unique (`analysis_run_id`, `commit_sha`).
- `tree_fingerprint` must match the stored commit tree used to compute totals.
- Totals are null or non-negative; no negative sentinel values.
- `raw_loc_completeness = complete` only when every tree entry has known LOC. `authored_loc_completeness = complete` only when every non-generated/vendored tree entry has known LOC.
- Totals are a known subtotal with `partial`/`unknown` completeness; consumers must not present them as definitive.

### 4. FileAnalysis

Content-addressed per-file analysis result for one profile. Reused across commits when `(repository_id, path, blob_sha, profile_id)` matches.

| Field | Type | Required | Notes |
|---|---|---|---|
| `id` | ULID | yes | |
| `repository_id` | ULID | yes | FK |
| `profile_id` | ULID | yes | FK |
| `analysis_run_id` | ULID | yes | Run that first produced this analysis |
| `first_analyzed_commit_sha` | varchar(64) | yes | Commit where the content was first analyzed |
| `path` | text | yes | Repository-relative path |
| `blob_sha` | varchar(64) | yes | Git blob identity of the content |
| `language` | varchar(32) | yes | `php`,`python`,`javascript`,`typescript`,`tsx`,`unknown` |
| `language_basis` | varchar(64) | yes | `extension:.php`, `unsupported_extension`, `missing_extension` |
| `language_evidence` | enum(`observed`,`inferred`,`unknown`) | yes | Extension mapping is `inferred` |
| `status` | enum(`analyzed`,`parse_failed`,`unsupported`,`binary`,`undecodable`,`not_analyzable`) | yes | |
| `status_reason` | varchar(255) | no | Safe reason (for example `symlink`, `submodule`, `syntax_error`) |
| `is_binary` | boolean | yes default false | |
| `encoding` | varchar(32) | no | `utf-8` or `unknown` |
| `total_lines` | int | no | Null when unknown |
| `blank_lines` | int | no | |
| `comment_lines` | int | no | |
| `code_lines` | int | no | |
| `loc_exactness` | enum(`exact`,`approximate`,`unknown`) | yes | |
| `loc_basis` | varchar(64) | yes | `tree_sitter_comment_spans`, `tree_sitter_error_tolerant`, `not_measured` |
| `loc_evidence` | enum(`observed`,`inferred`,`unknown`) | yes | |
| `entity_status` | enum(`extracted`,`unknown`) | yes | |
| `entity_count` | int | no | Null when unknown |
| `parser_name` | varchar(64) | no | `tree-sitter` |
| `grammar_name` | varchar(64) | no | For example `tree-sitter-php` |
| `grammar_version` | varchar(32) | no | Pinned package version |
| `ast_fingerprint` | char(64) | no | SHA-256 of canonical full AST S-expression |
| `structural_fingerprint` | char(64) | no | SHA-256 of comment/position-free AST used for formatting comparison |
| `embedded_regions_unknown` | boolean | yes default false | True when unanalyzed embedded content was detected |
| `generated_label` | enum(`authored`,`generated`,`vendored`,`minified`,`unknown`) | yes | |
| `generated_basis` | JSONB | yes | List of matched rule ids / `no_marker` |
| `generated_evidence` | enum(`inferred`,`unknown`) | yes | |
| `created_at` | timestamptz | yes | |

**Validation/invariants**
- Unique (`repository_id`, `path`, `blob_sha`, `profile_id`).
- If `status != analyzed`, LOC and entity values are null or explicitly approximate; unsupported/not-analyzable never produce zero LOC.
- `total_lines = blank_lines + comment_lines + code_lines` when all are non-null.
- `loc_evidence = observed` only for clean parsed content; `inferred` for approximate; `unknown` when not measured.
- `entity_status = unknown` when no reliable parse exists; entity set must not be presented as empty fact.
- Generated assessment does not remove raw measurements.
- A file with the same content under another path gets a separate row (path is part of identity).

### 5. StructuralEntity

A class/interface/trait/enum/function/method/module extracted from a file analysis.

| Field | Type | Required | Notes |
|---|---|---|---|
| `id` | ULID | yes | |
| `file_analysis_id` | ULID | yes | FK, `ON DELETE CASCADE` |
| `parent_entity_id` | ULID | no | Self FK; nearest enclosing entity |
| `ordinal` | int | yes | Stable order within the file (start position, then kind/name) |
| `kind` | enum(`class`,`interface`,`trait`,`enum`,`function`,`method`,`module`,`namespace`) | yes | Language-mapped |
| `name` | text | yes | Simple name as written |
| `qualified_name` | text | yes | Dot-separated canonical chain, for example `App.Service.run` |
| `start_line` | int | yes | 1-based |
| `start_column` | int | yes | 1-based |
| `end_line` | int | yes | 1-based, inclusive |
| `end_column` | int | yes | 1-based |
| `branch_points` | int | no | Null when not measured |
| `max_nesting_depth` | int | no | Null when not measured |
| `complexity_value` | int | no | `1 + branch_points` for `structural_complexity_v1` |
| `complexity_definition` | varchar(64) | no | `structural_complexity_v1` |
| `evidence_type` | enum(`observed`,`inferred`,`unknown`) | yes | `observed` for a clean parse |
| `created_at` | timestamptz | yes | |

**Validation/invariants**
- Unique (`file_analysis_id`, `ordinal`).
- Parent must belong to the same `file_analysis_id`; no cycles.
- Positions must be within the file and `end >= start`.
- Complexity fields are all null or all populated; no fabricated values for failed/unsupported parses.
- Qualified names are deterministic within a file (duplicate qualified names keep separate entities via ordinal and positions).

### 6. AnalysisCommitFile

Per-change evidence link for files changed by a commit. Reused analyses still get a link with `reused = true`.

| Field | Type | Required | Notes |
|---|---|---|---|
| `id` | ULID | yes | |
| `analysis_run_id` | ULID | yes | FK |
| `analysis_commit_id` | ULID | yes | FK |
| `repository_id` | ULID | yes | FK |
| `commit_sha` | varchar(64) | yes | |
| `path` | text | yes | Current path |
| `old_path` | text | no | For renames/copies |
| `change_type` | varchar(16) | yes | `added`,`modified`,`renamed`,`copied`,`type_changed` |
| `blob_sha` | varchar(64) | no | Current content (null for deletion, v1 links changed non-deleted files) |
| `parent_blob_sha` | varchar(64) | no | First-parent content basis |
| `file_analysis_id` | ULID | no | FK to reusable analysis |
| `reused` | boolean | yes | True when no new parse was needed |
| `formatting_label` | enum(`formatting_only`,`semantic_change`,`not_applicable`,`unknown`) | yes | Per-change assessment |
| `formatting_basis` | varchar(64) | yes | `structural_fingerprint_equal`, `structural_fingerprint_differs`, `parent_missing`, `unsupported_language`, `parse_failed`, `not_a_change` |
| `formatting_evidence` | enum(`inferred`,`unknown`) | yes | |
| `created_at` | timestamptz | yes | |

**Validation/invariants**
- Unique (`analysis_run_id`, `commit_sha`, `path`, `blob_sha`).
- `reused = true` requires an existing `file_analysis_id` and no new file analysis for the same content/profile in this run.
- `formatting_label = formatting_only` only when both sides parsed and structural fingerprints are equal.
- Deleted files produce no row in v1; prior evidence remains queryable.

### 7. AnalysisWatermark

Last successfully completed analysis position for a repository scope.

| Field | Type | Required | Notes |
|---|---|---|---|
| `id` | ULID | yes | |
| `repository_id` | ULID | yes | FK |
| `scope_ref` | varchar(255) | yes | `default_branch_head` |
| `last_analyzed_commit_sha` | varchar(64) | yes | Head of the completed range |
| `last_successful_run_id` | ULID | yes | FK to `analysis_run` (restrict delete) |
| `profile_id` | ULID | yes | Profile of the completed evidence set |
| `updated_at` | timestamptz | yes | |

**Validation/invariants**
- Unique (`repository_id`, `scope_ref`).
- Advanced only after a `succeeded` or `partial` run commits evidence.
- Profile mismatch blocks automatic incremental analysis until `--reanalyze`.
- History rewrite (watermark not ancestor of target) fails the run and requires `--reanalyze`; prior evidence remains.

## Relationships

```text
AnalysisProfile 1 --- * AnalysisRun
AnalysisProfile 1 --- * FileAnalysis
RepositoryRegistration 1 --- * AnalysisRun
RepositoryRegistration 1 --- * FileAnalysis
RepositoryRegistration 1 --- 0..1 AnalysisWatermark (per scope)
AnalysisRun 1 --- * AnalysisCommit
AnalysisRun 1 --- * AnalysisCommitFile
AnalysisRun 1 --- * FileAnalysis (produced by)
AnalysisRun 1 --- 0..1 AnalysisWatermark (last successful)
AnalysisCommit 1 --- * AnalysisCommitFile
FileAnalysis 1 --- * StructuralEntity
FileAnalysis 1 --- * AnalysisCommitFile (referenced by)
StructuralEntity 1 --- * StructuralEntity (parent/child)
```

## Read semantics

- Default reads use the profile of the latest **completed** run (`succeeded` or `partial`) for the repository.
- A run in a different profile never contributes rows to that read.
- `--profile` inspects an older immutable evidence set explicitly.
- Per-commit totals are stored; per-file drill-down for changed files uses `AnalysisCommitFile` joined to `FileAnalysis`. Unchanged files are resolved deterministically from `tree_fingerprint` + `(path, blob_sha, profile_id)` and can be verified by replay.

## Domain invariants (implementation must enforce)

- No evidence row without a profile, run, repository, and content identity.
- No mixed-profile totals or reads.
- No duplicate file analysis for the same `(repository, path, blob, profile)`.
- No limit-exceeded run commits partial evidence.
- No parse/unsupported evidence becomes zero activity.
- No prior evidence is updated or deleted by re-analysis.
- No credentials, source content, or secret-bearing URLs in diagnostics or artifacts.
- Generated/vendored files stay in raw totals and are excluded only from authored totals.
