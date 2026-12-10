# Engineering Metrics Platform

An engineering analytics platform that analyzes software repositories to produce
evidence-based measurements of development activity, code evolution,
collaboration, and code quality.

This project goes beyond traditional Git statistics (commit counts, lines
added/deleted). It aims to understand code evolution, contribution ownership,
structural change, and the lifecycle of code so metrics are reliable,
explainable, and auditable at both individual and team levels.

## Status

**Early foundation / documentation phase.** The repository currently contains
the product roadmap and the project constitution; implementation work will
follow the roadmap phases.

## Core Objectives

- Analyze Git repositories and their historical evolution.
- Understand code changes using both LOC and AST analysis.
- Track code entities and their lineage across commits.
- Attribute contributions using original authorship and active maintenance.
- Classify development activities into meaningful engineering categories.
- Measure code churn over configurable temporal windows.
- Aggregate metrics at developer, team, and project levels.
- Provide transparent explanations for every calculated metric.
- Support incremental analysis and historical recalculation.
- Maintain reproducible and auditable metric calculations.

## Core KPIs (Initial)

| KPI | Code | Description |
|---|---|---|
| New Work | NW | Genuinely new functionality and capabilities introduced into the codebase. |
| Refactoring | RF | Structural improvements while preserving intended behavior. |
| Help Others | HO | Contributions made outside the contributor's established ownership area. |
| Churn / Rework | CH | Previously introduced code subsequently modified or removed. |

These KPIs are independent dimensions and are not treated as mutually exclusive
percentages of total developer productivity.

## Measurement Principles

The platform is governed by non-negotiable principles defined in the
[constitution](.specify/memory/constitution.md), including:

- **Evidence-based metrics:** every metric is derived from observable repository
  evidence; missing evidence is not treated as zero.
- **Mathematical correctness & reproducibility:** formulas are defined,
  versioned, deterministic, and replayable.
- **Code lineage & provenance:** moves/renames/extractions/splits/merges/copies
  are tracked; moved or renamed code is not counted as new by default.
- **Hybrid LOC + AST measurement:** raw LOC and AST values are preserved and
  combined via a configurable, documented hybrid model.
- **Ownership attribution:** original author and active maintainer are tracked
  separately, with time-aware fractional ownership.
- **Explainability & auditability:** every metric can be traced to its evidence,
  rules, configuration, and calculation version.
- **Domain-driven boundaries:** domain logic is isolated from infrastructure and
  delivery concerns.
- **Automated testing & validation:** metric, lineage, attribution, and
  migration logic require automated regression coverage.
- **Data integrity & historical consistency:** results are snapshot-linked,
  versioned, and historically queryable.
- **Ethical use of developer metrics:** metrics provide context, not opaque
  individual rankings or composite productivity scores.

## Roadmap (High Level)

Development is planned in incremental, testable phases (see
[roadmap.md](roadmap.md) for details):

0. **Project Foundation** — constitution, glossary, architecture, boundaries,
   conventions, testing/CI strategy.
1. **Git Repository Ingestion** — commits, diffs, metadata, snapshots.
2. **Source Code Analysis** — LOC/AST measurement, language adapters, analysis
   reporting.
3. **Code Lineage Engine** — entity identity, move/rename/extract/split/merge
   tracking, provenance.
4. **Contribution Classification** — NW/RF/HO/bug-fix/maintenance with evidence
   and confidence.
5. **Churn and Rework Analysis** — configurable windows (initial 30-day),
   exposure vs. rework, pending cohorts.
6. **KPI Calculation Engine** — reproducible NW/RF/HO/CH aggregation and
   versioned snapshots.
7. **Reporting and Analytics** — dashboards, drill-down explanations, exports.
8. **Validation and Calibration** — fixtures, accuracy/performance benchmarks,
   regression testing.
9. **Advanced Analytics** — extensions that preserve explainability and
   reliability of core KPIs.

## Repository Contents

- `roadmap.md` — product vision, principles, roadmap, and architecture direction.
- `.specify/memory/constitution.md` — project constitution (non-negotiable
  engineering and governance rules).
- `docs/` — foundation governance, architecture, ADRs, and runbooks (start at [docs/README.md](docs/README.md)).
- `investigations/` — technology investigation records and PoC/spike evidence.
- `scripts/` — documented command entry points (bootstrap/start/stop/status/test/verify).
- `specs/001-project-foundation/` — Feature 0 specification, plan, tasks, and contracts.
- `.specify/` — Spec Kit templates, scripts, and workflow support files.

## Quick start (Feature 0 foundation)

Prerequisites: Git, Bash, Docker with Docker Compose (`docker compose`). See
[docs/runbooks/bootstrap.md](docs/runbooks/bootstrap.md).

```bash
./scripts/bootstrap.sh   # check prerequisites / prepare local config
./scripts/start.sh       # start required components (or report no-runtime-service baseline)
./scripts/status.sh      # show component status/health
./scripts/test.sh        # run foundation checks
./scripts/verify.sh      # run required quality gates
```

Quality gates and workflow details: [docs/README.md](docs/README.md),
[docs/governance/quality-gates.md](docs/governance/quality-gates.md),
[docs/runbooks/validation.md](docs/runbooks/validation.md).

## Contributing

This project follows Spec-Driven Development. Planned/changed work should be
specified and reviewed against the constitution, with particular attention to:

- evidence traceability and explainability for any metric,
- reproducible, versioned calculations,
- lineage/ownership correctness,
- automated tests and validation for metric-impacting changes.

See the [constitution](.specify/memory/constitution.md) for the full set of
mandatory requirements and compliance checks.
