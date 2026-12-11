# ADR-0005: Git Integration Strategy

- **ID**: ADR-0005
- **Title**: Git Integration Strategy
- **Status**: Proposed
- **Date**: 2026-12-11
- **Deciders**: Mohamed Chehimi (sole maintainer; pending review)

## Context

CodeGenome requires evidence-grade Git history access for future ingestion, lineage, ownership, and churn analysis. Feature 0 validates capability only (no ingestion business feature). Constraints: evidence fidelity, reproducibility/determinism, DDD boundary isolation, Docker/CI operability, security-safe execution, and no host toolchain requirement.

INV-004 evaluated three candidates with Docker-only PoCs against a deterministic fixture repository covering commit metadata, rename/move, binary/empty files, merge commit parents, and blame:
- Git CLI (pinned `alpine/git:2.47.2`)
- libgit2 via pygit2 (`pygit2 1.16.0`, `libgit2 1.8.1`)
- Gitonomy/Gitlib (PHP wrapper over Git CLI)

## Decision

**Proposed (not approved):** Use a **pinned Git CLI executed as a subprocess behind a dedicated infrastructure adapter/application port** as the initial Git integration mechanism.

The adapter will expose application-level operations (repository inspection, commit enumeration/metadata, diff/numstat, rename/copy detection, blame capability, repository validation) and return normalized application DTOs/records. Raw command outputs/metadata needed for audit/replay must be preservable. Domain logic must not depend on process APIs, CLI strings, or library-specific objects.

## Alternatives Considered

- **libgit2 (pygit2 binding):** capable for core commit/diff/rename/merge inspection but adds native build/binding complexity and PHP-backend ecosystem risk; PoC had a blame indexing script error requiring follow-up.
- **Gitonomy/Gitlib (PHP):** convenient PHP API but is a Git CLI wrapper (version drift observed: container git 2.56.1 during run), showed timezone-offset normalization in observed output and an empty-file API error; abstraction may hide Git semantics.
- **Additional candidates:** none.

## Consequences

### Positive
- Highest evidence fidelity/control in PoC (metadata/timezones, numstat, rename detection, merge semantics, blame, deterministic output).
- Operationally simple and transparent; easy to pin Git version in Docker/CI.
- Clear DDD adapter boundary and auditable raw evidence capture.

### Negative / Tradeoffs
- Requires disciplined command selection/parsing and normalization.
- Subprocess/timeout/resource/error handling must be designed safely.
- Rename/copy remain similarity inferences; merge diff semantics require explicit flags.

### Follow-up
- Define canonical Git command set/options and normalized DTO schema in a later ingestion ADR/spec.
- Implement safe subprocess policy (arg-array only, no shell, timeouts, no hooks, path isolation).
- Record Git version/config and preserve raw evidence for audit/replay.
- Reassess libgit2 only with performance evidence if CLI becomes insufficient.
- Re-review evidence and explicitly approve/reject this ADR (do not mark Accepted silently).

## References

- Investigation: `investigations/INV-004-git-integration.md`
- PoC: `investigations/poc/inv-004-git-integration/`
- Spec: `specs/001-project-foundation/spec.md`
- Constitution: `.specify/memory/constitution.md`
- Roadmap: `roadmap.md`

## Supersession

- **Supersedes**: -
- **Superseded by**: -
