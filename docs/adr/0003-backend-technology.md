# ADR-0003: Backend Technology for Initial Control Plane

- **ID**: ADR-0003
- **Title**: Backend Technology for Initial Control Plane
- **Status**: Accepted
- **Date**: 2026-12-10
- **Deciders**: Mohamed Chehimi (sole maintainer; recorded consensus, 2026-12-10)

## Context

Feature 0 requires selecting/validating the initial backend technology without implementing business functionality or Git ingestion. CodeGenome needs a modular-monolith control plane that can evolve into ingestion, analysis, lineage, classification, temporal analysis, KPI, and reporting contexts while preserving evidence traceability, reproducibility, and DDD boundaries.

Host constraint: no backend dev toolchains are required on host for PoCs (PHP/Python/Go/Composer executed in Docker only).

INV-001 evaluated three candidates with minimal Docker-only PoCs:
- PHP 8.x + Symfony (Symfony components, Composer, PHPUnit, PHPStan)
- Python 3.x + FastAPI (Pydantic, Pytest, Ruff, mypy)
- Go (standard library net/http, go test/vet/build)

## Decision

**Accepted:** Select **PHP 8.x + Symfony** as the initial backend/control-plane technology for the modular monolith.

This decision applies to the initial control-plane/application architecture. It does **not** require every future computational analysis component to use the same runtime. Heavy Git/AST/metrics workloads must remain behind ports/adapters and async boundaries so specialized analyzers/workers can be introduced later when justified by evidence.

## Alternatives Considered

- **Python 3.x + FastAPI**: viable PoC (build/lint/type-check/test/health check passed in Docker). Strong analysis ecosystem and quick API ergonomics, but requires explicit architectural discipline for DDD boundaries and a clear CPU-bound worker strategy.
- **Go**: viable PoC (vet/test/build/health check passed in Docker). Strong concurrency/runtime simplicity, but less ergonomic for rich DDD application scaffolding and may need more manual conventions; AST ecosystem tradeoffs for future analysis.
- **Additional candidates**: none evaluated (no compelling technical reason identified at this stage).

## Consequences

### Positive
- Strong fit for modular monolith + DDD-style application structure (modules/bounded contexts, DI, explicit application services, Messenger for async jobs).
- Mature testing/static-analysis/tooling ecosystem (PHPUnit, PHPStan) validated in Docker PoC.
- Clear path for control-plane APIs and orchestration.

### Negative / Tradeoffs
- PHP/package version alignment requires strict pinning (PoC exposed PHP 8.3 vs dependency platform requirement >=8.4.1).
- Composer lockfile and pinned base-image digest policy must be enforced for reproducibility.
- Not a blanket choice for all future compute-heavy analysis; specialized workers may be needed.

### Follow-up
- If approved: pin PHP minor/base image digest, commit `composer.lock`, define DDD module/layer enforcement (architecture tests/static rules), and document canonical Docker commands.
- Define async job transport (Symfony Messenger) and persistence/integration adapters in later approved ADRs.
- Re-evaluate analysis-worker runtime only with evidence when workload demands it.
- Approved by Mohamed Chehimi (sole maintainer; recorded consensus), 2026-12-10.

## References

- Investigation: `investigations/INV-001-backend.md`
- PoC: `investigations/poc/inv-001-backend/`
- Spec: `specs/001-project-foundation/spec.md`
- Constitution: `.specify/memory/constitution.md`
- Roadmap: `roadmap.md`

## Supersession

- **Supersedes**: -
- **Superseded by**: -
