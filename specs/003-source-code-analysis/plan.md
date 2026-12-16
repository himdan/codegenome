# Implementation Plan: Source Code Analysis

**Branch**: `003-source-code-analysis` | **Date**: 2026-12-13 | **Spec**: [spec.md](spec.md)
**Input**: Feature specification from `/specs/003-source-code-analysis/spec.md`

## Summary

Deliver Feature 2 as an evidence-based analysis slice on top of Feature 1 ingestion evidence. For a registered repository at an ingested commit, classify language, measure exact LOC, parse supported files with tree-sitter into structural entities and versioned structural complexity, detect generated/vendored files and formatting-only changes, and isolate per-file failures. v1 runs synchronously through the existing Docker operator console but keeps async-compatible run/profile/watermark records per ADR-0007.

Analysis is change-scoped and content-addressed: unchanged file content reuses its previous analysis under the same analysis profile. Parser versions, grammar versions, registry/config and complexity/formatting definitions are fingerprinted into an immutable **analysis profile**; any change requires an explicit `--reanalyze` and creates a new versioned evidence set while prior evidence stays queryable. Snapshot content is read directly from the existing Git cache (`ls-tree` + `cat-file`) per commit, so no second repository copy or persisted snapshot store is introduced. No lineage, ownership, contribution classification, KPI, or reporting behavior is included.

## Technical Context

**Language/Version**: PHP 8.3+ (Symfony control plane, ADR-0003) for the application; Python 3.12+ parser worker inside the same Docker image; Docker-only toolchain/runtime.

**Primary Dependencies**: Existing Symfony Console/DI/Process and Doctrine DBAL/Migrations; pinned maintained tree-sitter Python packages (`tree-sitter==0.27.0`, `tree-sitter-python==0.25.0`, `tree-sitter-php==0.25.2`, `tree-sitter-javascript==0.25.0`, `tree-sitter-typescript==0.23.2`). No new PHP package and no new external service.

**Storage**: PostgreSQL 16 for analysis profiles, runs, commit summaries, file analyses, structural entities, per-change formatting assessments, and analysis watermarks. Deterministic parser output artifacts are written to `backend/var/analysis-runs/<runId>/` and referenced from the run.

**Testing**: PHPUnit integration/unit tests, PHPStan level 8, PHP-CS-Fixer, plus a small Python `unittest` suite for parser CLI helpers; all executed in Docker.

**Target Platform**: Linux / Docker Compose dev and CI environment (ADR-0008).

**Project Type**: backend modular monolith with DDD module boundaries (ADR-0001); new `Analysis` bounded context beside `Ingestion`.

**Performance Goals**: Analyze a representative 1,000-file mixed-language fixture within the default 300-second runtime budget, or fail safely at the configured limit. Batch parsing per run and content-addressed reuse keep work proportional to new file content.

**Constraints**: Docker-only; no host PHP/Python/DB tooling. Change-scoped analysis; no full-snapshot storage. Safe limits on analyzed files, file size, and runtime with no partial measurements committed on limit failure. Parser/grammar/runtime versions pinned and recorded. Evidence types mandatory; missing evidence never becomes zero. No secrets in output or persisted diagnostics. No async worker, API, UI, scheduler, lineage, ownership, classification, KPI, or reporting.

**Scale/Scope**: v1 single repository commit snapshot per run; default branch/head only; up to 5,000 analyzed files per run, 1 MiB per file, 300 seconds runtime by default; history depth bounded by the ingestion watermark and commit limit.

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

| Principle | Gate | Status | Notes |
|---|---|---|---|
| I. Evidence-Based | Every measurement/assessment stores evidence inputs and an explicit evidence type; unmeasurable inputs are unknown, never zero | PASS | File analyses link repository, path, blob, commit, run, profile; LOC exactness and commit completeness are explicit (FR-003/FR-010/FR-011/FR-021/FR-022). |
| II. Reproducibility | Deterministic outputs for same content, profile, parser versions; versions/config captured | PASS | Immutable analysis profile fingerprints registry, grammar, parser runtime, complexity/formatting rules; canonical JSON fingerprints and golden fixtures (FR-004/FR-006/FR-020/FR-029, SC-003). |
| III. Lineage/Provenance | No lineage classification; stable file/entity evidence for the later lineage engine | PASS (scope-limited) | Structural entities carry qualified names, positions, and parent links; no cross-commit matching is performed (FR-015/FR-016). |
| IV. Hybrid LOC+AST | Raw LOC and AST-derived structural evidence stored separately; no fabricated AST values | PASS | LOC and entity/complexity evidence are independent; unsupported or failed parses are explicitly unknown, not LOC-only guesses (FR-009/FR-017/FR-019). |
| V. Ownership | No attribution or ownership logic | PASS (N/A) | Author evidence remains in Feature 1; Feature 2 does not read or derive ownership. |
| VI. Explainability/Audit | Every result traces to evidence, rules, profile, and run; records immutable | PASS | Immutable runs/profiles/file analyses; status command exposes counts, versions, failures, and drill-down (FR-002/FR-003/FR-020/FR-024/FR-028/FR-029). |
| VII. DDD Boundaries | Analysis domain isolated behind ports; no parser or Git leakage | PASS | `SourceParserPort`, `RepositoryEvidencePort`, `AnalysisStorePort`; Python tree-sitter and Git adapters live in infrastructure. |
| VIII. Tests/Quality | Automated tests for formulas, detection rules, failures, and end-to-end flows | PASS (plan) | Golden fixtures per language, parser determinism, formatting/generated rules, failure isolation, limits, idempotency, version guard (SC-001..SC-012). |
| IX. Historical Consistency | Prior evidence preserved; re-analysis versioned; no silent rewrites | PASS | Profile-scoped evidence, immutable prior sets, explicit version-change guard, input snapshot/tree fingerprint (FR-006/FR-026/FR-027/FR-028, SC-012). |
| X. Ethical Use / Simplicity | No individual scoring or composite productivity output; minimal v1 runtime | PASS | No ownership/contribution metrics; one parser process family in the existing image; no new service, queue, API, or UI. |

