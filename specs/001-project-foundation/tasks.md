# Tasks: Project Foundation

**Input**: Design documents from `/specs/001-project-foundation/`
**Prerequisites**: plan.md (required), spec.md (required for user stories), research.md, data-model.md, contracts/

**Tests**: Not requested in the feature specification. No test tasks generated (constitution requires tests for future metric/logic changes; Feature 0 delivers foundation artifacts and workflow validation only).

**Organization**: Tasks are grouped by user story to enable independent implementation and testing of each story.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Can run in parallel (different files, no dependencies)
- **[Story]**: Which user story this task belongs to (e.g., US1, US2, US3)
- Include exact file paths in descriptions

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Create the foundation directory structure and baseline files referenced by plan.md

- [X] T001 Create foundation directory structure per implementation plan in docs/governance/, docs/architecture/, docs/adr/, docs/runbooks/, investigations/, scripts/, and .github/workflows/
- [X] T002 [P] Create environment configuration template in .env.example (document required/optional vars and safe local defaults; no secrets)
- [X] T003 [P] Create repository documentation index scaffold in docs/README.md per contracts/documentation-index-contract.md
- [X] T033 [P] Define baseline local components: add compose.yaml only when a runtime service is justified; otherwise document an explicit justified no-runtime-service decision and health/status command expectations in docs/runbooks/local-development.md (cite data-model.md: DevelopmentWorkflow.name, DevelopmentWorkflow.prerequisites, DevelopmentWorkflow.expected_outcome, DevelopmentWorkflow.failure_modes)

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Core governance/decision templates and registries that MUST exist before user story work

**⚠️ CRITICAL**: No user story work can begin until this phase is complete

- [X] T004 Create ADR template and lifecycle rules in docs/adr/0000-template.md per contracts/adr-contract.md (cite data-model.md: ADR.id, ADR.title, ADR.status, ADR.date, ADR.deciders, ADR.context, ADR.decision, ADR.alternatives, ADR.consequences, ADR.references, ADR.supersedes, ADR.superseded_by)
- [X] T005 [P] Create ADR index in docs/adr/README.md per contracts/adr-contract.md (include status/lifecycle and bidirectional supersession rules; cite data-model.md: ADR.status, ADR.supersedes, ADR.superseded_by)
- [X] T006 [P] Create technology investigation record template in investigations/README.md and investigations/TEMPLATE.md per contracts/investigation-record-contract.md (cite data-model.md: TechnologyInvestigationRecord.id, TechnologyInvestigationRecord.area, TechnologyInvestigationRecord.status, TechnologyInvestigationRecord.owner, TechnologyInvestigationRecord.target_milestone, TechnologyInvestigationRecord.candidates, TechnologyInvestigationRecord.criteria, TechnologyInvestigationRecord.evidence, TechnologyInvestigationRecord.spike_result, TechnologyInvestigationRecord.risks, TechnologyInvestigationRecord.recommendation, TechnologyInvestigationRecord.decision_adr)
- [X] T007 [P] Create governance document registry/index conventions in docs/governance/README.md (cite data-model.md: GovernanceDocument.id, GovernanceDocument.title, GovernanceDocument.type, GovernanceDocument.path, GovernanceDocument.owner, GovernanceDocument.status, GovernanceDocument.version, GovernanceDocument.last_reviewed, GovernanceDocument.references)
- [X] T008 [P] Create quality gate registry template in docs/governance/quality-gates.md per contracts/quality-gate-contract.md (cite data-model.md: QualityGate.id, QualityGate.name, QualityGate.type, QualityGate.command, QualityGate.required, QualityGate.blocking, QualityGate.applies_to, QualityGate.owner, QualityGate.evidence_output)
- [X] T009 [P] Create development workflow registry template in docs/governance/development-workflow.md per contracts/workflow-command-contract.md (cite data-model.md: DevelopmentWorkflow.name, DevelopmentWorkflow.purpose, DevelopmentWorkflow.entrypoint, DevelopmentWorkflow.prerequisites, DevelopmentWorkflow.inputs, DevelopmentWorkflow.expected_outcome, DevelopmentWorkflow.failure_modes, DevelopmentWorkflow.used_by)

**Checkpoint**: Foundation templates/registries ready - user story implementation can now begin

---

## Phase 3: User Story 1 - New Developer Can Start Work (Priority: P1) 🎯 MVP

**Goal**: A new developer can obtain the repo, understand rules, bootstrap a Docker Compose-capable environment, start required components, and run tests/quality checks using documented commands.

