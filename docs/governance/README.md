# Governance Registry

**Status**: Draft  
**Owner**: Maintainer group

Registry of authoritative governance documents (GovernanceDocument entity).

| id | title | type | path | owner | status | version | last_reviewed | references |
|---|---|---|---|---|---|---|---|---|
| gov-vision-roadmap | Product Roadmap | vision | roadmap.md | Maintainer group | approved | 1.0 | 2026-04-06 | constitution |
| gov-constitution | Engineering Metrics Platform Constitution | constitution | .specify/memory/constitution.md | Maintainer group | approved | 1.0.1 | 2026-04-06 | roadmap.md |
| gov-doc-index | Documentation Index | index | docs/README.md | Maintainer group | draft | 0.1 | 2026-04-06 | all governance docs |
| gov-glossary | Domain Glossary | glossary | docs/glossary.md | Maintainer group | draft | 0.1 | 2026-04-06 | roadmap.md, constitution |
| gov-principles | Development Principles | conventions | docs/governance/development-principles.md | Maintainer group | draft | 0.1 | 2026-04-06 | constitution |
| gov-doc-conventions | Documentation Conventions | conventions | docs/governance/documentation-conventions.md | Maintainer group | draft | 0.1 | 2026-04-06 | docs/README.md |
| gov-workflow | Development Workflow | workflow | docs/governance/development-workflow.md | Maintainer group | draft | 0.1 | 2026-04-06 | runbooks, scripts |
| gov-quality-gates | Quality Gates | workflow | docs/governance/quality-gates.md | Maintainer group | draft | 0.1 | 2026-04-06 | ci-quality-gates.md |
| gov-ci-quality | CI Quality Gates Policy | workflow | docs/governance/ci-quality-gates.md | Maintainer group | draft | 0.1 | 2026-04-06 | quality-gates.md |
| gov-testing-strategy | Testing Strategy | conventions | docs/governance/testing-strategy.md | Maintainer group | draft | 0.1 | 2026-04-06 | constitution VIII |
| gov-repo-structure | Repository Structure | conventions | docs/governance/repository-structure.md | Maintainer group | draft | 0.1 | 2026-04-06 | plan.md |
| gov-decision-records | ADR & Spec Decision Rules | conventions | docs/governance/decision-records.md | Maintainer group | draft | 0.1 | 2026-04-06 | docs/adr/README.md |
| gov-feature0-signoff | Feature 0 Sign-off Checklist | workflow | docs/governance/feature-0-signoff.md | Maintainer group | approved | 1.0 | 2026-12-12 | spec.md, tasks.md |

## Rules

- One authoritative path per document.
- `approved` requires maintainer-group approval record.
- No governance document may conflict with the constitution; conflicts are flagged blocking.
