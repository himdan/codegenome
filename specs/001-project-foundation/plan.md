# Implementation Plan: Project Foundation

**Branch**: `001-project-foundation` | **Date**: 2026-04-06 | **Spec**: [spec.md](spec.md)  
**Input**: Feature specification from `/specs/001-project-foundation/spec.md`

## Summary

Establish the CodeGenome project foundation: governance documents, domain
glossary, architecture boundaries, ADR system, evidence-based technology
selection process, developer tooling/environment baseline, and automated quality
validation workflow. The work is documentation, decision records, and
reproducible developer workflow scaffolding only—no business metric features,
no Git ingestion implementation. Technical selections remain investigation-gated
and require documented evaluation plus a small proof of concept/spike before ADR
approval.

## Technical Context

**Language/Version**: NEEDS CLARIFICATION (resolved by investigation: select per
ADR after evaluation+spike; no assumption before evidence)  
**Primary Dependencies**: NEEDS CLARIFICATION (backend/frontend/parsing/AST/Git
integration libraries selected via Area 3 investigations)  
**Storage**: NEEDS CLARIFICATION (database/storage selected via investigation;
must satisfy historical consistency, auditability, and reproducibility
constraints)  
**Testing**: NEEDS CLARIFICATION (test frameworks selected via developer-tooling
investigation; plan requires unit/integration/contract/regression coverage per
constitution)  
**Target Platform**: Any Docker Compose-capable environment (developer baseline);
CI runner must support the same documented commands  
**Project Type**: Foundation/documentation + developer-workflow enablement (no
business runtime feature yet)  
**Performance Goals**: N/A for Feature 0 runtime; bootstrap <= 60 minutes on a
clean Docker Compose-capable environment (SC-001); quality gates complete with
actionable pass/fail output  
**Constraints**: No business functionality; no Git ingestion; no technology
assumption before investigation+spike+ADR; no unjustified infrastructure;
domain logic isolated from infrastructure; deterministic/reproducible commands;
all required tech selections approved before Feature 0 sign-off  
**Scale/Scope**: 7 foundation areas, 41 FRs, 29 ACs, 8 SCs; artifacts =
governance docs, glossary, architecture doc, ADR system, investigation records,
tooling/env config, CI/quality workflow

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

| Principle | Gate | Status | Notes |
|---|---|---|---|
| I. Evidence-Based | Decisions/metrics claims must cite evidence | PASS | Spec requires investigation evidence + PoC/spike before approval; no metric values produced. |
| II. Reproducibility | Deterministic, versioned, replayable outcomes | PASS | Requires pinned versions, deterministic commands, reproducible bootstrap/CI, versioned ADRs/docs. |
| III. Lineage/Provenance | N/A to feature behavior; governs future design | PASS (N/A) | No lineage logic implemented; architecture reserves lineage boundary/ownership. |
| IV. Hybrid LOC+AST | N/A to feature behavior; governs future design | PASS (N/A) | No measurement implemented; tech selection includes AST/parsing evaluation criteria. |
| V. Ownership Attribution | N/A to feature behavior; governs future design | PASS (N/A) | Architecture reserves ownership boundary. |
| VI. Explainability/Auditability | Decisions traceable | PASS | ADRs, investigation records, cross-references, and review checklist required. |
| VII. DDD/Boundaries | Explicit boundaries; domain isolated | PASS | Architecture deliverable defines bounded contexts and interface rule. |
| VIII. Automated Testing/Validation | Required checks automated | PASS | Quality foundation mandates CI gates, test strategy, regression policy. |
| IX. Data Integrity/Historical Consistency | N/A now; constrain future choices | PASS | Storage/stack investigations must evaluate historical consistency/auditability. |
| X. Ethical Metrics Use | No opaque ranking/composite misuse | PASS | No metrics/reporting implemented; governance carries principle forward. |

**Gate result (pre-research): PASS** — no violations. Complexity Tracking not required.

## Project Structure

### Documentation (this feature)

