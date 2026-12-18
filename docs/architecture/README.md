# Architecture Foundation

**Status**: Draft  
**Owner**: Maintainer group  
**References**: `roadmap.md`, `.specify/memory/constitution.md`, `specs/001-project-foundation/spec.md`

## Architectural style

Modular, domain-driven foundation with explicit boundaries. Initial implementation may be a modular monolith; distribution is deferred until justified by a demonstrated requirement (no premature infrastructure).

## Boundary map (roadmap components)

| Boundary (name) | Purpose | In scope | Out of scope | Inputs | Outputs | Owned data | Owned rules | Dependencies (interfaces) | Integration adapters | Source of truth |
|---|---|---|---|---|---|---|---|---|---|---|
| Repository Ingestion | Extract Git history and normalized change records | repo registration, commit/diff metadata extraction, snapshots | LOC/AST semantics, KPI scoring | repo URL/path, VCS refs | commits, diffs, snapshots, author identities | raw snapshots, commit/change records | evidence capture, snapshot identity | VCS interface, storage interface | Git adapter | VCS repository state/snapshot |
| Language Analysis | Measure code/text/structure changes | language detection, LOC, AST parse/units, parse failure reporting | ownership, KPI aggregation | file versions/diffs | LOC/AST measurements, entities | raw LOC/AST measurements | measurement/normalization rules | parser interface, storage | language/parser adapters | source files in snapshot |
| Lineage Engine | Track entity evolution across history | entity identity, move/rename/extract/split/merge/copy, confidence | business KPI scoring | entity versions, diffs | lineage events, provenance links | entity IDs, lineage graph | lineage matching/confidence rules | storage, analysis outputs | none (domain) | lineage records + source snapshots |
| Ownership Engine | Attribute original/active maintenance | author resolution, fractional/time-aware ownership | UI ranking | lineage/contributions, identity map | ownership records | ownership records, identity mappings | attribution/time-slicing rules | identity interface, storage | identity adapter | ownership records derived from evidence |
| Classification Engine | Classify contribution intent/type | NW/RF/HO/bug-fix/maintenance evidence-based classification | reporting UI | contributions, lineage, ownership | classifications + evidence/confidence | classification records | classification rules/evidence thresholds | storage | none | classification records |
| Temporal Analysis | Compute churn/rework over windows | cohorts, 30-day default window, pending states | dashboard rendering | classified contributions, lineage | churn exposure/rework events | cohorts, rework records | window/pending/rework math | storage, clock/config | none | temporal records |
| KPI Engine | Aggregate reproducible metrics | NW/RF/HO/CH aggregation, versioned snapshots | data collection | validated classifications/temporal records | KPI results + explanations | KPI results, calculation versions | formula/version/aggregation rules | storage | none | KPI results (versioned) |
| Reporting | Expose explainable metrics | APIs/dashboards/exports (future) | metric computation | KPI results, evidence links | reports/views | read models (if any) | authorization/audit presentation rules | query interface, auth interface | web/API adapters | read-optimized views over domain results |

## Data ownership and flow

- Source evidence flows inward from ingestion/analysis; derived records must retain traceability to snapshot/commit/entity evidence (Constitution I, II, VI, IX).
- Each boundary owns its rules/data; cross-boundary access via explicit interfaces/contracts only.
- Derived records are append/versioned; corrections are new records, not silent mutation.

## Integration boundaries

- External systems (VCS, parsers, identity provider, storage, CI) are adapters behind interfaces.
- Domain logic MUST NOT depend on UI, transport, or storage-specific implementations (Constitution VII).

## Processing responsibilities (initial)

- Synchronous: validation, query/read models, small deterministic calculations.
- Asynchronous/deferred: repository ingestion, parsing/analysis, lineage reconstruction, recalculation jobs (future; only when justified).
- Feature 0 implements no processing pipelines.
- Feature 2 implements language/LOC and structural analysis as an operator-triggered synchronous command (`app:analysis:run`).
- Feature 4 adds profile-drift-triggered background re-analysis via a durable Postgres job queue (see below).

## Language Analysis implementation (Feature 2)

- **Domain**: `backend/src/Analysis/Domain/` owns ports (`SourceParserPort`, `RepositoryEvidencePort`, `AnalysisStorePort`), DTO-independent services (`AnalysisProfileFingerprint`, `GeneratedCodeDetector`, `FormattingChangeClassifier`), evidence value objects, and no parser/storage specifics.
- **Application**: `AnalyzeRepositoryHandler` resolves the analysis profile, selects change-scoped files from ingested evidence, reuses prior file analyses by repository+path+blob+profile, and persists run/commit/file/entity rows in one transaction. `ShowAnalysisStatusHandler` reads the latest complete profile set and exposes sanitized drill-down.
- **Infrastructure**: `PythonTreeSitterAdapter` invokes a pinned Python tree-sitter CLI (`backend/parser/`) over a bounded JSONL batch protocol; `DoctrineAnalysisStore` owns the analysis schema; `RepositoryEvidenceAdapter` reads Git snapshots and Feature 1 ingestion evidence through public ports.
- **Parser runtime**: a Python venv with pinned tree-sitter and grammar wheels lives in the PHP image (see ADR-0009). Parser outputs are normalized to `FileParseResult`/`ParserInput`; parse failures are reported as evidence (`inferred`/`approximate` LOC, `unknown` entities), never silently zeroed.
- **Version guard**: the profile fingerprint covers runtime/grammar/rule versions. Prior evidence is immutable; a profile change without `--reanalyze` fails `profile_mismatch`, and with `--reanalyze` writes a new full-range set while prior sets stay queryable via `--profile`.
- **Limits**: `backend/config/packages/analysis.yaml` caps files per run (5,000), bytes per file (1 MiB), and runtime (300 s). Limit breaches fail safely with no evidence or watermark change.
- **Artifacts**: deterministic per-run parser JSONL is written under `backend/var/analysis-runs/` and referenced by `analysis_run.parser_artifact_ref`.

## Scheduled re-analysis (Feature 4)

- **Trigger**: `analysis-scheduler` compares each active repository's analysis watermark `profile_id` to the current profile; on drift it enqueues one idempotent job per `(repository, scope, profile fingerprint)`. Unchanged or never-analyzed repositories are not enqueued (ADR-0010).
- **Queue**: a durable `analysis_reanalysis_job` table sits behind `ReanalysisJobPort`, implemented by `DoctrineReanalysisJobStore` using `FOR UPDATE SKIP LOCKED`. No new dependency; multiple `analysis-worker` containers can claim concurrently.
- **Execution**: the worker invokes `AnalyzeRepositoryHandler` with `reanalyze=true`, full mode, tagged `scheduled`/`asynchronous`; success records the run id, failure retries with exponential backoff and dead-letters after the configured maximum attempts. Prior evidence sets stay immutable and queryable.
- **Operations**: scheduler and worker are separate Compose services waiting on PostgreSQL health; intervals, limits, backoff and actor are environment-configurable with safe defaults, and both commands support one-shot mode for tests/manual runs.
