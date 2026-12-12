# Feature Specification: Git Repository Ingestion

**Feature Branch**: `[002-git-repo-ingestion]`  
**Created**: 2026-12-12  
**Status**: Draft  
**Input**: User description: "Define Feature 1: Git Repository Ingestion. Use roadmap.md and the approved constitution/ADRs as references. Define the specification for registering repositories and ingesting Git history as evidence (commits, metadata, diffs/changes) in a reproducible, auditable, incrementally updatable way. No LOC/AST metric computation, no lineage classification, no ownership/KPI/reporting features. Separate requirements from architectural decisions; identify assumptions, unresolved questions, and risks; define clear acceptance criteria."

## Clarifications

### Session 2026-12-12

- Q: Which repository source types should Feature 1 support for registration and ingestion? (UQ-001) → A: Local filesystem path + remote HTTPS URL (remote supported; credentials must not be stored in evidence).
- Q: When the same Git repository can be reached by different local paths or different HTTPS URLs, how should CodeGenome decide they are the same registered repository? (UQ-002) → A: Canonical identity is the normalized remote HTTPS URL; a local path may be registered only as an alias linked to an existing canonical repository. Local-only repositories use a normalized absolute local path identity.
- Q: For the first ingestion of a repository, which Git history scope should Feature 1 ingest by default? (UQ-003) → A: Default branch/head only (other refs deferred unless explicitly requested by a future capability).
- Q: Should Feature 1 require ingestion to run in the background, or can the first version run as a tracked request that finishes before returning? (UQ-006) → A: Synchronous execution for v1, but ingestion-run records/state model must be async-compatible for later ADR-0007 background execution (no contract change required).
- Q: If a repository’s Git history was rewritten after a successful ingestion (force-push/rebase), what should v1 do? (UQ-005) → A: Detect mismatch, mark repository/run as conflict, and block further incremental ingestion until explicit operator action (no automatic reconciliation).
- Q: When an ingestion run is too large for the allowed time or size limits, what should v1 do? (UQ-004) → A: Fail safely at the limit with actionable status (no silent truncation, no partial commit evidence committed); resumable/chunked ingestion deferred.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Register a Repository for Analysis (Priority: P1)

As a maintainer, I can register a Git repository source so that CodeGenome has a declared, identifiable repository to ingest and track as evidence.

**Why this priority**: Without a registered repository identity and source, no ingestion run or downstream analysis can be traced to a known repository.

**Independent Test**: Register a repository with required metadata, retrieve/list its registration record, and confirm the record contains a stable repository identity, source reference, and audit metadata.

**Acceptance Scenarios**:

1. **Given** a valid local-path or remote HTTPS repository source and required registration fields, **When** a maintainer registers the repository, **Then** the system creates a unique repository record with stable identity, source reference, registration timestamp, and initial status.
2. **Given** an already-registered repository source identity, **When** a maintainer attempts to register it again, **Then** the system prevents duplicate registration (or returns the existing record) with a clear, actionable response.
3. **Given** an invalid or missing required registration field, **When** registration is attempted, **Then** the system rejects the request with actionable validation errors and no partial record.

---

### User Story 2 - Ingest Git History as Evidence (Priority: P1)

As a maintainer, I can trigger ingestion for a registered repository so that commit history and change evidence are captured reproducibly and auditable for later analysis.

**Why this priority**: This is the core Feature 1 outcome. Commit and change evidence are the foundation for all downstream metrics.

**Independent Test**: Trigger ingestion for a known test repository and confirm commits, commit metadata, and file-change evidence are stored with traceable source identifiers and an ingestion-run record.

**Acceptance Scenarios**:

1. **Given** a registered repository, **When** ingestion is triggered, **Then** the system creates an ingestion run record and captures commit evidence for the default-branch/head scope (v1 default), including commit identity, parents, author/committer metadata, timestamps, and message.
2. **Given** an ingested commit with file changes, **When** ingestion processes the commit, **Then** the system captures file-change evidence (path, change type, additions/deletions when available, and rename/copy metadata when reported) linked to the commit and repository.
3. **Given** an ingestion run completes, **When** a reviewer inspects the run, **Then** they can see status, start/end time, repository identity, ingested scope, counts, and evidence/audit references needed to explain what was ingested.

