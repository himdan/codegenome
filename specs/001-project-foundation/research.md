# Phase 0 Research: Project Foundation

**Feature**: `001-project-foundation`  
**Date**: 2026-04-06  
**Purpose**: Resolve planning unknowns for Feature 0 without making technology
choices before evidence.

## How to use this document

This research resolves Technical Context "NEEDS CLARIFICATION" items by defining
decision processes, evaluation criteria, and evidence requirements. It does
**not** select technologies. Actual selections are made only after documented
evaluation + small proof of concept/spike + maintainer-group ADR approval.

## R-001: Technology selection process (all required areas)

- **Decision**: Use an evidence-based investigation record per required area
  (backend language/framework, frontend framework, database, Git integration,
  source-code parsing/AST, background processing, infrastructure) before any ADR.
- **Rationale**: Satisfies FR-003/FR-015/FR-016/FR-019 and Constitution I/II/VI
  (evidence, reproducibility, auditability). Prevents assumption-driven lock-in.
- **Alternatives considered**:
  - *Pick stack up front*: rejected (violates spec constraint and risk R-002).
  - *Document-only evaluation*: rejected as approval evidence (spec requires
    evaluation + small PoC/spike).

### Required evaluation criteria (apply to every area)

| Criterion | What evidence is required |
|---|---|
| Constitution fit | How option supports evidence traceability, reproducibility, lineage/AST needs, historical consistency, testability, operational simplicity |
| Domain fit | Supports roadmap components and DDD boundaries without leaking infra into domain |
| Reproducibility | Version pinning, deterministic local/CI behavior, Docker Compose viability |
| Operability | Setup complexity, failure modes, observability/debuggability, maintenance cost |
| Integration fit | Works with adjacent components/interfaces; no unjustified infrastructure |
| Risk | Lock-in, maturity, community/support, security/licensing, known limitations |
| PoC/spike result | Small proof of concept executed; outcome, commands, observed constraints recorded |

### Approval rule

- Minimum evidence for "approved": documented evaluation + small PoC/spike.
- Decision recorded as ADR with status, alternatives, rationale, consequences.
- Approver: maintainer group (recorded consensus or documented majority).
- No required technology area may remain pending at Feature 0 sign-off.

## R-002: Developer tooling selection process

- **Decision**: Define a tooling matrix by category (runtime/version management,
  package management, formatting, linting, static analysis/type checking,
  testing frameworks, build/automation). Select tools via same evidence rule when
  choices are significant; record as ADR or approved equivalent.
- **Rationale**: FR-020–FR-024 require standard, deterministic, locally/CI-runnable
  commands; Constitution II/VIII require reproducibility and automated validation.
- **Alternatives considered**:
  - *Ad hoc per-developer tools*: rejected (non-reproducible).
  - *Mandate tools without evaluation*: rejected (assumption-driven).

### Tooling acceptance criteria

- Versioned config in repo; pinned/controlled versions.
- Standard commands: install, format, lint, type-check, test, build/verify.
- Same commands/wrappers used locally and in CI.
- Clear failure output and non-zero exit on required gate failure.

## R-003: Architecture boundary documentation pattern

- **Decision**: Document architecture as domain boundaries aligned to roadmap
  components: Repository Ingestion, Language Analysis, Lineage Engine, Ownership
  Engine, Classification Engine, Temporal Analysis, KPI Engine, Reporting.
  For each boundary record: purpose, in-scope/out-of-scope, inputs/outputs,
  owned data/rules, dependencies (interfaces only), integration adapters.
- **Rationale**: FR-010–FR-014 and Constitution VII require explicit DDD
  boundaries and isolation of domain logic from delivery/infrastructure.
- **Alternatives considered**:
  - *Layer-only diagram without domain ownership*: rejected (insufficient for DDD).
  - *Premature microservice split*: rejected (no demonstrated requirement; R-003).

### Data-flow rule

- Source evidence (repository history/snapshots) is the upstream input.
- Derived records (analysis, lineage, ownership, classification, KPI) must carry
  traceability to source evidence and calculation/version inputs (Constitution I/II/VI/IX).
