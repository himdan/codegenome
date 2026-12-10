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
