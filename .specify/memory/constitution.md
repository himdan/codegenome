# Engineering Metrics Platform Constitution

## Core Principles

### I. Evidence-Based Engineering Metrics (MANDATORY)

**Principle**
Every metric MUST be derived from observable repository evidence. The system
MUST distinguish directly observed facts, algorithmically inferred
classifications, probabilistic classifications, and unknown or insufficiently
supported conclusions. Missing evidence MUST NOT be interpreted as zero
activity.

**Rationale**
Engineering metrics influence decisions about people and teams. Conclusions
without evidence create false precision, erode trust, and produce harmful
incentives.

**Implementation Requirements**
- Mandatory: Every metric record MUST store its evidence inputs (source
  commits, file paths, entity identifiers, time range, and measurement inputs).
- Mandatory: Every classification MUST carry an explicit evidence type:
  `observed`, `inferred`, `probabilistic`, or `unknown`.
- Mandatory: Metrics with incomplete inputs MUST be marked `incomplete` or
  `pending`; the system MUST NOT emit a definitive value as a substitute.
- Mandatory: User-facing outputs MUST expose evidence sufficiency (for example,
  sufficient, partial, insufficient) alongside the metric value.
- Recommended: Provide confidence scores for inferred and probabilistic
  classifications when a stable scoring model exists.

**Compliance Verification**
- Code review MUST reject any metric calculation that produces a value without
  persisted evidence references.
- Automated tests MUST include cases where evidence is missing and assert that
  outputs are marked incomplete/unknown rather than zero.
- Data validation checks MUST confirm that no stored metric record lacks an
  evidence-type field.

### II. Mathematical Correctness and Reproducibility (MANDATORY)

**Principle**
All metric formulas, normalization steps, weighting, and aggregations MUST be
mathematically defined, deterministic for a given input set, and reproducible.
The same repository state, configuration, and model version MUST yield the same
result.

**Rationale**
Metrics are only useful when they can be independently verified. Hidden math,
non-determinism, or silent redefinition makes results unauditable and
incomparable over time.

**Implementation Requirements**
- Mandatory: Every metric MUST have a documented formula or decision rule,
  including units, normalization method, window boundaries, and rounding rules.
- Mandatory: Calculations MUST be deterministic; any source of non-determinism
  (ordering, floating-point accumulation, time-of-day) MUST be controlled.
- Mandatory: Each calculation result MUST record the model/version identifier,
  configuration parameters, and input snapshot identifier used to produce it.
- Mandatory: Aggregations (developer, team, project) MUST define how partial
  windows, missing data, and overlapping attribution are handled.
- Recommended: Prefer integer or fixed-precision arithmetic for stored metric
  values when floating-point drift could affect comparisons.

**Compliance Verification**
- Golden-fixture tests MUST assert exact expected outputs for representative
  repositories and edge cases.
- A replay test MUST recompute a historical result from stored inputs and
  confirm equivalent output per the metric specification.
- Code review MUST reject undocumented formula changes or version bumps without
  a recorded rationale.

### III. Code Lineage and Provenance (MANDATORY)

**Principle**
The system MUST track code entities across repository history and preserve
their provenance. Creation, modification, deletion, movement, renaming,
extraction, splitting, merging, and copying MUST be represented as distinct
lineage events. A moved or renamed entity MUST NOT be classified as newly
created code by default.

**Rationale**
Without lineage, refactors and moves are miscounted as churn or new work,
destroying metric credibility and penalizing healthy maintenance.

**Implementation Requirements**
- Mandatory: Each tracked code entity MUST have a stable internal identity
  across commits where lineage can be established.
- Mandatory: Lineage resolution MUST record the event type and a confidence
  level for each match.
- Mandatory: Ambiguous lineage MUST be represented explicitly as ambiguous; the
  system MUST NOT silently select a single classification without recording the
  uncertainty.
- Mandatory: Provenance records MUST link each contribution to its originating
  entity/history when known.
- Recommended: Expose lineage confidence thresholds as configuration, with
  documented defaults.

