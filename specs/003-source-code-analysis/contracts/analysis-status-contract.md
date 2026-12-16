# Contract: Analysis Status and Inspection (v1)

**Type**: application command contract (Symfony Console)
**Feature**: `003-source-code-analysis`
**Status**: Planned

## Purpose

Expose analysis watermark, run history, version information, completeness, failure summaries, and optional per-file evidence without host tooling.

## Command

```bash
app:analysis:status --repository=<id|canonical-identity> [options]
```

| Name | Required | Type | Rules |
|---|---|---|---|
| `--repository` | yes | string | Existing repository id or canonical identity |
| `--run` | no | ULID | Inspect a specific run |
| `--commit` | no | 40/64-char hex | Inspect one analyzed commit's summary and changed files |
| `--profile` | no | ULID | Inspect evidence from an older immutable profile |
| `--files` | no | flag | Include per-file rows for `--commit` or the latest run |

`--run`, `--commit`, and `--profile` are mutually exclusive except `--commit --profile` (read that commit under the requested profile).

## Default read semantics

- Repository header always shown.
- Without `--run`/`--commit`, show the latest **completed** run (`succeeded` or `partial`) and its profile.
- Reads never mix profiles. If the latest run failed, it is reported as failure context; the last completed set is still the evidence baseline.
- `--profile` selects an older set explicitly; nothing is rewritten.

## Output (repository summary)

```json
{
  "repositoryId": "01J...",
  "canonicalIdentity": "https_url:https://github.com/org/repo",
  "repositoryStatus": "active",
  "watermark": {
    "scopeRef": "default_branch_head",
    "lastAnalyzedCommitSha": "<sha>",
    "profileId": "01J...",
    "updatedAt": "2026-12-13T10:00:05Z"
  },
  "latestCompletedRun": {
    "runId": "01J...",
    "status": "partial",
    "profileId": "01J...",
    "profileFingerprint": "<sha256>",
    "analysisMode": "incremental",
    "resolvedHeadSha": "<sha>",
    "finishedAt": "2026-12-13T10:00:05Z",
    "counts": {"commitsAnalyzed": 3, "filesAnalyzed": 7, "filesReused": 35, "filesFailed": 0}
  },
  "latestFailure": null,
  "versions": {
    "parserBundle": "tree-sitter-0.27.0+python-3.14.11",
    "grammars": {"php": "0.25.2", "python": "0.25.0", "javascript": "0.25.0", "typescript": "0.23.2"},
    "complexityDefinition": "structural_complexity_v1",
    "registryVersion": "<sha256>"
  },
  "failureSummary": {
    "parseFailed": 0,
    "unsupported": 2,
    "notAnalyzable": 1,
    "categories": {"unsupported_language": 2, "binary": 1}
  }
}
```

## Output (`--commit`)

```json
{
  "commitSha": "<sha>",
  "profileId": "01J...",
  "treeFingerprint": "<sha256>",
  "filesTotal": 42,
  "filesAnalyzed": 7,
  "filesReused": 35,
  "raw": {"total": 900, "blank": 80, "comment": 60, "code": 760, "completeness": "partial"},
  "authored": {"total": 850, "blank": 70, "comment": 55, "code": 725, "completeness": "partial"},
  "entities": 96,
  "formatting": {"formattingOnly": 1, "semanticChange": 4, "unknown": 2},
  "files": []
}
```

With `--files`, `files` contains entries shaped as:

```json
{
  "path": "src/Calculator.php",
  "blobSha": "<sha>",
  "changeType": "modified",
  "reused": false,
  "language": "php",
  "status": "analyzed",
  "loc": {"total": 120, "blank": 12, "comment": 8, "code": 100, "exactness": "exact", "evidence": "observed"},
  "generated": {"label": "authored", "basis": ["no_marker"], "evidence": "inferred"},
  "entities": 6,
  "formatting": {"label": "formatting_only", "basis": "structural_fingerprint_equal", "evidence": "inferred"},
  "failure": null
}
```

Failure rows carry `status` (`parse_failed`, `unsupported`, `binary`, `undecodable`, `not_analyzable`) and a sanitized `failure` object `{ "category": "...", "reason": "..." }`; LOC/entity fields are `null`, never `0`, when unknown.

## Exit codes

| Code | Meaning |
|---|---|
| 0 | Requested status/inspection found |
| 2 | Invalid arguments / unknown repository/run/commit/profile |

## Guarantees

- Every returned measurement includes evidence type and completeness.
- Every file/entity row traces to repository, path, blob, commit, run, profile, and parser versions.
- No credentials, tokens, or source content are printed.
- No read mutates evidence.
