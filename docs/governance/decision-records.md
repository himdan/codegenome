# ADR and Specification Decision Rules

**ID**: gov-decision-records  
**Type**: conventions  
**Status**: Draft  
**Owner**: Maintainer group

## Separation of concerns

- **Specifications** (`specs/`) define required outcomes, scope, acceptance criteria, and constraints.
- **ADRs** (`docs/adr/`) record significant decisions, context, alternatives, rationale, consequences, and status.
- ADRs must not duplicate normative spec text; they link to specs.

## Approval

- Decider: maintainer group (recorded consensus, or documented majority when consensus is not possible).
- Approval is recorded by ADR status/date/deciders and referenced evidence.

## When ADR required

- Architecture style/boundary changes
- Technology/tooling selection or replacement
- CI/quality gate policy changes
- Meaningful tradeoffs or constitution-impacting decisions

## Supersession

- Use `Supersedes` / `Superseded by` links bidirectionally.
- Never silently rewrite historical decisions; supersede with a new ADR.