**Compliance Verification**
- Test suites MUST cover move, rename, extract, split, merge, copy, and
  ambiguous cases with expected lineage outcomes.
- Code review MUST reject logic that treats file deletion plus addition as
  creation without a lineage check.
- Audit queries MUST be able to trace a metric's contributing code back to its
  source commit and lineage event.

### IV. Hybrid LOC and AST Measurement (MANDATORY)

**Principle**
The platform MUST measure code change using both Lines of Code (LOC) and
Abstract Syntax Tree (AST) units. The hybrid model MUST combine normalized LOC
and AST values using an explicit, configurable weight. Original LOC and AST
values MUST be preserved independently.

**Rationale**
LOC captures volume but is sensitive to formatting; AST captures structure but
varies by language and parser. A hybrid model reduces single-signal bias while
preserving raw measurements for audit and recalibration.

**Implementation Requirements**
- Mandatory: The system MUST compute and store raw LOC and raw AST-unit values
  separately for each measured contribution.
- Mandatory: The hybrid weight MUST be defined as
  `W_i = lambda * L_i_norm + (1 - lambda) * A_i_norm`, where `lambda` is
  configurable and its valid range is documented.
- Mandatory: Normalization methods for `L_i_norm` and `A_i_norm` MUST be
  documented and versioned.
- Mandatory: When AST parsing fails or is unsupported for a language, the system
  MUST record the fallback behavior and MUST NOT fabricate AST values.
- Recommended: Support per-language analysis adapters; adapter absence MUST
  degrade to a documented LOC-only or partial mode, never to silent omission.

**Compliance Verification**
- Unit tests MUST verify the hybrid formula, boundary values of `lambda`, and
  normalization behavior.
- Integration tests MUST confirm raw LOC and AST values remain queryable after
  hybrid aggregation.
- Parser-failure tests MUST assert explicit fallback/unknown status, not
  synthetic AST counts.

### V. Ownership Attribution (MANDATORY)

**Principle**
The system MUST attribute contributions using both original authorship and
active maintenance. Ownership MUST support fractional attribution across
multiple contributors and MUST be time-dependent and historically reproducible.

**Rationale**
Single-owner models misrepresent collaborative codebases. Distinguishing who
introduced code from who maintains it enables fair, context-aware measurement.

**Implementation Requirements**
- Mandatory: Every attributed contribution MUST record original author(s) and
  active maintainer(s) as separate fields.
- Mandatory: Fractional ownership shares MUST sum to 1.0 (within a defined
  rounding tolerance) for each attributed entity at a given point in time.
- Mandatory: Ownership calculations MUST use a time-aware model; historical
  queries MUST return ownership as of the requested time, not current ownership.
- Mandatory: Identity resolution (author/committer mapping) MUST be
  deterministic and auditable; unresolved identities MUST be flagged.
- Recommended: Allow manual identity mapping overrides with an audit trail.

**Compliance Verification**
- Tests MUST cover multi-author files, maintainer handoff, and historical
  ownership queries.
- Validation MUST reject ownership records whose fractional shares do not sum
  within tolerance.
- Audit logs MUST show how an identity was resolved for any attributed record.

### VI. Explainability and Auditability (MANDATORY)

**Principle**
Every calculated metric MUST be explainable and auditable. A user MUST be able
to trace a reported value back to the evidence, rules, configuration, and
version that produced it.

**Rationale**
Opaque scores cannot be reviewed, contested, or improved. Explainability is a
prerequisite for operational and ethical use of developer metrics.

**Implementation Requirements**
- Mandatory: Metric outputs MUST include or link to an explanation containing:
  inputs, applied rules, classification outcome, confidence/evidence type, and
  calculation version.
- Mandatory: The system MUST provide a drill-down path from aggregate metrics to
  underlying contributions and source evidence.
- Mandatory: Configuration affecting classification or scoring MUST be treated
  as versioned inputs to the calculation.
- Mandatory: Audit records for metric calculations MUST be immutable once
  written; corrections MUST be represented as new calculation records.
- Recommended: Provide human-readable reason codes for classification decisions.

