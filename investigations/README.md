# Technology Investigations

**Status**: Draft  
**Owner**: Maintainer group

This directory stores evidence-based investigation records for required
technology/tooling selections. No technology is approved without a documented
evaluation and a small proof of concept/spike.

## Required areas (Feature 0)

- Backend language/framework
- Frontend framework
- Database
- Git integration
- Source-code parsing / AST
- Background processing
- Infrastructure

## Rules

- Use [TEMPLATE.md](TEMPLATE.md) for each record.
- Minimum evidence for "approved": documented evaluation + small PoC/spike.
- Pending/in-progress records MUST have owner and target milestone.
- At Feature 0 sign-off, no required technology area may remain pending.
- Approved selections MUST link to an ADR (`TechnologyInvestigationRecord.decision_adr`).

## Index

| ID | Area | Status | Owner | Target milestone | Decision ADR |
|---|---|---|---|---|---|
| INV-001 | backend | approved | Mohamed Chehimi | Feature 0 sign-off | ADR-0003 (Accepted) |
| INV-002 | frontend | approved | Mohamed Chehimi | Feature 0 sign-off | ADR-0002 (Accepted) |
| INV-003 | database | approved | Mohamed Chehimi | Feature 0 sign-off | ADR-0004 (Accepted) |
| INV-004 | git-integration | approved | Mohamed Chehimi | Feature 0 sign-off | ADR-0005 (Accepted) |
| INV-005 | parsing-ast | approved | Mohamed Chehimi | Feature 0 sign-off | ADR-0006 (Accepted) |
| INV-006 | background-processing | approved | Mohamed Chehimi | Feature 0 sign-off | ADR-0007 (Accepted) |
| INV-007 | infrastructure | recommended (evidence captured) | Mohamed Chehimi | Feature 0 sign-off | ADR-0008 (Proposed) |
