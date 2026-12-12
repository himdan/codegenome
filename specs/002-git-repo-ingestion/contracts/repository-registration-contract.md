# Contract: Repository Registration (v1)

**Type**: application command contract (Symfony Console / internal application handler)  
**Feature**: `002-git-repo-ingestion`  
**Status**: Planned

## Purpose

Register a Git repository source as a canonical CodeGenome repository record.

## Command (planned)

`app:repository:register`

## Inputs

| Name | Required | Type | Rules |
|---|---|---|---|
| `--name` | yes | string | Non-empty human-readable name |
| `--source` | yes | string | Local absolute/relative path or remote HTTPS URL |
| `--kind` | no | enum | `local_path` or `https_remote`; inferred from source when unambiguous |
| `--alias-of` | no | repository ID/canonical identity | Required when registering a local path as alias to existing canonical remote repo |
| `--actor` | no | string | Operator/system identifier for audit |

## Validation

- Accept only local path or HTTPS URL (reject SSH/other schemes).
- Reject HTTPS URLs containing embedded credentials/userinfo.
- Normalize canonical identity:
  - HTTPS: normalized URL identity (`https_url:<normalized>`).
  - Local path: normalized absolute real path (`local_path:<normalized_absolute_path>`).
- If canonical identity already exists: return existing record (idempotent lookup result) with clear "already registered" outcome; do not create duplicate.
- If alias requested: target canonical repo must exist; alias must be unique; link is auditable.

## Output (success)

```json
{
  "repositoryId": "ulid",
  "canonicalIdentity": "https_url:https://github.com/org/repo",
  "name": "org/repo",
  "sourceKind": "https_remote",
  "primarySourceReference": "https://github.com/org/repo.git",
  "status": "active",
  "created": true,
  "aliases": []
}
```

## Errors

| Category | Condition | Behavior |
|---|---|---|
| `validation` | Missing/invalid input, unsupported scheme, credentialed URL | Exit non-zero; actionable message; no record created |
| `conflict` | Ambiguous identity/alias conflict | Exit non-zero; identify existing canonical record |
| `not_found` | `--alias-of` target missing | Exit non-zero; actionable message |

## Security

- Never print or persist credentials.
- Sanitize source reference before storage/display.
