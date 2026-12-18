# Implementation Plan: Code Lineage Engine

**Branch**: `005-code-lineage` | **Date**: 2026-12-18 | **Spec**: [spec.md](spec.md)
**Input**: Feature specification from `/specs/005-code-lineage/spec.md`

## Summary

Deliver Feature 3 as a new `Lineage` bounded context that gives named code entities a stable identity across analyzed commits and links them with explicit lineage events and confidence. Lineage is computed by a separate explicit `app:lineage:run <repository>` command after analysis; it does not modify Feature 2 measurements or Feature 4 scheduling, and it stays outside the 300 s analysis budget.

Entity identity is scoped to `(repository_id, analysis_profile_id)` and assigned once, then carried forward by deterministic matching. Matching uses exact signals only — a derived per-entity structural fingerprint, qualified name, file path and position — with fixed, versioned confidence weights. Ambiguous or unsupported matches are recorded as `ambiguous` / `unknown`, never silently resolved. No ownership, contribution, KPI or reporting behavior is added.

## Technical Context

**Language/Version**: PHP 8.3+ (Symfony control plane, ADR-0003), Docker-only toolchain/runtime.

**Primary Dependencies**: Existing Symfony Console/DI and Doctrine DBAL/Migrations. No new Composer package, no new parser dependency, no new external service.

**Storage**: PostgreSQL 16. New `lineage_entity` (identity registry) and `lineage_event` (event + confidence + evidence + candidates) tables, plus a `lineage_run` record for replayability and a `lineage_watermark` to bound work to newly analyzed commits. All evidence is read from existing Feature 2 tables (`structural_entity`, `file_analysis`, `analysis_commit_file`, `analysis_profile`).

**Testing**: PHPUnit unit + integration tests in Docker; PHPStan level 8; PHP-CS-Fixer; golden fixtures for move, rename, extract, split, merge, copy and ambiguous cases; determinism (replay) assertion; cross-profile isolation assertion.

**Target Platform**: Linux / Docker Compose dev and CI (ADR-0008).

**Project Type**: backend modular monolith with DDD module boundaries (ADR-0001); new `Lineage` bounded context beside `Analysis` and `Ingestion`.

**Performance Goals**: Resolve lineage for a 1,000-entity commit range incrementally (only commits after the lineage watermark) without re-reading the full history.

**Constraints**: Docker-only; no host PHP/DB tooling. No change to Feature 2 results or Feature 4 behavior. Stable identity isolated by profile. Evidence type and confidence mandatory on every link. Missing/parse-failed evidence never becomes a confident link. Deterministic output for the same inputs, profile and rule version. No ownership/contribution/KPI/reporting. Sanitized diagnostics.

**Scale/Scope**: v1 consecutive-commit ranges per repository and profile; named functions, methods and classes only; bounded by the existing analysis commit range and the lineage watermark.

**Key design note — entity fingerprint**: Feature 2 stores `ast_fingerprint` / `structural_fingerprint` at file level only; there is no per-entity fingerprint. Lineage derives a deterministic per-entity fingerprint in PHP from stored evidence: entity `kind`, complexity fields (`branch_points`, `max_nesting_depth`, `complexity_value`), and the containing file's `structural_fingerprint`, explicitly excluding name, path and line/column so a move or rename does not change it.

- `shortcut: derived fingerprint omits node-level AST text, so two structurally identical bodies in different files can collide; disambiguate with qualified name + path + position and upgrade to parser-emitted per-entity fingerprints if rename fixtures show false matches.`

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

