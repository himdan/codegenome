# Contract: Ingestion Run (v1)

**Type**: application command contract (Symfony Console / internal application handler)  
**Feature**: `002-git-repo-ingestion`  
**Status**: Planned

## Purpose

Trigger Git evidence ingestion for a registered repository and expose run status.

## Commands (planned)

- `app:ingestion:run --repository=<id|canonical-identity>`
- `app:ingestion:status --repository=<id|canonical-identity>` (or `--run=<id>`)

## Trigger Input

| Name | Required | Type | Rules |
|---|---|---|---|
| `--repository` | yes | string | Existing repository ID or canonical identity |
| `--actor` | no | string | Audit actor/context |
| `--max-commits` | no | int | Overrides default safe limit; must be positive |
| `--max-runtime-seconds` | no | int | Overrides default safe limit; must be positive |

## Execution behavior (v1)

- Synchronous execution; command returns when run reaches terminal state.
- Always creates `IngestionRun` before Git traversal begins.
- Scope is default branch/head only.
- Uses incremental watermark when present.
- On history rewrite/watermark ancestry mismatch: mark run failed (`conflict`), mark repository conflicted, block future incremental runs until explicit operator action.
- On limit exceeded: mark run failed (`limit_exceeded`) with actionable message; commit no partial commit/file-change evidence.

## Status/result output (success)

```json
{
  "runId": "ulid",
  "repositoryId": "ulid",
  "status": "succeeded",
  "scope": "default_branch_head",
  "resolvedScopeRef": "refs/heads/main",
  "resolvedHeadSha": "<sha>",
  "counts": {
    "commitsDiscovered": 12,
    "commitsIngested": 12,
    "commitsSkipped": 0,
    "fileChangesDiscovered": 34,
    "fileChangesIngested": 34
  },
  "startedAt": "2026-12-12T10:00:00Z",
  "finishedAt": "2026-12-12T10:00:03Z",
  "conflictDetected": false
}
```

## Status output (repository status)

```json
{
  "repositoryId": "ulid",
  "canonicalIdentity": "https_url:https://github.com/org/repo",
  "status": "active",
  "lastRun": {"runId":"ulid","status":"succeeded","finishedAt":"..."},
  "lastSuccessfulRun": {"runId":"ulid","finishedAt":"..."},
  "watermark": {"scopeRef":"refs/heads/main","lastIngestedCommitSha":"<sha>"},
  "lastErrorSummary": null
}
```

## Errors

| Category | Condition | Behavior |
|---|---|---|
| `validation` | Unknown repo/invalid args | No run created (or run marked failed before traversal if already created), actionable message |
| `source_unreachable` | Git clone/fetch/open failure | Run failed; no prior evidence corrupted |
| `conflict` | Watermark not ancestor of current head | Run failed; repo marked conflict; incremental blocked |
| `limit_exceeded` | Commit/runtime/file-change limit hit | Run failed; no partial evidence committed |
| `internal` | Unexpected error | Run failed; safe diagnostics; no secrets |

## Audit requirements

- Persist run status transitions and timestamps.
- Persist counts and sanitized config snapshot.
- Expose safe error category/message only.
