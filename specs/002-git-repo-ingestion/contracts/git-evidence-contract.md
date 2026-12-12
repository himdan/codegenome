# Contract: Git Evidence Capture (v1)

**Type**: internal port/adapter contract  
**Feature**: `002-git-repo-ingestion`  
**Status**: Planned

## Purpose

Define the boundary between ingestion application logic and Git evidence extraction (ADR-0005).

## Port: `GitHistoryPort`

### Operations

| Operation | Input | Output | Notes |
|---|---|---|---|
| `probe()` | none | `{gitVersion, supportedCapabilities}` | Records tool/version for audit |
| `resolveDefaultScope(repositorySource)` | source ref/path | `{scopeRef, headSha}` | v1 default-branch/head only |
| `listCommits(scope, afterSha?)` | scope + optional watermark | ordered commit SHAs (oldest->newest) | Used for incremental/full scan |
| `readCommit(commitSha)` | SHA | `CommitEvidenceDTO` | Metadata + parents + raw refs |
| `readCommitChanges(commitSha)` | SHA | `FileChangeEvidenceDTO[]` | Numstat/name-status/rename-copy metadata |

## DTO requirements

### CommitEvidenceDTO
- `commitSha` (required)
- `parentShas[]` (required, may be empty)
- `authorName`, `authorEmail`, `authoredAtRaw` (nullable if missing)
- `committerName`, `committerEmail`, `committedAtRaw` (nullable if missing)
- `subject`, `message` (nullable if missing)
- `rawCommitRef` (artifact/reference to raw output)

### FileChangeEvidenceDTO
- `ordinal` (required)
- `changeType` (required)
- `path`, `oldPath`, `newPath` (nullable by change type)
- `additions`, `deletions` (nullable for binary/unknown)
- `isBinary` (bool)
- `renameScore`, `copyScore` (nullable)
- `rawChangeRef`

## Adapter rules (Git CLI)

- Use pinned git version (container/image or controlled binary) and record version in run.
- Execute commands with argv arrays; no shell interpolation.
- No credential-bearing URLs in persisted logs/errors.
- Preserve raw output artifacts for audited parsing decisions.
- Parse rename/copy metadata when reported; do not guess missing values.
- Handle merge commits (multiple parents) without duplicating file-change records.
- Return explicit errors for unreachable repo, invalid repo, command failure, parse anomaly.

## Idempotency key

- Commit: (`repository_id`, `commit_sha`)
- File change: (`repository_id`, `commit_sha`, deterministic ordinal/key)

## Out of scope

- LOC/AST parsing
- Lineage classification
- Ownership/KPI computation
- Git hosting provider API metadata ingestion