---

### User Story 3 - Incrementally Update Repository Evidence (Priority: P2)

As a maintainer, I can re-run ingestion so that only new repository history since the last successful ingestion is added, without duplicating existing evidence.

**Why this priority**: Repositories grow continuously; full re-ingestion on every update is wasteful and risks inconsistent operations.

**Independent Test**: Ingest a repository, add new commits to the source fixture, run ingestion again, and confirm only new commits are added while existing evidence remains unchanged.

**Acceptance Scenarios**:

1. **Given** a repository with a prior successful ingestion watermark, **When** ingestion runs again and new commits exist, **Then** only newly reachable commits/changes are ingested and the watermark advances to the latest successfully ingested position.
2. **Given** a repository with no new commits since last successful ingestion, **When** ingestion runs, **Then** the system completes with a no-op result and no duplicate evidence records.
3. **Given** a previously ingested commit, **When** the same commit is encountered again, **Then** the system treats it idempotently and does not create duplicate commit evidence.

---

### User Story 4 - Diagnose Ingestion Failures Safely (Priority: P3)

As a maintainer, I can understand why an ingestion run failed so that I can remediate the issue without losing prior evidence or exposing sensitive data.

**Why this priority**: Ingestion touches external repositories and tooling; failures must be observable and safe.

**Independent Test**: Run ingestion against an invalid repository source and confirm the run fails with an actionable error status, preserved diagnostics metadata, and no corrupted prior evidence.

**Acceptance Scenarios**:

1. **Given** an unreachable or invalid repository source, **When** ingestion runs, **Then** the run is marked failed with an actionable error category/message and no partial duplicate evidence.
2. **Given** a failure during ingestion, **When** a maintainer reviews the run, **Then** diagnostics include safe context (repository identity, run ID, step/category, timestamps) without secrets or raw credential leakage.
3. **Given** a prior successful ingestion, **When** a later ingestion fails, **Then** previously stored evidence remains queryable and unchanged.

---

### Edge Cases

- Repository source is reachable but contains no commits.
- Commit has multiple parents (merge commit); parent relationships must be preserved.
- Commit contains rename/copy, binary, or empty-file changes; evidence must represent what the source reports.
- Same commit is reachable through different refs; ingestion must remain idempotent.
- Same repository is submitted via different HTTPS URL forms or a local path alias; registration must resolve to one canonical repository identity (or a clearly linked alias) without duplicate evidence stores.
- Repository history is rewritten (force-push/rebase) after prior ingestion; system must detect watermark mismatch, mark conflict, and block incremental ingestion until explicit operator action (no automatic reconciliation in v1).
- Large repository history exceeds a configured processing limit; run must fail safely with actionable status (no silent truncation, no partial commit evidence committed).
- Author/committer identity fields are missing/malformed; evidence stores observed values and marks identity as unknown/unresolved rather than fabricating.
- Timestamps have unusual offsets/timezones; raw observed timestamps must be preserved.

## Requirements *(mandatory)*

### Functional Requirements

#### Scope & Boundaries

- **FR-001 (MANDATORY)**: Feature 1 MUST deliver repository registration and Git history ingestion as evidence only (commits, commit metadata, and file-change evidence) needed for future analysis.
- **FR-002 (MANDATORY)**: Feature 1 MUST NOT implement LOC/AST metric computation, lineage classification, ownership attribution, KPI computation, dashboard/reporting features, or automated scheduling.
- **FR-003 (MANDATORY)**: The specification MUST separate requirements (what capability is needed) from architectural/implementation decisions (how it is built). Accepted ADRs may be referenced as constraints but MUST NOT be re-decided here.

#### Repository Registration