**Post-design re-check**: PASS. No constitution violations and no complexity justification required.

## Project Structure

### Documentation (this feature)

```text
specs/003-source-code-analysis/
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── contracts/
│   ├── analysis-run-contract.md
│   ├── analysis-status-contract.md
│   └── parser-port-contract.md
└── tasks.md             # created by /speckit.tasks (not this command)
```

### Source Code (repository root)

```text
backend/
├── config/
│   ├── analysis/
│   │   └── profile.json              # language registry, generated rules, complexity/LOC definitions
│   └── packages/
│       └── analysis.yaml             # limits, profile path, parser paths
├── docker/php/
│   └── Dockerfile                    # adds pinned Python runtime/venv
├── parser/
│   ├── codegenome_parser/
│   │   ├── __init__.py
│   │   ├── cli.py                    # JSONL batch protocol
│   │   ├── languages.py              # grammar loading, entity/branch mappings
│   │   └── measurement.py            # LOC, entities, complexity, fingerprints
│   ├── tests/
│   │   └── test_measurement.py       # unittest; deterministic parser helpers
│   └── requirements.txt              # pinned tree-sitter packages (hash-checked install)
├── migrations/
│   └── Version202612130003CreateAnalysisSchema.php
├── src/
│   └── Analysis/
│       ├── Domain/
│       │   ├── Model/                # AnalysisRun, AnalysisProfile, FileAnalysis, StructuralEntity, AnalysisCommit, AnalysisWatermark
│       │   ├── Value/                # evidence types, analysis status, LOC exactness, generated/formatting labels, profile fingerprint
│       │   ├── Service/              # LOC classification, generated detection, formatting comparison, complexity, profile fingerprint
│       │   └── Port/                 # SourceParserPort, RepositoryEvidencePort, AnalysisStorePort
│       ├── Application/
│       │   ├── Command/              # AnalyzeRepository, ShowAnalysisStatus
│       │   ├── Handler/              # use-case orchestration
│       │   └── DTO/                  # parser DTOs, run/status results
│       └── Infrastructure/
│           ├── Parser/               # PythonTreeSitterAdapter, parser process/JSONL handling
│           ├── Ingestion/            # RepositoryEvidenceAdapter (uses ingestion public ports)
│           ├── Persistence/          # Doctrine analysis stores, raw parser artifact writer
│           └── Console/              # app:analysis:run, app:analysis:status
├── src/Ingestion/
│   ├── Domain/Port/GitSnapshotPort.php          # public tree/blob reads over the existing Git cache
│   └── Infrastructure/Git/GitCliAdapter.php     # implements GitSnapshotPort
└── tests/
    ├── Unit/Analysis/
    │   ├── LocClassifierTest.php
    │   ├── GeneratedCodeDetectorTest.php
    │   ├── FormattingChangeClassifierTest.php
    │   ├── StructuralComplexityTest.php
    │   └── AnalysisProfileFingerprintTest.php
    └── Integration/Analysis/
        ├── AnalysisTestCase.php
        ├── FixtureAnalysisRepositoryFactory.php
        ├── GoldenLanguageLocTest.php
        ├── EntityExtractionTest.php
        ├── DetectionAndIncrementalTest.php
        ├── AnalysisFailureAndLimitTest.php
        └── ParserContractTest.php

scripts/
└── verify.sh                          # adds parser self-test to the gate
```

**Structure Decision**: Add a new `Analysis` bounded context beside `Ingestion` in the existing Symfony backend. Analysis reads repository/commit evidence and snapshot content through explicit ports implemented by ingestion infrastructure; it never reaches into ingestion tables or Git commands directly. The parser is a pinned Python CLI behind `SourceParserPort` in the same Docker image, avoiding a new service while keeping tree-sitter out of domain code. No frontend, worker, queue, or API is added.

## Complexity Tracking

No constitution violations or unjustified complexity. Change-scoped analysis plus content-addressed file evidence is the smallest design that satisfies reproducibility, incremental re-runs, and immutable versioned re-analysis.
