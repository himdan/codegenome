# Development Principles

**ID**: gov-principles  
**Type**: conventions  
**Status**: Draft (pending maintainer-group approval)  
**Owner**: Maintainer group  
**References**: `.specify/memory/constitution.md`, `roadmap.md`, `specs/001-project-foundation/spec.md`

## Purpose

Apply the constitution's non-negotiable principles to day-to-day development.

## Principles (operational)

1. **Evidence before claims** (Constitution I, VI)
   - Do not claim a metric/result without observable evidence and traceable inputs.
   - Missing evidence is `unknown`/`incomplete`, never zero.

2. **Reproducible by default** (Constitution II, IX)
   - Use documented commands, pinned versions, and deterministic workflows.
   - Record versions/config/snapshots for results.

3. **Lineage/provenance first** (Constitution III)
   - Moves/renames/extractions/splits/merges/copies must not be misclassified as new code by default.
   - Ambiguity is explicit.

4. **Preserve raw signals** (Constitution IV)
   - Keep raw LOC and AST values independent; hybrid is derived and configurable.

5. **Fair attribution** (Constitution V, X)
   - Distinguish original author vs active maintainer.
   - No opaque individual ranking/composite productivity score.

6. **Traceable decisions** (Constitution VI, VII)
   - Specs define outcomes; ADRs capture significant decisions/rationale.
   - Domain logic isolated from infrastructure.

7. **Tests and validation gate change** (Constitution VIII)
   - Changes affecting behavior require automated tests/checks.
   - CI required gates block merge.

8. **Historical integrity** (Constitution IX)
   - No silent mutation of historical results; recalculations are versioned.

## Day-to-day application

- Before coding: confirm spec/ADR/governance impact.
- During work: keep changes small, traceable, and documented.
- Before merge: run local quality gates; update docs/ADR/glossary when required.
- For foundation work: no business ingestion/metric implementation (Feature 0 scope).
