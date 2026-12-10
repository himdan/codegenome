# Documentation Conventions

**ID**: gov-doc-conventions  
**Type**: conventions  
**Status**: Draft (pending maintainer-group approval)  
**Owner**: Maintainer group  
**Path**: `docs/governance/documentation-conventions.md`  
**References**: `docs/README.md`, `docs/governance/README.md`, `.specify/memory/constitution.md`

## Locations

- Roadmap: `roadmap.md`
- Constitution: `.specify/memory/constitution.md`
- Specs: `specs/NNN-short-name/`
- ADRs: `docs/adr/NNNN-short-title.md`
- Glossary: `docs/glossary.md`
- Architecture: `docs/architecture/`
- Runbooks: `docs/runbooks/`
- Investigations: `investigations/INV-XXX-*.md`

## Naming

- Spec dirs: sequential `NNN-short-name` (per `.specify/init-options.json`).
- ADRs: zero-padded sequential number, kebab-case title.
- Investigations: `INV-XXX-area.md`.

## Required metadata (governance docs)

Each governance doc should declare: ID/title/type/path/owner/status/version/last_reviewed/references (see `docs/governance/README.md`).

## Status values

- Governance docs: `draft | review | approved | superseded`
- ADRs: `Proposed | Accepted | Superseded | Deprecated | Rejected`
- Investigations: `planned | in-progress | evidence-complete | recommended | approved | rejected`

## Cross-references

- Specs link to ADRs for decisions; ADRs link back to specs/constitution/investigations.
- Do not duplicate normative decision text across spec and ADR.
- Add new canonical terms to glossary.

## Update triggers

Update docs when:
- workflow/commands change (runbooks + README + workflow registry)
- a significant decision is made/changed (ADR + index + affected spec)
- domain terms/boundaries change (glossary/architecture)
- quality gates/CI change (quality-gates docs + scripts + workflow)