**Compliance Verification**
- API/output contract tests MUST assert presence of explanation fields.
- Audit-trail tests MUST confirm that recalculation creates a new record rather
  than mutating prior results.
- Code review MUST require an explanation path for every new metric.

### VII. Domain-Driven Design and Architectural Boundaries (MANDATORY)

**Principle**
The system MUST be structured around explicit domain boundaries. Domain logic
for ingestion, analysis, lineage, classification, ownership, and metric
aggregation MUST be isolated from delivery mechanisms and infrastructure
concerns.

**Rationale**
Engineering metrics combine multiple complex models. Clear boundaries prevent
coupling that makes formulas, lineage rules, and attribution models impossible
to evolve or verify independently.

**Implementation Requirements**
- Mandatory: Core domain models and rules MUST NOT depend on UI, transport, or
  storage-specific implementation details.
- Mandatory: Bounded contexts/modules MUST have explicit interfaces; cross-context
  access MUST occur through those interfaces, not by reaching into internal
  state.
- Mandatory: Domain terminology MUST be consistent with the project glossary
  (for example, churn exposure, rework activity, original author, active
  maintainer).
- Mandatory: Architectural decisions that affect boundaries MUST be documented as
  project decisions/ADRs.
- Recommended: Use contract tests at module boundaries to detect accidental
  coupling.

**Compliance Verification**
- Architecture tests or static checks MUST detect forbidden dependency
  directions between domain and infrastructure layers.
- Code review MUST reject new cross-boundary imports that bypass defined
  interfaces.
- Documentation review MUST confirm new domain terms are added to the glossary.

### VIII. Automated Testing and Validation (MANDATORY)

**Principle**
All production logic MUST be covered by automated tests appropriate to its
risk. Metric formulas, lineage resolution, ownership attribution, and data
migrations MUST have regression tests before merge.

**Rationale**
Small defects in metric logic silently corrupt historical analytics. Automated
validation is the primary defense against regression in evidence and math.

**Implementation Requirements**
- Mandatory: Unit tests MUST cover pure calculation and classification rules,
  including edge cases and failure modes.
- Mandatory: Integration tests MUST cover end-to-end flows across ingestion,
  analysis, lineage, classification, and aggregation boundaries.
- Mandatory: Regression tests MUST be added for every confirmed defect in metric
  calculation, lineage, attribution, or data handling.
- Mandatory: CI MUST run the required test suite on every change and block merge
  on failure.
- Recommended: Property-based or fuzz tests SHOULD be used for parsers and
  lineage matching where input space is large.

**Compliance Verification**
- CI status checks MUST be required for merge.
- Code review MUST verify that changed behavior includes corresponding tests.
- Defect tickets MUST reference the regression test that prevents recurrence.

### IX. Data Integrity and Historical Consistency (MANDATORY)

**Principle**
Stored analysis data MUST be accurate, consistent, and historically stable.
Reprocessing, recalculation, and schema evolution MUST preserve the ability to
explain past results and compare like-with-like.

**Rationale**
Repositories are re-analyzed over time. Without integrity controls, metrics
drift silently and historical trends become meaningless.

**Implementation Requirements**
- Mandatory: Source snapshots/identifiers used for analysis MUST be recorded so
  results can be tied to an exact repository state.
- Mandatory: Writes that affect metric meaning MUST be transactional or
  otherwise atomic at the defined consistency boundary.
- Mandatory: Schema or model changes MUST include a migration or compatibility
  plan that defines impact on historical results.
- Mandatory: Recalculations MUST be versioned and linked to prior results; prior
  published results MUST remain queryable unless a documented retention policy
  permits removal.
- Recommended: Maintain data-quality checks for duplicates, orphaned records,
  and invalid time windows.

**Compliance Verification**
- Migration tests MUST run against representative historical data.
- Integrity checks MUST run in CI or scheduled jobs and report anomalies.
- Audits MUST confirm that historical metric queries return the version and
  snapshot used for the original calculation.

### X. Ethical Use of Developer Metrics (MANDATORY)