```text
specs/001-project-foundation/
├── plan.md              # This file (/speckit.plan command output)
├── research.md          # Phase 0 output (/speckit.plan command)
├── data-model.md        # Phase 1 output (/speckit.plan command)
├── quickstart.md        # Phase 1 output (/speckit.plan command)
├── contracts/           # Phase 1 output (/speckit.plan command)
└── tasks.md             # Phase 2 output (/speckit.tasks command - NOT created by /speckit.plan)
```

### Source Code (repository root)

```text
docs/
├── governance/          # documentation map, principles, conventions, workflow
├── glossary.md          # canonical domain glossary
├── architecture/        # architecture foundation, boundaries, data-flow
├── adr/                 # ADR index, template, accepted records
└── runbooks/            # bootstrap, local-dev, troubleshooting

investigations/          # technology/developer-tooling evaluation records + spike notes

.github/                 # CI workflow (or equivalent VCS CI location selected by ADR)
└── workflows/

scripts/                 # bootstrap/verify wrappers (same commands local+CI)

.env.example             # documented local configuration template (no secrets)

# Source/test directories created only when justified by approved stack ADRs.
# Feature 0 does not add business-feature implementation code.
```

**Structure Decision**: Documentation-first foundation layout. `docs/` holds
governance/architecture/ADR/glossary/runbooks; `investigations/` holds
evidence records and spike outcomes; `scripts/` provides stable command entry
points used by both local workflow and CI. No `src/` business modules are
created in Feature 0; source/test layout is deferred to the stack ADR that
selects implementation technologies.

## Phase 0: Research Plan

Resolve planning unknowns without making technology choices:

1. Define evaluation criteria and evidence template for each required technology
   area (backend, frontend, database, Git integration, parsing/AST, background
   processing, infrastructure) and developer-tooling categories.
2. Define ADR template/lifecycle/index conventions and approval workflow.
3. Define architecture-boundary documentation pattern aligned to roadmap
   components and constitution DDD rule.
4. Define reproducible Docker Compose baseline and bootstrap/CI command contract.
5. Define quality-gate minimum set and documentation-update triggers.

**Output**: `research.md` (all Technical Context NEEDS CLARIFICATION resolved as
decision process + criteria, not technology picks).

## Phase 1: Design & Contracts

**Prerequisites:** `research.md` complete

1. **`data-model.md`**: Define foundation entities (Governance Document, Glossary
   Term, Architecture Boundary, Technology Investigation Record, ADR, Development
   Workflow, Quality Gate), fields, relationships, validation rules, status
   transitions.
2. **`/contracts/`**: Define foundation contracts (developer workflow commands,
   investigation-record schema, ADR schema/index contract, quality-gate/CI
   contract, documentation index contract).
3. **`quickstart.md`**: Validation/run guide for Feature 0 foundation (how to
   verify docs/ADRs/investigations, bootstrap, run checks, confirm gates).
4. **Agent context update**: run `.specify/scripts/bash/update-agent-context.sh opencode`.
5. **Post-design Constitution Check**: re-evaluate gates after artifacts.

## Post-Design Constitution Check

| Principle | Status | Post-design note |
|---|---|---|
| I. Evidence-Based | PASS | Investigation and ADR contracts require evidence inputs and PoC/spike results. |
| II. Reproducibility | PASS | Command contract + quickstart require same commands locally/CI and pinned versions. |
| III-V. Metric Domain Rules | PASS (N/A) | No metric/lineage/ownership logic; boundaries/contracts reserve ownership. |
| VI. Explainability/Auditability | PASS | ADR/investigation schemas require context, alternatives, rationale, status, links. |
| VII. DDD/Boundaries | PASS | Data model and architecture contract separate domain boundaries from integrations. |
| VIII. Automated Testing/Validation | PASS | Quality-gate contract defines required checks and blocking policy. |
| IX. Data Integrity/Historical Consistency | PASS | ADR/investigation records are versioned artifacts; supersession preserves history. |
| X. Ethical Metrics Use | PASS | No reporting/ranking behavior introduced. |

**Gate result (post-design): PASS** — no violations.

## Complexity Tracking

No constitution violations requiring justification.
