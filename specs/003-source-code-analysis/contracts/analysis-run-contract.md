# Contract: Analysis Run (v1)

**Type**: application command contract (Symfony Console / internal application handler)
**Feature**: `003-source-code-analysis`
**Status**: Planned

## Purpose

Trigger source-code analysis for a registered, ingested repository commit and return a terminal run result.

## Command

```bash
app:analysis:run --repository=<id|canonical-identity> [options]
```

| Name | Required | Type | Rules |
|---|---|---|---|
| `--repository` | yes | string | Existing repository id or canonical identity |
| `--commit` | no | 40/64-char hex | Analyze this commit only; does not advance the watermark unless it equals the resolved head |
| `--actor` | no | string | Audit actor/context |
| `--max-files` | no | positive int | Overrides `analysis.max_files_per_run` |
| `--max-file-size-bytes` | no | positive int | Overrides `analysis.max_file_size_bytes` |
| `--max-runtime-seconds` | no | positive int | Overrides `analysis.max_runtime_seconds` |
| `--reanalyze` | no | flag | Required when the current profile differs from the watermark profile; creates a new versioned evidence set over the full ingested range |

## Preconditions

- Repository exists and its ownership status is not `conflict`.
- Feature 1 ingestion evidence exists for the target commit; default target is the latest successfully ingested default-branch head.
- Parser runtime and pinned grammars are available in the Docker image.

## Execution behavior

- Synchronous v1; a run record is created before any parsing and always reaches a terminal state.
- Computes the current analysis profile fingerprint. If no watermark exists, performs a full analysis. If the profile matches the watermark, performs incremental analysis after the watermark. If it differs, fails `profile_mismatch` unless `--reanalyze` is present.
- Lists the full tree per commit but parses only `(path, blob_sha)` pairs without evidence for the current profile. Unchanged content is reused.
- Reads content through `cat-file --batch` over the existing Git cache; no working-tree dependency.
- Processes changed files for formatting-only assessment against the first parent.
- Persists all evidence in one transaction after limits are checked. Limit breach => `failed`, no evidence committed, watermark unchanged.
- Per-file parse/unsupported/binary outcomes are explicit; the run is `partial` if any requested file is not cleanly measured. `succeeded` and `partial` advance the watermark.
- No secrets or source content in stored/printed diagnostics.

## Success/terminal output

```json
{
  "runId": "01J...",
  "repositoryId": "01J...",
  "profileId": "01J...",
  "profileFingerprint": "<sha256>",
  "status": "succeeded|partial|failed",
  "analysisMode": "incremental|full|single_commit|reanalyze",
  "requestedScope": "default_branch_head",
  "requestedCommitSha": null,
  "fromCommitSha": "<sha>|null",
  "resolvedHeadSha": "<sha>|null",
  "counts": {
    "commitsDiscovered": 3,
    "commitsAnalyzed": 3,
    "commitsSkipped": 0,
    "filesTotal": 42,
    "filesAnalyzed": 7,
    "filesReused": 35,
    "filesUnsupported": 2,
    "filesNotAnalyzable": 1,
    "filesFailed": 0,
    "filesGenerated": 3,
    "formattingOnlyFiles": 1,
    "semanticChangeFiles": 4,
    "unknownFormattingFiles": 2,
    "entities": 96
  },
  "completeness": {
    "rawLoc": "partial",
    "authoredLoc": "partial"
  },
  "versions": {
    "parserBundle": "tree-sitter-0.27.0+python-3.14.11",
    "grammars": {"php": "0.25.2", "python": "0.25.0", "javascript": "0.25.0", "typescript": "0.23.2"}
  },
  "startedAt": "2026-12-13T10:00:00Z",
  "finishedAt": "2026-12-13T10:00:05Z",
  "parserArtifactRef": "var/analysis-runs/01J.../parser-output.jsonl",
  "error": null
}
```

For `failed`, `error` is `{ "category": "...", "message": "<sanitized>" }` and counts reflect any available in-memory summary; no evidence rows are committed.

## Exit codes

| Code | Meaning |
|---|---|
| 0 | `succeeded` |
| 1 | `partial` or `failed` (JSON result still printed) |
| 2 | Invalid arguments / unknown repository |

## Error categories

| Category | Condition | Evidence/watermark behavior |
|---|---|---|
| `validation` | Invalid args/limits | No run or failed before traversal; no evidence |
| `not_ingested` | No ingested head/commit evidence | Run failed; no evidence |
| `conflict` | Repository in unresolved ingestion conflict | Run failed; no evidence |
| `ingestion_evidence_missing` | Commit in range lacks Feature 1 evidence | Run failed; no evidence |
| `profile_mismatch` | Profile differs from watermark without `--reanalyze` | Run failed; no evidence; prior set intact |
| `limit_exceeded` | Files/size/runtime limit hit | Run failed; no evidence committed; watermark unchanged |
| `history_rewrite` | Analysis watermark not ancestor of target | Run failed; requires `--reanalyze`; prior evidence intact |
| `internal` | Unexpected failure | Run failed; sanitized diagnostics; no partial evidence |

## Status transitions

`queued -> running -> succeeded|partial|failed`; terminal states are immutable.
