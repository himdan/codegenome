# CodeGenome Documentation Index

**Status**: Draft (foundation scaffold)  
**Owner**: Maintainer group  
**Purpose**: Single entry point for project governance, architecture, decisions, runbooks, and investigations.

## Authoritative Documents

| Area | Path | Owner | Status | Notes |
|---|---|---|---|---|
| Vision / Roadmap | [../roadmap.md](../roadmap.md) | Maintainer group | Approved (reference) | Product vision and phased roadmap |
| Constitution | [../.specify/memory/constitution.md](../.specify/memory/constitution.md) | Maintainer group | Approved | Non-negotiable engineering/governance rules |
| Feature Specs | [../specs/](../specs/) | Maintainer group | Active | Spec Kit feature specifications |
| Glossary | [glossary.md](glossary.md) | Maintainer group | Draft | Canonical domain terms |
| Architecture | [architecture/README.md](architecture/README.md) | Maintainer group | Draft | Boundaries, data flow, integration constraints |
| ADR Index | [adr/README.md](adr/README.md) | Maintainer group | Draft | Architecture/stack/tooling decisions |
| Governance | [governance/README.md](governance/README.md) | Maintainer group | Draft | Principles, conventions, workflow, quality gates |
| Runbooks | [runbooks/](runbooks/) | Maintainer group | Draft | Bootstrap, local dev, validation |
| Investigations | [../investigations/](../investigations/) | Maintainer group | Draft | Evidence records and PoC/spike results |

## Foundation Workflow Entry Points

- Bootstrap: `scripts/bootstrap.sh` (see [runbooks/bootstrap.md](runbooks/bootstrap.md))
- Start: `scripts/start.sh`
- Stop: `scripts/stop.sh`
- Status: `scripts/status.sh`
- Test: `scripts/test.sh`
- Verify/Quality: `scripts/verify.sh`

> Note: Feature 0 has no required runtime business service by default. See [runbooks/local-development.md](runbooks/local-development.md) for the baseline no-runtime-service decision and health/status behavior.

## Documentation Rules

- This index is the discovery entry point (AC-001). Update it when authoritative docs move or are added.
- Specs define required outcomes; ADRs record significant decisions and rationale.
- New/changed domain terms must be added to [glossary.md](glossary.md).
- Foundation changes must update relevant docs/ADRs/runbooks per `docs/governance/documentation-conventions.md`.
