# Contract: Technology Investigation Record

## Purpose

Ensure every required technology/tooling selection is evidence-based.

## Required fields

- ID (e.g., `INV-001`)
- Area (backend/frontend/database/git-integration/parsing-ast/background-processing/infrastructure/developer-tooling)
- Status (planned | in-progress | evidence-complete | recommended | approved | rejected)
- Owner
- Target milestone
- Context / requirement
- Candidates considered
- Evaluation criteria (must include constitution-fit)
- Evidence (links, notes, data)
- Proof of concept/spike summary (commands, result, constraints)
- Risks/tradeoffs
- Recommendation
- Related ADR (required for approved selection)

## Rules

- No selection is "approved" without documented evaluation + small PoC/spike.
- Pending/in-progress records MUST have owner and target milestone.
- Required areas MUST NOT be pending at Feature 0 sign-off.
- Records are versioned in repository and linked from ADRs/specs.
