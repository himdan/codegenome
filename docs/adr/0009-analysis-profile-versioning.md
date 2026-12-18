# ADR-0009: Analysis Profile Versioning and Parser Runtime Pinning

- **ID**: ADR-0009
- **Title**: Analysis Profile Versioning and Parser Runtime Pinning
- **Status**: Accepted
- **Date**: 2026-12-17
- **Deciders**: Mohamed Chehimi (sole maintainer; recorded consensus, 2026-12-17)

## Context

ADR-0006 accepted tree-sitter behind a language-aware parser port and listed
follow-ups: replace the deprecated `tree-sitter-languages` bundle with pinned
artifacts, define a normalized entity/evidence schema and parser error policy,
and register language/grammar versions. Feature 2 (`003-source-code-analysis`)
implements language/LOC measurement, structural entities, formatting-only and
generated detection, and incremental re-analysis. Those measurements are only
reproducible/auditable (constitution II/IX) if the exact runtime, grammar, and
rule versions are recorded with the evidence, and if a version change cannot
silently mix into an existing evidence set.

## Decision

**Accepted:**

1. Install a dedicated Python virtual environment in the PHP runtime image
   (`backend/docker/php/Dockerfile`) with pinned PyPI wheels listed in
   `backend/parser/requirements.txt`: `tree-sitter==0.27.0`,
   `tree-sitter-python==0.25.0`, `tree-sitter-php==0.25.2`,
   `tree-sitter-javascript==0.25.0`, `tree-sitter-typescript==0.23.2`.
   The deprecated `tree-sitter-languages` bundle is not used.
2. Expose the parser as a JSONL batch CLI
   (`backend/parser/codegenome_parser/cli.py`) invoked by
   `App\Analysis\Infrastructure\Parser\PythonTreeSitterAdapter` behind
   `App\Analysis\Domain\Port\SourceParserPort`. The PHP side sends bounded
   batches of base64-encoded content, receives one ordered result per line,
   summarizes/sanitizes stderr, and maps results into parser-agnostic DTOs.
   Domain code never imports tree-sitter types or Python details.
3. Canonicalize the analysis profile into a SHA-256 fingerprint
   (`AnalysisProfileFingerprint`) over the registry profile plus parser runtime
   version, grammar package versions, complexity/formatting/generated/LOC rule
   versions, and language list. The fingerprint and full payload are persisted
   on `analysis_profile` and referenced by every run and file analysis.
4. Treat evidence as immutable per profile: a changed profile fingerprint
   without explicit `--reanalyze` fails `profile_mismatch` and persists no
   evidence. With `--reanalyze`, a new evidence set is created over the full
   ingested range; prior evidence remains queryable by `--profile`, and default
   reads use the latest complete set for the profile in use.

## Alternatives Considered

- **Deprecated `tree-sitter-languages` bundle:** simpler single dependency, but
  unmaintained and rejected by ADR-0006's own follow-up.
- **In-process PHP parser (nikic/PHP-Parser):** PHP-only and cannot satisfy the
  polyglot grammar set; rejected again for Feature 2.
- **Silently re-analyze on profile change:** fewer commands, but would mix
  measurements produced under different grammar/rule versions in one evidence
  set and break reproducibility; rejected.
- **Overwrite prior evidence on re-analysis:** simpler storage, but destroys
  the audit trail required by constitution I/II/IX; rejected.

## Consequences

### Positive
- Resolves the ADR-0006 grammar-packaging and version-registry follow-ups with
  maintained, individually pinned grammar wheels.
- Every measurement is attributable to an exact profile fingerprint; replay is
  deterministic from repository state plus profile.
- Version changes are explicit and auditable; prior evidence is never lost.
- Parser substitution remains possible without domain changes (port boundary).

### Negative / Tradeoffs
- The PHP image now carries a Python runtime and venv, increasing image size.
- Cross-process JSONL batching adds serialization and timeout handling.
- Re-analysis over the full range is more expensive than in-place updates; it
  is opt-in by design.

### Follow-up
- Benchmark parse throughput/memory on a 1,000-file mixed-language fixture
  before production ingestion (see quickstart validation record).
- Scheduled/background re-analysis on profile drift is decided in ADR-0010;
  Feature 2 itself keeps re-analysis operator-triggered.
- Revisit grammar pins when tree-sitter 1.0 stabilizes, via a new ADR.

## References

- Spec: `specs/003-source-code-analysis/spec.md`
- Plan: `specs/003-source-code-analysis/plan.md`
- Research: `specs/003-source-code-analysis/research.md` (R-002, R-008, R-011, R-016)
- Data model: `specs/003-source-code-analysis/data-model.md`
- Related ADRs: `docs/adr/0006-parsing-ast-strategy.md`, `docs/adr/0003-backend-technology.md`
- Constitution: `.specify/memory/constitution.md`

## Supersession

- **Supersedes**: -
- **Superseded by**: -