**Independent Test**: Follow docs/README.md and docs/runbooks/bootstrap.md from a clean Docker Compose-capable checkout to run bootstrap/start/status/test/quality commands and locate governance/glossary/ADR/spec docs.

### Implementation for User Story 1

- [X] T010 [P] [US1] Author domain glossary with minimum roadmap/constitution terms in docs/glossary.md (cite data-model.md: GlossaryTerm.term, GlossaryTerm.definition, GlossaryTerm.aliases, GlossaryTerm.not_to_use, GlossaryTerm.source_refs, GlossaryTerm.owner, GlossaryTerm.status)
- [X] T011 [P] [US1] Document development principles aligned to constitution in docs/governance/development-principles.md (cite data-model.md: GovernanceDocument.id, GovernanceDocument.type, GovernanceDocument.status, GovernanceDocument.owner, GovernanceDocument.references)
- [X] T012 [P] [US1] Document documentation conventions and update triggers in docs/governance/documentation-conventions.md (cite data-model.md: GovernanceDocument.path, GovernanceDocument.version, GovernanceDocument.last_reviewed, GovernanceDocument.references)
- [X] T013 [US1] Create bootstrap and prerequisites runbook in docs/runbooks/bootstrap.md covering clean Docker Compose-capable setup, prerequisite checks, and actionable failures (cite data-model.md: DevelopmentWorkflow.prerequisites, DevelopmentWorkflow.failure_modes, DevelopmentWorkflow.expected_outcome)
- [X] T014 [US1] Create local development runbook in docs/runbooks/local-development.md for start/stop/status/test/quality workflow, baseline component decision (T033/no-runtime-service path), and service troubleshooting (cite data-model.md: DevelopmentWorkflow.name, DevelopmentWorkflow.entrypoint, DevelopmentWorkflow.inputs, DevelopmentWorkflow.used_by)
- [X] T015 [P] [US1] Implement command wrapper entry points in scripts/bootstrap.sh, scripts/start.sh, scripts/stop.sh, scripts/status.sh, scripts/test.sh, and scripts/verify.sh per contracts/workflow-command-contract.md; start/stop/status must honor the T033 baseline component decision (cite data-model.md: DevelopmentWorkflow.purpose, DevelopmentWorkflow.entrypoint, DevelopmentWorkflow.used_by)
- [X] T016 [US1] Document repository structure and foundation layout in docs/governance/repository-structure.md (cite data-model.md: GovernanceDocument.title, GovernanceDocument.path, GovernanceDocument.status)
- [X] T017 [US1] Complete documentation index links and ownership/status notes in docs/README.md per contracts/documentation-index-contract.md (cite data-model.md: GovernanceDocument.references, GovernanceDocument.owner)

**Checkpoint**: User Story 1 is independently usable for onboarding/bootstrap/workflow discovery

---

## Phase 4: User Story 2 - Maintainer Can Make and Trace Decisions (Priority: P2)

**Goal**: Maintainers can evaluate options, record significant decisions as ADRs, and trace specs/constitution/investigations without duplicating normative decision text.

**Independent Test**: Review docs/adr/README.md, ADR records, and investigations/ records to confirm each significant foundation decision has evidence, status, alternatives, rationale, consequences, and cross-references.

### Implementation for User Story 2

- [X] T018 [P] [US2] Author architecture foundation and boundary map in docs/architecture/README.md covering roadmap components, ownership, data flow, and integration boundaries (cite data-model.md: ArchitectureBoundary.name, ArchitectureBoundary.purpose, ArchitectureBoundary.in_scope, ArchitectureBoundary.out_of_scope, ArchitectureBoundary.inputs, ArchitectureBoundary.outputs, ArchitectureBoundary.owned_data, ArchitectureBoundary.owned_rules, ArchitectureBoundary.dependencies, ArchitectureBoundary.integration_adapters, ArchitectureBoundary.source_of_truth)
- [X] T019 [P] [US2] Create investigation records for backend, frontend, database, git-integration, parsing-ast, background-processing, and infrastructure in investigations/INV-001-backend.md through investigations/INV-007-infrastructure.md using investigations/TEMPLATE.md (cite data-model.md: TechnologyInvestigationRecord.area, TechnologyInvestigationRecord.status, TechnologyInvestigationRecord.owner, TechnologyInvestigationRecord.target_milestone, TechnologyInvestigationRecord.criteria)
- [ ] T020 [US2] Record PoC/spike evidence and recommendations in investigations/INV-001-backend.md through investigations/INV-007-infrastructure.md (cite data-model.md: TechnologyInvestigationRecord.candidates, TechnologyInvestigationRecord.evidence, TechnologyInvestigationRecord.spike_result, TechnologyInvestigationRecord.risks, TechnologyInvestigationRecord.recommendation)
- [ ] T021 [US2] Create ADRs for architecture style/boundaries and each required technology selection in docs/adr/0001-architecture-style.md and subsequent docs/adr/NNNN-*.md records (cite data-model.md: ADR.id, ADR.status, ADR.date, ADR.deciders, ADR.context, ADR.decision, ADR.alternatives, ADR.consequences, ADR.references)
- [ ] T022 [US2] Link investigations, specs, and ADR supersession relationships in docs/adr/README.md and affected docs/adr/NNNN-*.md files (cite data-model.md: TechnologyInvestigationRecord.decision_adr, ADR.references, ADR.supersedes, ADR.superseded_by)
- [X] T023 [US2] Document ADR/spec cross-reference and approval rules in docs/governance/decision-records.md (cite data-model.md: GovernanceDocument.type, GovernanceDocument.owner, GovernanceDocument.status, ADR.deciders, ADR.status)

