# ADR-0008: Local Infrastructure Baseline

- **ID**: ADR-0008
- **Title**: Local Infrastructure Baseline
- **Status**: Proposed
- **Date**: 2026-12-11
- **Deciders**: Mohamed Chehimi (sole maintainer; pending review)

## Context

Feature 0 requires a reproducible local baseline on a Docker Compose-capable environment while forbidding unjustified infrastructure (FR-004/SC-008). The project currently has no business runtime services; it needs reproducible Docker-based execution for investigations/PoCs and a clear local workflow.

INV-007 confirmed Docker + Docker Compose v2 availability and executed a minimal pinned-image Compose smoke PoC (`alpine:3.20.3`, config/up/cleanup pass). Existing scripts/runbook already implement an explicit no-runtime-service baseline when no `compose.yaml` exists.

## Decision

**Proposed (not approved):** Adopt **Docker + Docker Compose v2 as the local infrastructure baseline**, with **no persistent application/database/worker runtime services and no `compose.yaml` in Feature 0** until a concrete runtime component is justified by an approved ADR/feature need.

When a runtime component is later justified, it must be introduced via pinned images, Compose config, and updated start/stop/status/runbook documentation.

## Alternatives Considered

- **Full local stack now (app/db/worker/frontend services in Compose):** reproducible in principle but unjustified for Feature 0 and increases operational surface.
- **Host-installed toolchains / VM-first / Kubernetes local cluster:** conflicts with Docker-only/no-host-toolchain constraints or adds unnecessary complexity for Feature 0.

## Consequences

### Positive
- Reproducible baseline aligned with Docker Compose clarification and Docker-only PoC evidence.
- Minimal operational surface; no unjustified stateful services.
- Preserves clear upgrade path: scripts already support Compose when `compose.yaml` appears.

### Negative / Tradeoffs
- No always-on integrated runtime stack until a future feature justifies it.
- Docker/Compose version drift across machines remains possible; minimum versions/pinning policy need documentation.

### Follow-up
- Document minimum supported Docker/Compose versions in bootstrap/runbook.
- When adding first justified runtime service: add pinned `compose.yaml`, healthchecks, `.env.example` vars, and update start/stop/status/runbooks.
- Consider CI smoke for Compose once a real compose stack exists.
- Re-review evidence and explicitly approve/reject this ADR (do not mark Accepted silently).

## References

- Investigation: `investigations/INV-007-infrastructure.md`
- PoC: `investigations/poc/inv-007-infrastructure/`
- Runbook: `docs/runbooks/local-development.md`
- Spec: `specs/001-project-foundation/spec.md`
- Constitution: `.specify/memory/constitution.md`
- Roadmap: `roadmap.md`

## Supersession

- **Supersedes**: -
- **Superseded by**: -
