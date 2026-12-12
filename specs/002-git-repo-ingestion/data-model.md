# Data Model: Git Repository Ingestion

**Feature**: `002-git-repo-ingestion`  
**Date**: 2026-12-12  
**Source**: [spec.md](spec.md), [research.md](research.md), ADR-0001/0004/0005/0007

## Purpose

Planning-level data model for repository registration and Git evidence ingestion. This is not an ORM migration; it defines domain entities, fields, invariants, and relationships for implementation.

## Entities

### 1. RepositoryRegistration

Represents a declared repository that can be ingested.

| Field | Type | Required | Notes |
|---|---|---|---|
| `id` | UUID/ULID | yes | Stable internal repository ID |
| `name` | string | yes | Human-readable label |
| `canonical_identity` | string | yes, unique | `https_url:<normalized>` or `local_path:<normalized_absolute_path>` |
| `source_kind` | enum(`local_path`,`https_remote`) | yes | v1 supported kinds only |
| `primary_source_reference` | string | yes | Original submitted source (sanitized; no credentials) |
| `status` | enum(`active`,`conflict`,`archived`) | yes | `conflict` blocks incremental ingestion |
| `default_scope_ref` | string | no | Resolved default branch/head ref when known |
| `last_successful_ingestion_run_id` | UUID/ULID | no | Observability link |
| `last_ingested_watermark_id` | UUID/ULID | no | Current watermark pointer |
| `created_at` | timestamp (UTC) | yes | Audit |
| `created_by` | string | no | Actor/context |
| `updated_at` | timestamp (UTC) | yes | Audit |

**Validation rules**
- Source kind must be local path or HTTPS URL; SSH/other schemes rejected.
- HTTPS URL must not contain embedded credentials/userinfo.
- Local path must normalize to an existing absolute directory at registration/validation time.
- `canonical_identity` unique across registrations.
- Conflicted repository cannot start incremental ingestion until explicit resolution is recorded.

**Relationships**
- Has many `RepositoryAlias`
- Has many `IngestionRun`
- Has many `CommitEvidence`
- Has many `FileChangeEvidence`
- Has one current `IngestionWatermark` per scope (v1 one scope)

### 2. RepositoryAlias

Links an alternative source reference to a canonical repository.

| Field | Type | Required | Notes |
|---|---|---|---|
| `id` | UUID/ULID | yes | |
| `repository_id` | UUID/ULID | yes | FK to RepositoryRegistration |
| `alias_kind` | enum(`local_path`) | yes | v1 alias use case |
| `alias_source_reference` | string | yes | Original submitted alias (sanitized) |
| `normalized_alias_identity` | string | yes, unique | Prevents alias reuse ambiguity |
| `linked_at` | timestamp (UTC) | yes | Audit |
| `linked_by` | string | no | Actor/context |
| `link_reason` | string | no | Why alias was linked |

**Validation rules**
- Alias can be linked only to an existing canonical repository.
- Alias must not point to a different canonical identity without explicit conflict handling (out of scope; reject).
- Local alias requires operator-provided confirmation/reference to canonical repo in command contract.

### 3. IngestionRun

One ingestion attempt for a repository/scope.

| Field | Type | Required | Notes |
|---|---|---|---|
| `id` | UUID/ULID | yes | Run ID |
| `repository_id` | UUID/ULID | yes | FK |
| `trigger_type` | enum(`manual`,`system`,`scheduled`) | yes | v1 manual expected |
| `execution_mode` | enum(`sync`,`async`) | yes | v1 sync; async-compatible |
| `requested_scope` | string | yes | v1 default `default_branch_head` |
| `resolved_scope_ref` | string | no | e.g. `refs/heads/main` |
| `resolved_head_sha` | string(40/64) | no | Head at capture time |
| `status` | enum(`pending`,`queued`,`running`,`succeeded`,`failed`,`canceled`) | yes | Auditable transitions |
| `started_at` | timestamp (UTC) | yes | |
| `finished_at` | timestamp (UTC) | no | Set on terminal state |
| `actor` | string | no | User/system identity |
| `git_adapter_version` | string | no | e.g. git version string |
| `git_command_set_version` | string | no | Internal adapter contract version |
| `config_snapshot` | JSON/object | no | Limits/scope/options used (sanitized) |
| `commits_discovered` | int | yes default 0 | |
| `commits_ingested` | int | yes default 0 | |
| `commits_skipped` | int | yes default 0 | |
| `file_changes_discovered` | int | yes default 0 | |
| `file_changes_ingested` | int | yes default 0 | |
| `conflict_detected` | boolean | yes default false | |
| `error_category` | string | no | e.g. `validation`, `source_unreachable`, `conflict`, `limit_exceeded` |
| `safe_error_message` | text | no | No secrets |
| `diagnostics_ref` | string | no | Pointer to redacted diagnostics artifact |

