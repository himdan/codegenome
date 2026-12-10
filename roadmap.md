# Engineering Metrics Platform — Product Roadmap

**Project:** Engineering Metrics Platform  
**Status:** Initial roadmap  
**Version:** 1.0  
**Purpose:** Foundation document for Spec-Driven Development

---

# 1. Product Vision

## 1.1 Vision

Build an engineering analytics platform that analyzes software repositories and provides evidence-based measurements of software development activity, code evolution, collaboration, and code quality.

The platform must go beyond traditional Git statistics such as commit counts, lines added, and lines deleted.

It must understand code evolution, contribution ownership, structural changes, and the lifecycle of code to produce meaningful engineering metrics.

The platform should provide reliable, explainable, and auditable measurements at both individual developer and team levels.

## 1.2 Core Objectives

The platform must:

1. Analyze Git repositories and their historical evolution.
2. Understand code changes using both LOC and AST analysis.
3. Track code entities and their lineage across commits.
4. Attribute contributions using original authorship and active maintenance.
5. Classify development activities into meaningful engineering categories.
6. Measure code churn over configurable temporal windows.
7. Aggregate metrics at developer, team, and project levels.
8. Provide transparent explanations for every calculated metric.
9. Support incremental analysis and historical recalculation.
10. Maintain reproducible and auditable metric calculations.

## 1.3 Core Engineering KPIs

The platform initially focuses on four engineering indicators.

| KPI | Code | Description |
|---|---|---|
| New Work | NW | Measures genuinely new functionality and capabilities introduced into the codebase. |
| Refactoring | RF | Measures structural improvements while preserving intended behavior. |
| Help Others | HO | Measures contributions made outside the contributor's established ownership area. |
| Churn / Rework | CH | Measures the amount of previously introduced code subsequently modified or removed. |

These indicators are independent dimensions. They must not be treated as mutually exclusive percentages of total developer productivity.

---

# 2. Fundamental Measurement Principles

These principles are foundational to the product and should guide its architecture and implementation.

## 2.1 Evidence-Based Measurement

Every metric must be derived from observable repository evidence.

The platform must distinguish:

- Directly observed facts.
- Algorithmically inferred classifications.
- Probabilistic classifications.
- Unknown or insufficiently supported conclusions.

Missing evidence must never be interpreted as zero activity.

## 2.2 Hybrid Code Measurement

The platform must support two complementary measurement approaches:

- Lines of Code (LOC).
- Abstract Syntax Tree (AST) units.

A configurable hybrid model combines normalized LOC and AST measurements.

\[
W_i = \lambda L_i^{norm} + (1-\lambda)A_i^{norm}
\]

Where:

- \(W_i\) represents the hybrid contribution weight.
- \(L_i^{norm}\) represents normalized LOC.
- \(A_i^{norm}\) represents normalized AST units.
- \(\lambda\) controls the relative contribution of each measurement.

The platform must preserve the original LOC and AST values independently.

## 2.3 Code Lineage

Code must be tracked across repository history.

The system must recognize:

- Creation.
- Modification.
- Deletion.
- Movement.
- Renaming.
- Extraction.
- Splitting.
- Merging.
- Copying.

A moved or renamed code entity must not automatically be interpreted as newly created code.

Ambiguous lineage must be explicitly represented rather than silently classified.

## 2.4 Hybrid Ownership Attribution

The system must distinguish:

- Original author: the contributor who initially introduced the code.
- Active maintainer: the contributor currently responsible for maintaining the code.

Ownership must support multiple contributors through fractional attribution.

Ownership calculations must be time-dependent and historically reproducible.

## 2.5 Temporal Analysis

The platform must support historical analysis and configurable observation windows.

The initial churn model uses a 30-day observation window.

Contributions whose observation windows have not completed must be marked as pending.

The system must distinguish:

- Churn exposure: the fraction of original code subsequently modified or deleted.
- Rework activity: the cumulative activity associated with modifying or deleting previously introduced code.

---

# 3. Product Development Roadmap

Development is organized into incremental phases.

Each phase must produce a usable and independently testable capability.

## Phase 0 — Project Foundation

**Objective:** Establish the technical and architectural foundations.

Deliverables:

- Project constitution.
- Domain glossary.
- High-level architecture.
- Core domain boundaries.
- Technical constraints.
- Development conventions.
- Testing strategy.
- CI/CD strategy.
- Initial repository structure.

