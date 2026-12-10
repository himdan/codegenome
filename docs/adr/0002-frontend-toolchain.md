# ADR-0002: Frontend Toolchain for Future Analytics UI

- **ID**: ADR-0002
- **Title**: Frontend Toolchain for Future Analytics UI
- **Status**: Accepted
- **Date**: 2026-12-10
- **Deciders**: Mohamed Chehimi (sole maintainer; recorded consensus, 2026-12-10)

## Context

Feature 0 requires selecting/validating the future frontend toolchain without implementing business UI or frontend runtime integration. The roadmap targets a rich engineering analytics dashboard; the constitution requires reproducibility/version pinning, DDD boundary fit, testability/CI operability, explainability support, and operational simplicity.

Host constraint (confirmed): no frontend toolchain is installed on the host machine (no Node/npm/npx/pnpm/yarn). Frontend scaffolding and all frontend CLI commands must run in Docker.

INV-002 compared Angular + TypeScript (preferred) and React + TypeScript + Vite via minimal Dockerized Node scaffolding/build/type-check/test command spikes.

## Decision

**Accepted:** Select **Angular + TypeScript** as the future frontend toolchain.

No frontend runtime/service is added to Feature 0 baseline. This ADR records toolchain selection only (no business UI). Host constraint: no frontend toolchain is installed on host; scaffolding and all frontend CLI commands must run in Docker.

## Alternatives Considered

- **React + TypeScript + Vite**: PoC validated scaffold/install/build/type-check/lint quickly in container; default template lacked test script and requires more explicit architecture/tooling conventions.
- **Defer frontend toolchain decision**: rejected for now because Feature 0 requires documented evaluation + PoC/spike evidence for required technology areas; deferral would still need evidence/ADR and would delay dashboard readiness.

## Consequences

### Positive
- Angular provides structured conventions suited to a complex analytics dashboard and feature-oriented organization.
- TypeScript-first toolchain supports maintainability and CI checks.

### Negative / Tradeoffs
- Angular PoC install/build/test not fully validated yet in tested environment (npm install `edgesOut` error under npm 10.9.9; retry pending).
- Heavier baseline than minimal React/Vite scaffold.

### Follow-up
- Pin scaffold/tool/runtime versions and document canonical Docker-based scaffold/CLI commands in runbook/governance (no host Node/npm/pnpm/yarn required).
- Record the npm-version workaround (npm 11.7.0) or pin a known-good image/workflow for Angular scaffolding.
- Approved by Mohamed Chehimi (sole maintainer; recorded consensus), 2026-12-10.

## References

- Investigation: `investigations/INV-002-frontend.md`
- Spec: `specs/001-project-foundation/spec.md`
- Constitution: `.specify/memory/constitution.md`
- Roadmap: `roadmap.md`

## Supersession

- **Supersedes**: -
- **Superseded by**: -