**State transitions**
- `pending -> running -> succeeded`
- `pending -> running -> failed`
- `pending -> queued -> running -> succeeded|failed|canceled` (future async)
- `pending|queued -> canceled` (when cancellation supported)

Invalid transitions (e.g., `succeeded -> running`) must be rejected.

### 4. CommitEvidence

Immutable observed commit metadata.

| Field | Type | Required | Notes |
|---|---|---|---|
| `id` | UUID/ULID | yes | |
| `repository_id` | UUID/ULID | yes | FK |
| `ingestion_run_id` | UUID/ULID | yes | Run that captured/first observed |
| `commit_sha` | string(40/64) | yes | Unique per repository |
| `parent_shas` | string[]/JSON | yes | Ordered parents; empty for root |
| `author_name` | string | no | Raw observed; nullable if missing |
| `author_email` | string | no | Raw observed |
| `authored_at_raw` | string | no | Raw timestamp with offset |
| `authored_at_utc` | timestamp (UTC) | no | Normalized for queries |
| `committer_name` | string | no | Raw observed |
| `committer_email` | string | no | Raw observed |
| `committed_at_raw` | string | no | Raw timestamp with offset |
| `committed_at_utc` | timestamp (UTC) | no | Normalized |
| `subject` | text | no | First line/message subject |
| `message` | text | no | Full message |
| `raw_payload_ref` | string | no | Artifact/reference to raw git output |
| `observed_at` | timestamp (UTC) | yes | Capture time |
| `source_scope_ref` | string | yes | Scope used for ingestion |

**Validation/invariants**
- Unique (`repository_id`, `commit_sha`).
- No fabricated identity/timestamp values; missing values remain null/unknown.
- Preserve raw timestamps and normalized UTC separately (FR-013).

### 5. FileChangeEvidence

Immutable observed file change metadata per commit.

| Field | Type | Required | Notes |
|---|---|---|---|
| `id` | UUID/ULID | yes | |
| `repository_id` | UUID/ULID | yes | FK |
| `ingestion_run_id` | UUID/ULID | yes | FK |
| `commit_sha` | string(40/64) | yes | FK/logical link |
| `ordinal` | int | yes | Stable order within commit output |
| `change_type` | string/enum | yes | Reported status (`added`,`modified`,`deleted`,`renamed`,`copied`,`type_changed`,`unmerged`,`unknown`) |
| `path` | text | no | New/current path when applicable |
| `old_path` | text | no | For rename/copy |
| `new_path` | text | no | For rename/copy |
| `additions` | int | no | Null for binary/unknown |
| `deletions` | int | no | Null for binary/unknown |
| `is_binary` | boolean | yes default false | |
| `rename_score` | int | no | 0-100 when reported |
| `copy_score` | int | no | 0-100 when reported |
| `raw_payload_ref` | string | no | Raw source line/ref |
| `observed_at` | timestamp (UTC) | yes | |

**Validation/invariants**
- Unique natural key to prevent duplicates (`repository_id`, `commit_sha`, `ordinal`, `change_type`, coalesced path fields) or equivalent deterministic key.
- Preserve reported rename/copy metadata; do not infer missing score.
- Binary changes may have null additions/deletions but must be marked binary.

### 6. IngestionWatermark

Last successful ingestion position for a repository scope.

| Field | Type | Required | Notes |
|---|---|---|---|
| `id` | UUID/ULID | yes | |
| `repository_id` | UUID/ULID | yes | FK |
| `scope_ref` | string | yes | v1 default-branch/head scope |
| `last_ingested_commit_sha` | string(40/64) | yes | |
| `last_successful_run_id` | UUID/ULID | yes | FK |
| `updated_at` | timestamp (UTC) | yes | |
| `status` | enum(`active`,`conflict`) | yes | |

**Validation/invariants**
- Unique (`repository_id`, `scope_ref`) for active watermark.
- Advanced only after successful run transaction.
- Conflict state blocks incremental advancement.

## Relationships

```text
RepositoryRegistration 1 --- * RepositoryAlias
RepositoryRegistration 1 --- * IngestionRun
RepositoryRegistration 1 --- * CommitEvidence
RepositoryRegistration 1 --- * FileChangeEvidence
RepositoryRegistration 1 --- * IngestionWatermark
IngestionRun 1 --- * CommitEvidence (first-observed/captured-by)
IngestionRun 1 --- * FileChangeEvidence
IngestionRun 1 --- 0..1 IngestionWatermark (last_successful_run)
CommitEvidence 1 --- * FileChangeEvidence (logical by repo+commit_sha)
```

## Domain invariants (implementation must enforce)

- No duplicate commit evidence for same repo+commit SHA.
- No duplicate file-change evidence for same deterministic change key.
- Canonical identity uniqueness prevents ambiguous repository duplicates.
- HTTPS credentials never stored.
- History rewrite mismatch => conflict recorded and incremental ingestion blocked.
- Failed/limit-exceeded run commits no partial commit/file-change evidence.
- Raw observed metadata preserved; normalized fields are additive.