- **FR-004 (MANDATORY)**: The system MUST allow registering a repository with a stable repository identity, human-readable name, source reference, and creation/audit metadata. Supported source reference types for v1 are local filesystem path and remote HTTPS URL. For remote HTTPS repositories, canonical identity is the normalized HTTPS URL. For local-only repositories, canonical identity is the normalized absolute local path. A local path MAY be registered as an alias only when explicitly linked to an existing canonical repository record.
- **FR-005 (MANDATORY)**: The system MUST validate required registration inputs and reject invalid registrations with actionable errors, including unsupported source types (e.g., SSH) and malformed local/HTTPS references.
- **FR-006 (MANDATORY)**: The system MUST prevent ambiguous duplicate repository registrations for the same canonical repository identity and provide a clear result. Equivalent HTTPS URLs that normalize to the same canonical identity MUST NOT create duplicate repository records; alias links MUST be unique and auditable.
- **FR-007 (MANDATORY)**: The system MUST store repository registration status, canonical identity, source/alias references, and last-known ingestion metadata (e.g., last successful run, last ingested watermark) for observability.

#### Ingestion Runs

- **FR-008 (MANDATORY)**: The system MUST represent each ingestion attempt as an ingestion run with unique ID, repository identity, trigger type, requested scope, status, start/end timestamps, and actor/context metadata. For v1 default runs, requested scope is the repository default branch/head ref.
- **FR-009 (MANDATORY)**: Ingestion run statuses MUST include at minimum: pending/queued (if asynchronous), running, succeeded, failed, and canceled (where cancellation is supported); transitions MUST be auditable. v1 MAY execute ingestion synchronously, but the run/state model MUST remain compatible with asynchronous execution per ADR-0007 without contract-breaking changes.
- **FR-010 (MANDATORY)**: The system MUST record ingestion run outcomes including counts of commits discovered/ingested/skipped and errors/warnings summary. For synchronous v1 execution, the run record MUST still be created and finalized with auditable timestamps/status.
- **FR-011 (MANDATORY)**: A failed ingestion run MUST NOT corrupt or silently discard previously successful evidence.

#### Commit & Change Evidence Capture

- **FR-012 (MANDATORY)**: For each ingested commit, the system MUST capture commit identity (SHA), parent commit identities, author name/email/timestamp, committer name/email/timestamp, subject/message, and repository association.
- **FR-013 (MANDATORY)**: The system MUST preserve raw observed commit metadata values needed for audit/reproducibility (including original timestamp offset) and record normalization/interpretation fields separately when normalization is applied.
- **FR-014 (MANDATORY)**: For each ingested commit, the system MUST capture file-change evidence including path(s), change type as reported by source evidence, and additions/deletions or binary-change indicators when available.
- **FR-015 (MANDATORY)**: When source evidence reports rename/copy information, the system MUST preserve the reported old/new paths and similarity/copy metadata when available; it MUST NOT fabricate rename/copy certainty.
- **FR-016 (MANDATORY)**: The system MUST preserve merge-commit parent structure and MUST NOT duplicate change evidence because a commit is reachable from multiple refs.
- **FR-017 (MANDATORY)**: Each evidence record MUST be traceable to repository identity, ingestion run, source commit/reference, and capture timestamp (Constitution I).

#### Incremental & Idempotent Behavior

- **FR-018 (MANDATORY)**: The system MUST support incremental ingestion by recording a last-successful ingestion watermark/scope reference per repository (per default-branch/head scope in v1).
- **FR-019 (MANDATORY)**: Subsequent ingestion runs MUST ingest only commits not already captured for the same repository scope, unless an explicit full-reingest is requested.
- **FR-020 (MANDATORY)**: Ingestion MUST be idempotent for identical commit evidence: repeated runs or repeated commit encounters MUST NOT create duplicate commit or file-change records.
- **FR-021 (MANDATORY)**: The system MUST detect history-rewrite/watermark mismatch conditions, record an auditable conflict status/error, and block further incremental ingestion for that repository until explicit operator action is recorded. v1 MUST NOT automatically reconcile rewritten history.

#### Auditability, Security & Reproducibility