Expected outcome:

A documented and agreed engineering foundation suitable for Spec-Driven Development.

## Phase 1 — Git Repository Ingestion

**Objective:** Extract reliable repository history.

Features:

- Git repository registration.
- Repository cloning or local repository access.
- Commit extraction.
- Branch and tag discovery.
- Author and committer identification.
- Commit metadata extraction.
- Diff extraction.
- Merge commit handling.
- Revert detection.
- Repository snapshot management.

Expected outcome:

The platform can reconstruct the history of a Git repository and expose normalized commit and change information.

## Phase 2 — Source Code Analysis

**Objective:** Understand source code changes beyond textual diffs.

Features:

- Language detection.
- LOC measurement.
- AST parsing.
- AST entity extraction.
- Function and class identification.
- Structural complexity measurements.
- Generated-code detection.
- Formatting-only change detection.
- Language-specific parser adapters.
- Analysis failure reporting.

Expected outcome:

The platform can measure code changes using both textual and structural information.

## Phase 3 — Code Lineage Engine

**Objective:** Track code entities across repository versions.

Features:

- Persistent code entity identification.
- Entity matching between commits.
- Movement detection.
- Rename detection.
- Extraction detection.
- Split and merge detection.
- Copy detection.
- Provenance tracking.
- Lineage confidence scoring.
- Ambiguous lineage management.

Expected outcome:

The platform can reconstruct the evolution of code entities and associate changes with their historical origins.

## Phase 4 — Contribution Classification

**Objective:** Classify engineering activities.

Features:

- Contribution extraction.
- Original authorship attribution.
- Active maintainer calculation.
- Ownership history.
- New Work classification.
- Refactoring classification.
- Help Others calculation.
- Bug-fix classification.
- Maintenance classification.
- Confidence and evidence tracking.

Expected outcome:

Each contribution receives an explainable classification and ownership attribution.

## Phase 5 — Churn and Rework Analysis

**Objective:** Measure the lifecycle of introduced code.

Features:

- Contribution cohort creation.
- Configurable observation windows.
- Initial 30-day churn analysis.
- Modified-code tracking.
- Deleted-code tracking.
- Churn exposure calculation.
- Rework activity calculation.
- Original contributor attribution.
- Subsequent contributor attribution.
- Pending cohort management.
- Historical recalculation.

Expected outcome:

The platform can measure how code evolves after its initial introduction and distinguish original contribution exposure from subsequent rework activity.

## Phase 6 — KPI Calculation Engine

**Objective:** Produce consistent engineering metrics.

Features:

- NW calculation.
- RF calculation.
- HO calculation.
- CH calculation.
- Individual aggregation.
- Team aggregation.
- Project aggregation.
- Historical metric snapshots.
- Configurable reporting periods.
- KPI confidence indicators.
- Calculation versioning.

Expected outcome:

The platform produces reproducible engineering metrics for developers, teams, and projects.

## Phase 7 — Reporting and Analytics

**Objective:** Make engineering measurements understandable and actionable.

Features:

- Developer dashboards.
- Team dashboards.
- Project dashboards.
- KPI evolution over time.
- Contribution breakdowns.
- Ownership distribution.
- Churn and rework analysis.
- Collaboration indicators.
- Confidence and data-quality indicators.
- Detailed contribution explanations.
- Exportable reports.

Expected outcome:

Users can understand not only metric values but also the evidence and calculations behind them.

## Phase 8 — Validation and Calibration

**Objective:** Verify that the measurement model behaves correctly.

Features:

- Synthetic repository test fixtures.
- Historical repository validation.
- Classification accuracy evaluation.
- Lineage accuracy evaluation.
- Ownership attribution validation.
- Churn calculation validation.
- Performance benchmarking.
- Cross-language consistency analysis.
- Metric calibration.
- Regression testing.

Expected outcome:

The platform has measurable accuracy, documented limitations, and reproducible validation results.

## Phase 9 — Advanced Analytics

**Objective:** Extend the platform beyond its initial measurement capabilities.

Potential features:

- More programming languages.
- Configurable churn windows.
- Advanced ownership models.
- Code quality evolution.
- Architectural coupling analysis.
- Technical debt indicators.
- Repository health indicators.
- Engineering trend analysis.
- Anomaly detection.
- AI-assisted contribution classification.
- Explainable AI classification.
- Integrations with project management platforms.

