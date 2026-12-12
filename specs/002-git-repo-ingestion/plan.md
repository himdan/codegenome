# Implementation Plan: Git Repository Ingestion

**Branch**: `002-git-repo-ingestion` | **Date**: 2026-12-12 | **Spec**: [spec.md](spec.md)
**Input**: Feature specification from `/specs/002-git-repo-ingestion/spec.md`

## Summary

Deliver Feature 1 as an ingestion foundation slice: register a Git repository (local path or remote HTTPS) with canonical identity, trigger an ingestion run, and capture commit/file-change evidence in PostgreSQL with auditable run records. v1 runs synchronously (CLI/command entry point) but keeps an async-compatible run state model per ADR-0007. Git evidence is obtained through a Git CLI adapter port (ADR-0005); no parsing/LOC/AST/lineage/ownership/KPI/reporting logic is included.

## Technical Context

**Language/Version**: PHP 8.x (Symfony control plane, ADR-0003) for application implementation; Docker-only toolchain/runtime. Python 3 analysis worker is a PoC-only precedent (INV-006), not the Feature 1 ingestion runtime.  
**Primary Dependencies**: Symfony Console/Http/DependencyInjection (to be confirmed at implementation scaffold), Doctrine DBAL/ORM + Doctrine Migrations (preferred per ADR-0004 follow-up), Git CLI `git` (pinned image/binary per ADR-0005). No new external service required.  
**Storage**: PostgreSQL 16.4+ (ADR-0004) for repository registrations, ingestion runs, commit evidence, file-change evidence, watermarks/conflicts, audit metadata. Raw Git output preserved as file artifacts referenced by evidence records when needed (ADR-0005).  
**Testing**: PHPUnit + PHPStan (ADR-0003) for application code once scaffolded; Docker-only execution. Foundation docs checks remain via `scripts/test.sh`/`scripts/check-foundation-docs.sh`.  
**Target Platform**: Linux/Docker Compose-capable dev/CI environment (ADR-0008).  
**Project Type**: backend modular monolith (single Symfony application, DDD module boundaries per ADR-0001).  
**Performance Goals**: Correct, auditable, idempotent ingestion for small-to-medium repos in v1; incremental re-run ingests only new commits (SC-004/SC-005). No throughput SLO beyond safe completion/failure.  
**Constraints**: Docker-only commands; no host PHP/Composer/DB CLIs required. No business metrics/lineage/ownership/KPI. No secrets persisted/logged. Fail safely on limit exceeded or history rewrite conflict. No unjustified runtime services; Feature 1 justifies a minimal `compose.yaml` for PostgreSQL + PHP app runtime required to execute ingestion (ADR-0004/ADR-0008), with no extra services.  
**Scale/Scope**: v1 single-repository registration/ingestion; default-branch/head scope only; synchronous execution; exact size/time limits defined in implementation config and documented (default conservative limit, fail-safe).

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

| Principle | Gate | Status | Notes |
|---|---|---|---|
| I. Evidence-Based | Evidence records store source refs, run IDs, raw metadata; incomplete/unknown states explicit | PASS | Commit/file-change evidence entities include source/audit fields; no fabricated values (FR-013/FR-015/FR-017). |
| II. Reproducibility | Deterministic ingestion for same repo state/config; versioned inputs captured | PASS | Run records store repo ref/scope, git version, config/limit policy, timestamps; idempotent keys prevent duplicates (FR-020/FR-022). |
| III. Lineage/Provenance | Preserve commit parentage and rename/copy metadata as reported | PASS (scope-limited) | Feature captures evidence only; no lineage classification. Parent SHAs and reported rename/copy metadata preserved (FR-012/FR-014/FR-015). |
| IV. Hybrid LOC+AST | N/A for Feature 1 (no metric computation) | PASS (N/A) | Explicitly out of scope (FR-002). |
| V. Ownership | Store raw author/committer observations; no attribution scoring | PASS (scope-limited) | Raw identity observations preserved; no resolution/ownership logic (FR-012, entity note). |
| VI. Explainability/Audit | Immutable run/evidence audit trail; traceable drill-down | PASS | IngestionRun + evidence records immutable/auditable; diagnostics without secrets (FR-008..FR-011/FR-017/FR-025). |
| VII. DDD Boundaries | Ingestion domain isolated behind ports/adapters | PASS | Git CLI behind adapter port; persistence behind repository port; no infra in domain rules. |
| VIII. Tests/Quality | Automated tests required for new behavior | PASS (plan) | Unit/integration tests planned for identity normalization, idempotency, conflict detection, safe failure; commands wired to scripts. |
| IX. Historical Consistency | No silent rewrite of prior evidence | PASS | History rewrite => conflict + block; failed runs preserve prior evidence (FR-011/FR-021). |
| X. Simplicity | Minimal v1, no unjustified services | PASS | Sync execution, default-branch scope only, no worker/UI/scheduler added. |

**Post-design re-check**: PASS. No constitution violations. No complexity justification required.

## Project Structure

### Documentation (this feature)

```text
specs/002-git-repo-ingestion/
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── contracts/
│   ├── repository-registration-contract.md
│   ├── ingestion-run-contract.md
│   └── git-evidence-contract.md
└── tasks.md             # created by /speckit.tasks (not this command)
```

### Source Code (repository root)

```text
compose.yaml                       # root Docker Compose (PostgreSQL + PHP app)
.env.example                       # root env template (compose/runtime overrides)

backend/
├── composer.json
├── composer.lock
├── bin/
├── config/
├── docker/php/Dockerfile
├── migrations/
├── public/
├── src/
│   └── Ingestion/
│       ├── Domain/
│       │   ├── Model/                 # RepositoryRegistration, IngestionRun, CommitEvidence, FileChangeEvidence, IngestionWatermark
│       │   ├── Value/                 # CanonicalRepositoryIdentity, SourceReference, CommitSha, ScopeRef, RunStatus
│       │   ├── Service/               # identity normalization, conflict/idempotency rules (pure)
│       │   └── Port/                  # GitHistoryPort, IngestionStorePort, Clock/Id ports as needed
│       ├── Application/
│       │   ├── Command/               # RegisterRepository, TriggerIngestion
│       │   ├── Handler/               # use-case handlers
│       │   └── DTO/                   # command/result DTOs
│       └── Infrastructure/
│           ├── Git/                   # GitCliAdapter (ADR-0005)
│           ├── Persistence/           # PostgreSQL repositories/migrations
│           └── Console/               # Symfony console commands (v1 sync entry point)
└── tests/
    ├── Unit/Ingestion/
    └── Integration/Ingestion/

docs/
└── runbooks/                      # update when commands/scaffold exist
```

**Structure Decision**: Monorepo-style layout with the Symfony backend isolated under `backend/` (`backend/src/Ingestion/*` follows ADR-0001 boundaries). Root keeps compose/scripts/docs/specs. No frontend, no separate worker service in v1. Docker/Compose files remain minimal and justified (ADR-0008).

## Complexity Tracking

No constitution violations or unjustified complexity.