- **FR-022 (MANDATORY)**: The system MUST record enough ingestion metadata to reproduce what was queried/ingested (repository source reference, scope/ref, ingestion tool/version identifier, run timestamps, and relevant configuration).
- **FR-023 (MANDATORY)**: Raw source evidence needed for audit/replay (or a deterministic reference to it) MUST be preservable according to approved integration strategy constraints (ADR-0005).
- **FR-024 (MANDATORY)**: The system MUST NOT expose secrets (credentials/tokens/private keys) in logs, error messages, or stored evidence records. For remote HTTPS sources, credentials (if used) MUST be supplied via secure runtime configuration and MUST NOT be persisted in repository registration or evidence records.
- **FR-025 (MANDATORY)**: The system MUST provide safe diagnostic details for failures (category, actionable message, run/repo identifiers) without leaking sensitive source credentials.

#### Operational Constraints

- **FR-026 (MANDATORY)**: The system MUST enforce a documented maximum/safe handling policy for large ingestion requests (or explicitly mark unsupported) and fail safely with actionable status when limits are exceeded. v1 MUST NOT silently truncate history and MUST NOT commit partial commit/file-change evidence on limit failure; resumable/chunked ingestion is deferred.
- **FR-027 (MANDATORY)**: The system MUST allow operators to determine ingestion health/status for a repository (last run, status, last success, last error summary).

### Key Entities *(include if feature involves data)*

- **Repository Registration**: Declared repository to analyze; attributes include stable ID, canonical identity, name, primary source reference, optional alias references (linked/auditable), registration metadata, status, and last ingestion watermark/summary.
- **Ingestion Run**: One ingestion attempt for a repository; attributes include run ID, repository ID, trigger/context, scope, status, timestamps, counts, and error/audit metadata.
- **Commit Evidence**: Observed commit record; attributes include repository ID, commit SHA, parent SHAs, author/committer identity fields, timestamps, message, and source/audit references.
- **File Change Evidence**: Observed per-commit change record; attributes include repository ID, commit SHA, path(s), change type, additions/deletions/binary indicators, rename/copy metadata, and source/audit references.
- **Ingestion Watermark**: Last successfully ingested position/scope marker for incremental ingestion; attributes include repository ID, ref/scope, commit SHA/cursor, updated timestamp, and run ID.
- **Author Identity Observation**: Raw observed author/committer identity from a commit (name/email); used as evidence input for future identity resolution (no resolution/ownership logic in Feature 1).

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: A maintainer can register a repository and trigger an ingestion run using documented workflow/entry points in under 10 minutes on a supported environment.
- **SC-002**: 100% of ingested commits store required metadata fields (SHA, parents, author/committer fields, timestamps, message, repository/run linkage).
- **SC-003**: 100% of ingested file changes are traceable to a commit, repository, and ingestion run.
- **SC-004**: Re-running ingestion on an unchanged repository produces 0 duplicate commit/file-change evidence records.
- **SC-005**: Incremental ingestion on a repository with N new commits ingests only those N new commits and advances the watermark exactly once on success.
- **SC-006**: 100% of failed ingestion runs expose actionable, non-sensitive diagnostics and preserve prior successful evidence.
- **SC-007**: A reviewer can trace any stored commit/change evidence record to its source repository and ingestion run metadata in under 5 minutes.

## Assumptions

- Feature 0 foundations are in place (ADR-0001 boundaries, ADR-0004 PostgreSQL, ADR-0005 Git CLI adapter, ADR-0007 background processing strategy, ADR-0008 Docker/Compose baseline).
- Initial ingestion scope is a single declared repository source per registration; organization-wide discovery/sync is out of scope.
- The default ingestion scope for the first implementation increment is the repository default branch/head ref only. Custom scope selection (all refs/tags/specific ref) is deferred.
- Supported repository source types for v1 are local filesystem path and remote HTTPS URL. SSH is out of scope for v1.
- Remote repository authentication/credential management (HTTPS only) is limited to mechanisms supported by the approved Git adapter and secure environment configuration; secrets are never persisted as evidence.
- Full history rewrite handling is detected, surfaced as conflict, and blocks incremental ingestion until explicit operator action; automated reconciliation is deferred.
- "Diff/changes" means Git-reported change metadata (paths/status/numstat/rename-copy metadata) sufficient as evidence; semantic code parsing is out of scope.
- v1 ingestion may run synchronously (no worker runtime required) but must preserve async-compatible run records for ADR-0007.