**Checkpoint**: User Story 2 provides traceable, evidence-backed decisions and architecture boundaries

---

## Phase 5: User Story 3 - Team Can Validate Foundation Quality Continuously (Priority: P3)

**Goal**: Maintainers can run automated, reproducible quality gates locally and in CI with actionable pass/fail output.

**Independent Test**: Run documented local quality commands and the CI workflow on a foundation change; confirm required gates execute, report status, and block failures.

### Implementation for User Story 3

- [X] T024 [P] [US3] Define testing strategy and required checks in docs/governance/testing-strategy.md, mapped to approved/selected tooling categories (cite data-model.md: QualityGate.type, QualityGate.required, QualityGate.blocking, QualityGate.applies_to)
- [X] T025 [P] [US3] Define CI/quality-gate policy and evidence retention in docs/governance/ci-quality-gates.md per contracts/quality-gate-contract.md; gate commands must reference approved tooling ADRs/quality-gate registry (cite data-model.md: QualityGate.command, QualityGate.owner, QualityGate.evidence_output, QualityGate.blocking)
- [ ] T026 [US3] Implement local quality gate runner in scripts/verify.sh to execute required format/lint/type/test/docs-ADR checks selected by approved tooling ADRs and docs/governance/quality-gates.md, with actionable output (depends on T008, T021, T024) (cite data-model.md: DevelopmentWorkflow.entrypoint, DevelopmentWorkflow.expected_outcome, DevelopmentWorkflow.failure_modes, QualityGate.command)
- [X] T027 [US3] Create CI workflow in .github/workflows/foundation-quality.yml that runs the same bootstrap/test/verify command entry points and reports per-gate status per approved tooling ADRs (depends on T026) (cite data-model.md: DevelopmentWorkflow.used_by, QualityGate.required, QualityGate.evidence_output)
- [X] T028 [US3] Add documentation/ADR conformance check script in scripts/check-foundation-docs.sh validating required index links, ADR fields, and investigation completeness (depends on T004, T006, T021) (cite data-model.md: GovernanceDocument.path, GovernanceDocument.references, ADR.status, TechnologyInvestigationRecord.status, TechnologyInvestigationRecord.decision_adr)
- [X] T029 [US3] Document reproducibility and clean-environment validation procedure in docs/runbooks/validation.md (cite data-model.md: DevelopmentWorkflow.prerequisites, DevelopmentWorkflow.expected_outcome, QualityGate.evidence_output)

**Checkpoint**: User Story 3 delivers reproducible local/CI quality validation for foundation changes

---

## Phase 6: Polish & Cross-Cutting Concerns

**Purpose**: Final cross-story consistency and sign-off validation

- [X] T030 [P] Cross-check glossary/architecture/ADR/spec references for consistency in docs/glossary.md, docs/architecture/README.md, docs/adr/README.md, and specs/001-project-foundation/spec.md
- [ ] T031 Run Feature 0 validation flow and record sign-off evidence in docs/runbooks/validation.md using specs/001-project-foundation/quickstart.md; run scripts/bootstrap.sh, scripts/start.sh, scripts/status.sh, scripts/test.sh, scripts/verify.sh; confirm all 7 required technology areas have approved ADRs with investigation+PoC evidence, record "0 required areas pending at sign-off" with links, and confirm no unjustified infrastructure (cite data-model.md: TechnologyInvestigationRecord.status, TechnologyInvestigationRecord.decision_adr, ADR.status)
- [X] T032 [P] Update repository README.md with bootstrap/quality commands and links to docs/README.md
- [X] T034 [P] Create Feature 0 sign-off checklist in docs/governance/feature-0-signoff.md confirming FR-001..FR-041/SC-001..SC-008, approved ADRs for all required technology areas, and no unjustified infrastructure (cite data-model.md: TechnologyInvestigationRecord.status, ADR.status, GovernanceDocument.status)