| Principle | Gate | Status | Notes |
|---|---|---|---|
| I. Evidence-Based | Every link stores evidence inputs and an explicit evidence type; missing evidence is unknown, never zero | PASS | Lineage events carry `evidence_type`, source/target entity ids, commits, paths, fingerprints and profile; unmatched entities are `unknown`/`pending` (FR-005/FR-007/FR-008). |
| II. Reproducibility | Deterministic results for same inputs, profile and rule version | PASS | Fixed exact-signal matching and versioned weights; `lineage_run` records rule version and inputs; replay assertion SC-003. |
| III. Lineage/Provenance | Stable identity; distinct event types; explicit ambiguity; confidence recorded | PASS | Core of this feature (FR-001/FR-003/FR-004/FR-005/FR-006); all 9 event types modeled. |
| IV. Hybrid LOC+AST | No fabricated AST values; AST evidence kept separate from LOC | PASS | Lineage reads structural entities and fingerprints only; it never writes or reinterprets LOC. |
| V. Ownership | No attribution or ownership logic | PASS (N/A) | No author data read; ownership is a later feature. |
| VI. Explainability/Audit | Results trace to evidence, rules, profile and run | PASS | Events trace to source/target entities, commits, paths, fingerprints, profile, rule version and run; status command exposes them (FR-008/FR-011). |
| VII. DDD Boundaries | Domain isolated behind ports; no cross-module leakage | PASS | New `Lineage` context with `LineageEvidencePort` (reads Analysis via its public store port) and `LineageStorePort`; no direct table access from domain. |
| VIII. Tests/Quality | Automated tests for all event types, determinism and failure handling | PASS (plan) | Golden fixtures per event type plus conflict, cross-profile and replay tests (SC-001..SC-007). |
| IX. Historical Consistency | Prior evidence preserved; no silent rewrites | PASS | Identity and events are immutable append-only records scoped by profile; no Feature 2 evidence is mutated. |
| X. Ethical Use/Simplicity | No individual scoring or composite productivity output; minimal runtime | PASS | No person-level output; one explicit command, one small rule engine, no new service/API/UI. |

**Post-design re-check**: PASS. No constitution violations and no complexity justification beyond the documented fingerprint shortcut.

## Project Structure

### Documentation (this feature)

```text
specs/005-code-lineage/
├── spec.md
├── plan.md
├── quickstart.md
└── tasks.md
```

### Source Code (repository root)

```text
backend/
├── migrations/
│   └── Version202612180005CreateLineageSchema.php   # lineage_entity, lineage_event, lineage_run, lineage_watermark
├── src/Lineage/
│   ├── Domain/
│   │   ├── Model/                # LineageEntity, LineageEvent, LineageRun, LineageWatermark
│   │   ├── Value/                # LineageEventType, EvidenceType, LineageRuleVersion
│   │   ├── Service/              # DeterministicLineageResolver (signals, weights, thresholds, ambiguity)
│   │   └── Port/                 # LineageEvidencePort, LineageStorePort
│   ├── Application/
│   │   ├── Command/              # RunLineage, ShowLineageStatus
│   │   ├── Handler/              # RunLineageHandler, ShowLineageStatusHandler
│   │   └── DTO/                  # EntityObservation, LineageMatch, LineageResult
│   └── Infrastructure/
│       ├── Persistence/          # DoctrineLineageStore (implements LineageStorePort)
│       ├── Analysis/             # AnalysisEvidenceAdapter (reads Feature 2 via AnalysisStorePort/DBAL read queries)
│       └── Console/              # app:lineage:run, app:lineage:status
├── config/
│   ├── packages/lineage.yaml     # weights, thresholds, rule version
│   └── services.yaml             # port bindings and arguments
└── tests/
    ├── Unit/Lineage/
    │   └── DeterministicLineageResolverTest.php
    └── Integration/Lineage/
        ├── LineageTestCase.php
        ├── FixtureLineageRepositoryFactory.php
        ├── EntityIdentityTest.php          # stable identity, determinism, profile isolation
        ├── RefactorLineageTest.php         # move, rename, extract, split, merge, copy
        └── AmbiguityAndFailureTest.php     # ambiguity, unlinked/unknown, incomplete ranges
docs/adr/
└── 0011-code-lineage-identity.md          # profile-scoped identity + derived fingerprint shortcut
docs/glossary.md                            # lineage entity, lineage event, confidence, ambiguity
docs/runbooks/local-development.md         # lineage commands and config
```

**Structure Decision**: Add a new `Lineage` bounded context beside `Analysis` and `Ingestion`. It reads Feature 2 evidence through an adapter that uses the existing `AnalysisStorePort` plus read-only DBAL queries for commit-level joins; it never writes Analysis tables. The resolver is a small deterministic PHP service configured with versioned weights/thresholds. No frontend, worker, queue or API is added; the sole entry points are two Symfony console commands.

## Complexity Tracking

No constitution violations. The derived per-entity fingerprint is the smallest design that gives deterministic, auditable matching without changing the Feature 2 parser or measurement tables; its collision limit is documented above and covered by the disambiguation signals.
