# Contract: Architecture Decision Record (ADR)

## Location and naming

- Directory: `docs/adr/`
- Template: `docs/adr/0000-template.md` (or equivalent approved name)
- Index: `docs/adr/README.md`
- Naming: `NNNN-short-title.md` (zero-padded sequential number, unique)

## Required fields

- ID, Title, Status, Date
- Deciders (maintainer group)
- Context
- Decision
- Alternatives considered
- Consequences (positive/negative)
- References (spec/constitution/investigation)
- Supersedes / Superseded by (when applicable)

## Lifecycle statuses

`Proposed` -> `Accepted` | `Rejected`  
`Accepted` -> `Superseded` | `Deprecated`  
`Proposed` -> `Superseded` (when replaced before acceptance)

## Rules

- Significant foundation decisions MUST have an ADR.
- Acceptance requires maintainer-group recorded consensus (or documented majority).
- Supersession links MUST be bidirectional.
- ADRs record decisions/rationale; specs record required outcomes.