---

## Dependencies & Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: No dependencies - can start immediately
- **Foundational (Phase 2)**: Depends on Setup completion - BLOCKS all user stories
- **User Story 1 (Phase 3)**: Depends on Foundational - MVP onboarding/bootstrap slice
- **User Story 2 (Phase 4)**: Depends on Foundational; can proceed after US1 or in parallel once templates exist
- **User Story 3 (Phase 5)**: Depends on Foundational and uses US1 command/workflow surfaces; can run in parallel with US2 after US1 command entry points exist
- **Polish (Phase 6)**: Depends on completion of desired user stories

### User Story Dependencies

- **US1 (P1)**: No dependency on other stories after Foundational.
- **US2 (P2)**: No dependency on US1 content, but references governance conventions/templates from Foundational.
- **US3 (P3)**: Depends on US1 command entry points (`scripts/*.sh`) and on US2 tooling/selection ADRs for gate selection (T021, T024). T026–T028 MUST NOT assume tool choices before approved tooling ADRs.

### Within Each User Story

- Templates/registries before records that use them
- Documentation artifacts before conformance checks
- Local command contract before CI parity wiring
- Story checkpoint validation before moving to lower priority

### Parallel Opportunities

- T002, T003, T033 can run in parallel after T001
- T005, T006, T007, T008, T009 can run in parallel after T004
- US1: T010, T011, T012, T015 can run in parallel
- US2: T018, T019 can run in parallel; T021/T022 follow investigation evidence
- US3: T024, T025 can run in parallel; T027 follows T026; T026+ starts only after required tooling ADRs are approved (T021)
- US2 and US3 can overlap after T015/T017; T026–T028 MUST NOT assume tool choices before approved tooling ADRs

---

## Parallel Example: User Story 1

```bash
Task: "T010 [US1] Author domain glossary in docs/glossary.md"
Task: "T011 [US1] Document development principles in docs/governance/development-principles.md"
Task: "T012 [US1] Document documentation conventions in docs/governance/documentation-conventions.md"
Task: "T015 [US1] Implement command wrapper entry points in scripts/*.sh"
```

## Parallel Example: User Story 2

```bash
Task: "T018 [US2] Author architecture foundation in docs/architecture/README.md"
Task: "T019 [US2] Create investigation records in investigations/INV-001..INV-007"
```

## Parallel Example: User Story 3

```bash
Task: "T024 [US3] Define testing strategy in docs/governance/testing-strategy.md"
Task: "T025 [US3] Define CI/quality-gate policy in docs/governance/ci-quality-gates.md"
```

---

## Implementation Strategy

### MVP First (User Story 1 Only)

1. Complete Phase 1: Setup
2. Complete Phase 2: Foundational
3. Complete Phase 3: User Story 1
4. **STOP and VALIDATE**: run the US1 independent test (bootstrap + workflow discovery)
5. Demo/review onboarding readiness

### Incremental Delivery

1. Setup + Foundational → templates and structure ready
2. Add US1 → onboarding/bootstrap MVP
3. Add US2 → architecture/ADR/investigation traceability
4. Add US3 → automated quality/CI enforcement
5. Each story adds value without breaking previous stories

### Parallel Team Strategy

With multiple contributors:

1. Team completes Setup + Foundational together
2. After Foundational:
   - Contributor A: US1 (bootstrap/runbooks/commands)
   - Contributor B: US2 (architecture/investigations/ADRs)
   - Contributor C: US3 (quality gates/CI) after US1 command entry points land
3. Rejoin for Polish and Feature 0 sign-off validation

---

## Notes

- [P] tasks = different files, no dependencies
- [Story] label maps task to specific user story for traceability
- No business-feature implementation or Git ingestion tasks included (FR-001/FR-002)
- Technology selections are captured as investigation/ADR tasks requiring evidence + PoC/spike (FR-003/FR-016/FR-018)
- Every constrained data-model field is cited in at least one task via `data-model.md` `Entity.field` references