- Integration boundaries (VCS, parser, identity, storage, CI) are adapters behind
  interfaces.

## R-004: ADR system

- **Decision**: Use file-based ADRs in `docs/adr/` with unique sequential
  numbering, template, index, and lifecycle statuses: Proposed, Accepted,
  Superseded, Deprecated, Rejected.
- **Rationale**: FR-025–FR-029 require traceable decisions and supersession.
- **Alternatives considered**:
  - *Decisions in issue tracker only*: rejected (not versioned with repo/evidence).
  - *Free-form decision notes*: rejected (missing required fields/lifecycle).

### ADR contract (minimum fields)

- ID, title, status, date, deciders, context, decision, alternatives considered,
  consequences, constitution/spec references, supersedes/superseded-by links.

### ADR triggers (new ADR required)

- Architecture style/boundary change
- Technology/developer-tool selection or replacement
- CI/quality gate policy change
- Any decision with meaningful tradeoff or constitution impact

## R-005: Reproducible local baseline

- **Decision**: Standardize on "any Docker Compose-capable environment" as the
  supported baseline (spec clarification). Provide a single documented bootstrap
  path and command wrappers; any required service must be justified and start/stop
  via documented commands.
- **Rationale**: FR-031–FR-035, SC-001; Constitution II (reproducibility).
- **Alternatives considered**:
  - *Native host-specific setup only*: rejected (non-reproducible across platforms).
  - *Mandate specific OS*: rejected (spec allows any Docker Compose-capable env).

### Bootstrap contract

- Prerequisite check (Docker, Docker Compose, Git) with actionable errors.
- Commands for: setup/bootstrap, start, stop, status/health, test, quality/verify.
- `.env.example` documents required/optional vars and safe local defaults; no secrets.
- Clean-environment verification required before sign-off.

## R-006: Quality foundation and CI

- **Decision**: Define required quality gates and run the same command set
  locally and in CI. Minimum gate set for foundation: format check, lint,
  static/type checks (when applicable), tests, documentation/ADR conformance
  checks.
- **Rationale**: FR-036–FR-041 and Constitution VIII/IX require automated,
  reproducible validation and actionable failures.
- **Alternatives considered**:
  - *CI-only checks*: rejected (slow feedback, weaker local reproducibility).
  - *Advisory-only gates*: rejected (cannot block non-compliant changes).

### CI/quality contract

- Every required gate reports pass/fail independently.
- Required gate failure blocks merge/acceptance.
- Flaky checks are treated as defects; required checks must be reproducible.
- Validation evidence retained (logs/artifacts) for review.

## R-007: Documentation structure

- **Decision**: Use a single documentation index (`docs/README.md`) pointing to
  governance, glossary, architecture, ADRs, runbooks, specs, and investigations.
- **Rationale**: FR-006–FR-009, AC-001; reduces drift and tribal knowledge.
- **Alternatives considered**:
  - *Scattered docs by convention only*: rejected (hard to discover/audit).

## Resolved Technical Context

| Item | Resolution |
|---|---|
| Language/Version | TBD by approved ADR after investigation+PoC (backend area). No default. |
| Primary Dependencies | TBD by approved ADRs per area; evaluation criteria defined here. |
| Storage | TBD by approved ADR after investigation+PoC; must satisfy IX/II/I constraints. |
| Testing | TBD by tooling investigation; must support unit/integration/contract/regression and CI. |
| Target Platform | Any Docker Compose-capable environment; CI runs same commands. |
| Project Type | Foundation docs/decisions/workflow; no business runtime feature. |
| Performance Goals | Feature-0 workflow goals only (bootstrap <=60 min, actionable gates). |
| Constraints | Per spec/constitution; no business code, no assumption-driven stack, no unjustified infra. |
| Scale/Scope | 7 areas / 41 FRs / 29 ACs / 8 SCs / 0 pending tech at sign-off. |

## Open implementation notes (for tasks phase)

- Create docs index, glossary, architecture, ADR template/index, runbooks.
- Create investigation record template and records for all 7 technology areas.
- Create command wrappers/scripts and CI workflow after stack/tooling decisions.
- Do not create business-source modules or ingestion pipelines in Feature 0.