These features must not compromise the reliability or explainability of the original KPIs.

---

# 4. Architectural Direction

The architecture must separate repository analysis, domain calculations, temporal analysis, and reporting.

The initial logical architecture consists of the following components.

| Component | Responsibility |
|---|---|
| Repository Ingestion | Extract Git history and repository changes. |
| Language Analysis | Parse source code and calculate LOC, AST, and structural metrics. |
| Lineage Engine | Track code entities and their evolution. |
| Ownership Engine | Calculate original authorship and active ownership. |
| Classification Engine | Classify engineering contributions. |
| Temporal Analysis | Calculate churn and rework across observation windows. |
| KPI Engine | Aggregate and calculate engineering metrics. |
| Reporting Layer | Expose metrics and supporting evidence. |

The implementation may use modular monolith or distributed components, provided that domain boundaries remain explicit.

The architecture must not prematurely introduce distributed infrastructure without a demonstrated requirement.

## 4.1 Domain Model

The initial domain model should consider:

- Repository
- Developer
- Team
- TeamMembership
- Commit
- CodeEntity
- EntityVersion
- LineageEvent
- Contribution
- OwnershipRecord
- Classification
- ChurnCohort
- ReworkEvent
- KPIResult

The final domain model must be refined through Spec Kit specifications.

## 4.2 Processing Pipeline

The expected logical processing pipeline is:

1. Repository ingestion.
2. Commit extraction.
3. Source code analysis.
4. Code entity identification.
5. Entity lineage reconstruction.
6. Contribution extraction.
7. Ownership attribution.
8. Contribution classification.
9. Churn and rework analysis.
10. KPI aggregation.
11. Validation.
12. Reporting.

The pipeline must support incremental processing and controlled historical recalculation.

---

# 5. Quality and Reliability Requirements

## 5.1 Reproducibility

Given the same:

- Repository snapshot.
- Analysis configuration.
- Parser versions.
- Classification model version.
- KPI calculation version.

The platform must produce identical deterministic results, except where explicitly documented probabilistic components are involved.

## 5.2 Explainability

Every KPI result must be traceable to:

- Source commits.
- Contributors.
- Code entities.
- Measurement values.
- Classification decisions.
- Ownership calculations.
- Applicable formulas.
- Confidence levels.

## 5.3 Data Integrity

The platform must preserve historical attribution and team membership.

Changes to contributor identities or team membership must not silently rewrite historical measurements.

## 5.4 Performance

The platform should prioritize incremental analysis.

A repository must not need to be fully reprocessed after every new commit.

Full recalculation must remain available for validation and recovery.

## 5.5 Extensibility

The system must support additional:

- Programming languages.
- AST parsers.
- Classification strategies.
- Ownership strategies.
- KPI formulas.
- Observation windows.
- Reporting dimensions.

Language-specific implementation details must not leak into the core KPI domain model.

---

# 6. Measurement Integrity and Ethical Constraints

Engineering metrics can influence professional evaluation. Therefore, measurement reliability is a fundamental product requirement.

The platform must:

1. Never equate raw code volume with developer productivity.
2. Never interpret commit count as a direct measure of performance.
3. Never treat inferred classifications as verified facts.
4. Preserve uncertainty and missing evidence.
5. Expose the methodology behind every KPI.
6. Avoid presenting individual metrics without their relevant context.
7. Distinguish individual contribution from team outcomes.
8. Prevent duplicate attribution caused by merge commits or duplicated history.
9. Make historical recalculations auditable.
10. Document the limitations of each metric.

The four KPIs must be presented as engineering activity indicators, not as a complete or definitive assessment of an individual's performance.

---

# 7. Initial Acceptance Criteria

The initial product must eventually demonstrate the following scenarios.

