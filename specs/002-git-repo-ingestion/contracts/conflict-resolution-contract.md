# Contract: Ingestion Conflict Resolution (v1)

**Type**: application command contract (Symfony Console / internal application handler)  
**Feature**: `002-git-repo-ingestion`  
**Status**: Planned

## Purpose

Record an explicit operator action to resolve a detected history-rewrite/watermark conflict and unblock incremental ingestion.

## Command (planned)

`app:repository:resolve-conflict`

## Inputs

| Name | Required | Type | Rules |
|---|---|---|---|
| `--repository` | yes | string | Existing repository ID or canonical identity |
| `--actor` | yes | string | Operator identity for audit |
| `--reason` | yes | string | Human-readable resolution reason/action taken |
| `--note` | no | string | Optional details (sanitized) |

## Behavior

- Repository must exist; if not conflicted, return actionable no-op/error per policy.
- Record an auditable resolution action (actor, reason, timestamp, repository/run context).
- Clear repository conflict state so ingestion may be retried.
- Do **not** rewrite or delete prior evidence.
- Next ingestion run decides watermark handling according to recorded policy (v1: explicit operator action required; no automatic reconciliation).

## Output (success)

```json
{
  "repositoryId": "ulid",
  "status": "active",
  "conflictResolved": true,
  "resolvedAt": "2026-12-12T10:00:00Z",
  "resolvedBy": "operator"
}
```

## Errors

| Category | Condition | Behavior |
|---|---|---|
| `validation` | Missing args / unknown repository | Exit non-zero; actionable message |
| `conflict_state` | Repository not in conflict (policy-dependent) | Exit non-zero or explicit no-op result |
| `internal` | Persistence failure | Exit non-zero; safe diagnostics |