**Principle**
The platform MUST support fair, contextual, and transparent use of developer
metrics. Metrics MUST be presented as evidence for understanding engineering
work, not as autonomous judgments of individual worth or performance.

**Rationale**
Developer metrics can cause harm when used without context. Ethical constraints
protect individuals, improve adoption, and keep measurements aligned with the
platform's goal of evidence-based understanding.

**Implementation Requirements**
- Mandatory: Reports MUST include context and limitations (observation window,
  evidence sufficiency, confidence, and pending status) alongside values.
- Mandatory: The system MUST NOT produce a single composite "productivity
  score" that ranks individuals without exposing the underlying dimensions and
  evidence.
- Mandatory: KPIs (for example, New Work, Refactoring, Help Others,
  Churn/Rework) MUST remain independent dimensions; the system MUST NOT collapse
  them into a forced percentage-of-total productivity.
- Mandatory: Access to individual-level metrics MUST be subject to
  authorization and audit logging.
- Recommended: Provide team/project-level views as the default reporting
  perspective where appropriate.

**Compliance Verification**
- UI/API review MUST confirm reports display context, limitations, and evidence
  links.
- Product review MUST reject features that rank individuals by opaque composite
  scores.
- Security/access tests MUST verify authorization and audit logging for
  individual-level metric access.

## Architectural and Data Constraints

- The system MUST preserve raw measurement inputs (including raw LOC and raw AST
  values) alongside derived metrics.
- The system MUST support incremental analysis and historical recalculation
  without destroying prior calculation history.
- The system MUST treat repository history as append-only evidence; corrections
  are represented as new derived records, not silent mutation of past evidence.
- The system MUST represent uncertainty explicitly (pending, ambiguous, unknown,
  insufficient evidence) in data models and outputs.
- External integrations (VCS providers, parsers, identity systems, storage) MUST
  be isolated behind interfaces so domain rules remain testable without them.
- Technology choices SHOULD be made to satisfy these constraints; no specific
  language, framework, or database is mandated by this constitution unless
  required by a future ratified amendment.

## Development Workflow and Compliance Review

- Every change that affects metric meaning MUST include: updated formula/rule
  documentation, model/version impact, migration/compatibility note when needed,
  and automated tests.
- Every pull request MUST include a Constitution Compliance check confirming the
  impacted principles (I-X) and how compliance was verified.
- Code review MUST block merge when evidence traceability, reproducibility,
  lineage handling, explainability, or test coverage is insufficient.
- CI MUST run required automated tests and validation checks before merge;
  failures are blocking.
- Releases that change metric outputs MUST publish a change note describing the
  affected metrics, version bump, and expected impact on historical comparisons.
- Periodic compliance reviews (at least once per release cycle) MUST sample
  stored metric records for evidence traceability, reproducibility, and audit
  completeness.

## Governance

This constitution supersedes conflicting local practices for the Engineering
Metrics Platform. All specifications, plans, implementation work, and reviews
MUST comply with these principles.

**Amendments**
- Amendments MUST be proposed in writing with: rationale, impacted principles,
  version bump type, migration/compatibility impact, and effective date.
- An amendment is adopted only after review and approval by project
  maintainers/owners and merge of the updated constitution.
- Every adopted amendment MUST update the Sync Impact Report, version, and
  `Last Amended` date.

**Versioning Policy**
- Constitution versions use semantic versioning: MAJOR.MINOR.PATCH.
- MAJOR: backward-incompatible governance change or principle removal/redefinition.
- MINOR: new principle/section added or materially expanded guidance.
- PATCH: clarifications, wording, typo fixes, non-semantic refinements.

**Compliance Review Expectations**
- Every PR/review MUST verify compliance with applicable principles.
- Exceptions MUST be explicit, time-bound, documented in the plan/spec, and
  approved by maintainers; no silent exceptions.
- `TODO(RATIFICATION_DATE)` MUST be resolved when the original adoption date is
  confirmed.

**Version**: 1.0.1 | **Ratified**: TODO(RATIFICATION_DATE): original adoption date unknown; confirm and record | **Last Amended**: 2026-04-06
