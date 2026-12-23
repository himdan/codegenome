# Architecture Decision Records (ADR) Index

**Status**: Draft  
**Owner**: Maintainer group

This directory contains Architecture Decision Records (ADRs) for significant
foundation decisions (architecture, technology, tooling, CI/quality gates).

## Conventions

- Naming: `NNNN-short-title.md` (zero-padded sequential unique number)
- Template: [0000-template.md](0000-template.md)
- ADRs record decisions/rationale; specs record required outcomes (no duplicated normative decision text).

## Lifecycle (ADR.status)

Allowed: `Proposed`, `Accepted`, `Superseded`, `Deprecated`, `Rejected`.

Transitions:
- `Proposed -> Accepted | Rejected`
- `Accepted -> Superseded | Deprecated`
- `Proposed -> Superseded` (if replaced before acceptance)

Supersession rules:
- `ADR.supersedes` and `ADR.superseded_by` MUST be bidirectionally linked.
- The superseding ADR must reference the superseded ADR, and the superseded ADR must be updated to reference the superseding ADR.

## Approval

- Decider: maintainer group (recorded consensus; or documented majority when consensus is not possible).
- Acceptance requires status/date/deciders and links to evidence (investigation/spec/constitution as applicable).

## Index

| ID | Title | Status | Date | Supersedes | Superseded By |
|---|---|---|---|---|---|
| ADR-0000 | Template | N/A | - | - | - |
| ADR-0001 | Modular Monolith with DDD Boundaries for Foundation | Accepted | 2026-12-10 | - | - |
| ADR-0002 | Frontend Toolchain for Future Analytics UI | Accepted | 2026-12-10 | - | - |
| ADR-0003 | Backend Technology for Initial Control Plane | Accepted | 2026-12-10 | - | - |
| ADR-0004 | Database Technology for Evidence and Metrics Store | Accepted | 2026-12-11 | - | - |
| ADR-0005 | Git Integration Strategy | Accepted | 2026-12-11 | - | - |
| ADR-0006 | Parsing and AST Extraction Strategy | Accepted | 2026-12-11 | - | - |
| ADR-0007 | Background Processing Strategy | Accepted | 2026-12-11 | - | - |
| ADR-0008 | Local Infrastructure Baseline | Accepted | 2026-12-12 | - | - |
| ADR-0009 | Analysis Profile Versioning and Parser Runtime Pinning | Accepted | 2026-12-17 | - | - |
| ADR-0010 | Scheduled Profile-Drift Re-analysis | Accepted | 2026-12-17 | - | - |
| ADR-0011 | Profile-Scoped Code Lineage Identity | Accepted | 2026-12-23 | - | - |

## When to create an ADR

- Architecture style/boundary change
- Technology/developer-tool selection or replacement
- CI/quality gate policy change
- Any decision with meaningful tradeoff or constitution impact
