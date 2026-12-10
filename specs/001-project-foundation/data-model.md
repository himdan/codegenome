# Data Model: Project Foundation

**Feature**: `001-project-foundation`  
**Date**: 2026-04-06  
**Source**: [spec.md](spec.md), [research.md](research.md)

## Purpose

Defines the foundation artifacts as managed entities so planning/tasks can
create consistent, traceable documentation and decision records. This is a
documentation/governance data model (not a database schema).

## Entities

### 1. GovernanceDocument

- **Description**: Authoritative project governance artifact.
- **Fields**:
  - `id` (string, unique, stable path or slug)
  - `title` (string)
  - `type` (enum: vision | roadmap | constitution | glossary | conventions | workflow | runbook | index)
  - `path` (repo-relative path)
  - `owner` (role/group)
  - `status` (enum: draft | review | approved | superseded)
  - `version` (string/date or semver where applicable)
  - `last_reviewed` (date)
  - `references` (list of related artifact IDs/paths)
- **Validation rules**:
  - Must have exactly one authoritative path.
  - `approved` requires maintainer-group approval record.
  - Must not conflict with constitution (or be flagged blocking).
- **Relationships**:
  - References many `ADR` and `GlossaryTerm`.
  - Indexed by one `DocumentationIndex`.

### 2. GlossaryTerm

- **Description**: Canonical domain term used across roadmap/specs/architecture.
- **Fields**:
  - `term` (string, unique canonical name)
  - `definition` (text)
  - `aliases` (list of strings)
  - `not_to_use` (list of strings, optional)
  - `source_refs` (roadmap/constitution/spec paths)
  - `owner` (role/group)
  - `status` (enum: draft | approved | deprecated)
- **Validation rules**:
  - Must include all minimum terms required by FR-007.
  - Definition must be unambiguous and consistent with constitution.
- **Relationships**:
  - Referenced by GovernanceDocuments, Specs, ADRs.

### 3. ArchitectureBoundary

- **Description**: Named responsibility boundary in the target architecture.
- **Fields**:
  - `name` (string, unique)
  - `purpose` (text)
  - `in_scope` (list)
  - `out_of_scope` (list)
  - `inputs` (list)
  - `outputs` (list)
  - `owned_data` (list)
  - `owned_rules` (list)
  - `dependencies` (interface names)
  - `integration_adapters` (list)
  - `source_of_truth` (text)
- **Validation rules**:
  - Must map to roadmap component or explicitly justify otherwise.
  - No direct dependency on infrastructure from domain-rule ownership.
  - Must define data ownership/traceability expectations.
- **Relationships**:
  - Depends on other `ArchitectureBoundary` via interfaces.
  - Constrained by `ADR`.

### 4. TechnologyInvestigationRecord

- **Description**: Evidence record for a required technology selection area.
- **Fields**:
  - `id` (string, unique, e.g. `INV-001`)
  - `area` (enum: backend | frontend | database | git-integration | parsing-ast | background-processing | infrastructure | developer-tooling)
  - `status` (enum: planned | in-progress | evidence-complete | recommended | approved | rejected)
  - `owner` (person/role)
  - `target_milestone` (string/date)
  - `candidates` (list)
  - `criteria` (list; includes constitution-fit criteria)
  - `evidence` (links/notes)
  - `spike_result` (summary, commands, outcome)
  - `risks` (list)
  - `recommendation` (text)
  - `decision_adr` (ADR id, required when approved)
- **Validation rules**:
  - Cannot move to approved without documented evaluation + PoC/spike.
  - Must have owner and target milestone while pending/in-progress.
  - At Feature 0 sign-off, required areas must not remain pending.
- **Relationships**:
  - Produces/links to one `ADR` (when decided).
  - References `QualityGate`/workflow constraints.

### 5. ArchitectureDecisionRecord (ADR)

- **Description**: Significant decision record with lifecycle.
- **Fields**:
  - `id` (string, unique, e.g. `ADR-0001`)
  - `title` (string)
  - `status` (enum: proposed | accepted | superseded | deprecated | rejected)
  - `date` (date)
  - `deciders` (maintainer group/roles)
  - `context` (text)
  - `decision` (text)
  - `alternatives` (list)
  - `consequences` (list)
  - `references` (spec/constitution/investigation links)
  - `supersedes` (ADR id, optional)
  - `superseded_by` (ADR id, optional)
- **Validation rules**:
  - Accepted requires maintainer-group approval record.
  - Supersession must be bidirectionally linked.
  - Significant foundation decisions must have an ADR.
- **State transitions**:
  - `proposed -> accepted | rejected`
  - `accepted -> superseded | deprecated`
  - `proposed -> superseded` (if replaced before acceptance)

### 6. DevelopmentWorkflow

- **Description**: Documented developer/CI command workflow.
- **Fields**:
  - `name` (string, unique)
  - `purpose` (bootstrap | start | stop | test | quality | ci)
  - `entrypoint` (command/script path)
  - `prerequisites` (list)
  - `inputs` (env/config)
  - `expected_outcome` (text)
  - `failure_modes` (list with remediation)
  - `used_by` (local | ci | both)
- **Validation rules**:
  - Local and CI must use same command/wrapper for required gates.
  - Must be runnable on any Docker Compose-capable environment.

### 7. QualityGate

- **Description**: Required check with pass/fail policy.
- **Fields**:
  - `id` (string, unique)
  - `name` (string)
  - `type` (enum: format | lint | type-check | test | docs | adr | reproducibility | custom)
  - `command` (entrypoint)
  - `required` (boolean)
  - `blocking` (boolean)
  - `applies_to` (paths/change types)
  - `owner` (role/group)
  - `evidence_output` (log/artifact location)
- **Validation rules**:
  - Required gate failure blocks acceptance/merge.
  - Gate must produce actionable output.

## Relationships (summary)

- DocumentationIndex 1 -> many GovernanceDocument.
- GovernanceDocument many <-> many GlossaryTerm (references).
- TechnologyInvestigationRecord 0..1 -> 1 ADR (decision).
- ADR many <-> many ArchitectureBoundary (constrains).
- DevelopmentWorkflow 1 -> many QualityGate (executes).
- QualityGate many -> many GovernanceDocument/ADR checks (validates).

## Feature 0 completeness rule

Feature 0 is complete only when required GovernanceDocuments, ADRs, glossary,
architecture boundaries, workflow contracts, and quality gates exist; required
technology investigations are approved (no pending required areas); and a
developer can bootstrap, start required components, run tests/quality checks,
and follow the documented workflow on a clean Docker Compose-capable environment.