## Dependencies

- ADR-0001 Modular Monolith / DDD boundaries (ingestion context owns ingestion rules).
- ADR-0004 PostgreSQL as evidence/metrics store (persistence target for evidence records).
- ADR-0005 Git CLI adapter behind port (source of Git evidence; raw output preservation).
- ADR-0007 Background processing strategy (future async execution model; Feature 1 may run synchronously but must not block async adoption).
- ADR-0008 Docker/Compose baseline and Feature 0 runbooks/scripts.

## Risks

- **History rewrite risk**: force-push/rebase can invalidate watermarks and historical assumptions; mitigation: detect mismatch, mark conflict, require explicit operator action.
- **Large repository risk**: memory/time/storage blowups on big histories; mitigation: incremental ingestion, limits, safe failure, and follow-up performance validation.
- **Identity ambiguity risk**: same person may use multiple emails/names; mitigation: store raw observations only, defer resolution.
- **Rename/copy inference risk**: Git rename/copy detection is heuristic; mitigation: preserve reported metadata/confidence inputs, never claim certainty.
- **Credential leakage risk**: source URLs/tokens may appear in logs/errors; mitigation: redaction/safe diagnostics policy.
- **Duplicate-ingestion race risk**: concurrent runs can create duplicates or conflicting watermarks; mitigation: idempotency constraints and run/lock policy (decision deferred to plan/ADR).

## Unresolved Questions

- **UQ-001 (resolved 2026-12-12)**: Supported v1 source forms are local filesystem path and remote HTTPS URL. SSH is out of scope for v1.
- **UQ-002 (resolved 2026-12-12)**: Canonical identity is normalized remote HTTPS URL; local path may be registered only as an alias linked to an existing canonical repository. Local-only repositories use normalized absolute local path identity.
- **UQ-003 (resolved 2026-12-12)**: Default v1 ingestion scope is default branch/head only. All-refs/tags and custom-scope selection are deferred.
- **UQ-004 (resolved 2026-12-12)**: Enforce limits and fail safely with actionable status; no silent truncation/partial commit evidence; resumable/chunked ingestion deferred (exact numeric limits set in planning/operations).
- **UQ-005 (resolved 2026-12-12)**: Detect mismatch, mark conflict, block incremental ingestion until explicit operator action; no automatic reconciliation in v1.
- **UQ-006 (resolved 2026-12-12)**: v1 ingestion executes synchronously; ingestion-run model must remain async-compatible for future ADR-0007 background execution.

## Acceptance Criteria (Feature 1)

- **AC-001**: Repository registration accepts valid inputs, rejects invalid inputs with actionable errors, prevents ambiguous duplicates, and resolves equivalent HTTPS URLs/local aliases to one canonical repository identity.
- **AC-002**: Triggering ingestion creates an ingestion-run record with auditable status transitions and outcome metadata.
- **AC-003**: Ingested commits include required metadata and are traceable to repository and ingestion run.
- **AC-004**: Ingested file-change evidence includes path/change metadata and preserves rename/copy information when reported.
- **AC-005**: Re-running ingestion is idempotent (no duplicate commit/change evidence) and supports incremental updates.
- **AC-006**: History rewrite/watermark mismatch is detected, reported as an auditable conflict, and blocks incremental ingestion until explicit operator action (no silent corruption).
- **AC-007**: Failed runs preserve prior evidence and expose safe, actionable diagnostics without secrets.
- **AC-008**: No LOC/AST/lineage/ownership/KPI/reporting business feature is implemented as part of Feature 1.