| Scenario | Expected behavior |
|---|---|
| New feature implementation | Classified as New Work when supported by evidence. |
| Structural refactoring | Classified as Refactoring when structural improvement and behavior preservation are sufficiently supported. |
| Contribution to another developer's code | Contributes to Help Others according to ownership attribution. |
| New feature in another developer's module | Classified as New Work and potentially Help Others. |
| Code modified within 30 days | Included in the applicable churn cohort. |
| Code deleted within 30 days | Included in the applicable churn cohort. |
| Code modified after 30 days | Excluded from the original 30-day churn exposure. |
| Function moved between files | Existing lineage preserved where matching evidence supports it. |
| Function extracted from another function | Original lineage represented through an extraction event. |
| Merge commit | Changes must not be counted twice. |
| Revert commit | Reversal represented explicitly. |
| Formatting-only change | Must not automatically count as New Work, Refactoring, or churn. |
| Generated code | Excluded or reported separately according to configuration. |
| Unknown author | Attribution marked unknown rather than fabricated. |
| Incomplete churn window | Cohort marked pending. |
| Team membership change | Historical team attribution preserved. |

---

# 8. Spec-Driven Development Strategy

The project will use GitHub Spec Kit as its specification-driven development framework.

The roadmap is a strategic document, not an implementation specification.

Implementation must be driven by individual features with explicit requirements, scenarios, design decisions, and validation criteria.

## 8.1 Constitution

Use `/speckit.constitution` to establish permanent project-wide engineering principles.

The constitution should cover:

- Evidence-based engineering metrics.
- Mathematical correctness.
- Reproducibility.
- Explainability.
- Domain separation.
- Code lineage and provenance.
- Data integrity.
- Testing and validation.
- Security and privacy.
- Ethical use of engineering metrics.
- Maintainability and extensibility.

These principles must govern all subsequent specifications and implementations.

## 8.2 Project Specification

Use `/speckit.specify` to define the overall product requirements.

The project specification should describe:

- Product purpose.
- Target users.
- Main capabilities.
- Core KPIs.
- Reporting requirements.
- Repository analysis capabilities.
- Functional boundaries.
- Non-functional requirements.

## 8.3 Architecture and Planning

Use `/speckit.plan` to define:

- Technical architecture.
- Technology choices.
- Domain boundaries.
- Data model.
- Processing pipeline.
- Integration strategy.
- Testing architecture.
- Deployment approach.

## 8.4 Feature Decomposition

Use `/speckit.tasks` to divide each feature into independently implementable tasks.

Use `/speckit.implement` to execute the tasks.

Every feature must include validation criteria and automated tests.

---

# 9. Initial Feature Development Order

The recommended initial implementation order is:

| Priority | Feature | Roadmap Phase |
|---|---|---|
| P0 | Git repository ingestion | Phase 1 |
| P0 | Commit and diff normalization | Phase 1 |
| P0 | LOC measurement | Phase 2 |
| P0 | AST analysis foundation | Phase 2 |
| P0 | Code entity identification | Phase 3 |
| P0 | Basic code lineage | Phase 3 |
| P1 | Developer identity and ownership | Phase 4 |
| P1 | New Work classification | Phase 4 |
| P1 | Refactoring classification | Phase 4 |
| P1 | Help Others calculation | Phase 4 |
| P1 | 30-day churn analysis | Phase 5 |
| P1 | KPI calculation engine | Phase 6 |
| P2 | Team aggregation | Phase 6 |
| P2 | Reporting API | Phase 7 |
| P2 | Developer and team dashboards | Phase 7 |
| P2 | Validation framework | Phase 8 |
| P3 | Advanced analytics | Phase 9 |

Priorities indicate implementation order, not permission to bypass foundational dependencies.

---

# 10. Definition of Done

A feature is considered complete only when:

- Its specification is approved.
- Its domain behavior is documented.
- Its implementation follows the project constitution.
- Its acceptance scenarios are implemented as tests.
- Relevant unit tests pass.
- Relevant integration tests pass.
- Mathematical calculations are validated where applicable.
- Error cases are handled explicitly.
- Observability is provided where necessary.
- Documentation is updated.
- No unresolved critical defects remain.

A successful compilation or demonstration is not sufficient evidence of feature completion.

---

# 11. Long-Term Direction

The long-term objective is to establish a trustworthy engineering analytics platform that can explain how software is created, maintained, improved, and evolved.

The platform should eventually provide a richer view of engineering work than conventional repository statistics.

Its central differentiator must remain the combination of:

- Structural code understanding.
- Historical code lineage.
- Hybrid ownership attribution.
- Temporal code evolution.
- Explainable mathematical KPIs.

The reliability of measurements takes priority over the number of metrics or features offered.