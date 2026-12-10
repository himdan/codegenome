# INV-001: Backend Technology Investigation

- **ID**: INV-001
- **Area**: backend
- **Status**: approved
- **Owner**: Mohamed Chehimi (sole maintainer)
- **Target milestone**: Feature 0 sign-off
- **Decision ADR**: ADR-0003 (Accepted)

## Requirement / Context

Select and validate the initial backend technology for CodeGenome (API/control plane for an engineering analytics platform) per roadmap and Feature 0 constraints. Feature 0 requires no business functionality and no Git ingestion implementation; this investigation validates reproducible toolchain/architecture viability only. No technology is approved without documented evaluation + small PoC/spike and explicit maintainer approval.

Constitution constraints applied: evidence traceability, reproducibility/determinism/version pinning, DDD boundary isolation, testability/CI operability, operational simplicity, no unjustified infrastructure.

**Host constraint (confirmed):** Backend PoCs must not require host-installed PHP, Python, Go, Composer, or other backend development toolchains. Host has `python3` installed but all PoC commands were executed in Docker only. No frontend toolchains on host (see INV-002).

## Candidates

- **Candidate A (preferred provisional, pending approval):** PHP 8.x + Symfony (Symfony components, Composer, PHPUnit, PHPStan).
- **Candidate B:** Python 3.x + FastAPI (Pydantic, Pytest, Ruff, mypy).
- **Candidate C:** Go (standard library `net/http`, Go test/vet/build tooling).

No additional candidates added.

## Evaluation Criteria

- **A. Constitution fit / reproducibility:** exact runtime/dependency version pinning, reproducible installs, lockfile support, deterministic Docker builds, explicit config/env management.
- **B. DDD / architectural isolation:** modular monolith support, bounded contexts, domain logic independent of framework/infrastructure, explicit use cases/domain events, dependency-direction enforcement, domain tests without booting framework.
- **C. Testing / CI:** unit/integration/architecture testing, static analysis/quality tooling, Docker-based CI execution, reproducible test envs, practical test execution time.
- **D. Operational simplicity:** runtime footprint, background jobs, DB/message broker integration, logging/monitoring/error handling, local+CI ease.
- **E. CodeGenome workload suitability:** Git clone/history traversal, large commit histories, file/dir change analysis, AST parsing/source analysis, lineage reconstruction/classification, churn/rework calculations, CPU/memory intensive jobs, incremental/async processing. Distinguish API/control plane vs computational analysis workloads; backend must not force every future analyzer to same runtime.

## Comparative Matrix (evidence + assessment)

| Criterion | PHP 8.x + Symfony (A) | Python 3.x + FastAPI (B) | Go (C) |
|---|---|---|---|
| Docker-only PoC reproducibility | **Pass (with pinning caveat).** Scaffold+deps+lint+static analysis+test+runtime check all ran in Docker. Initial build used `php:8.3-cli-alpine` but Composer-resolved deps required PHP >=8.4.1 (platform check failure); fixed by pinning `php:8.4-cli-alpine`. Composer lockfile can pin deps; PoC did not commit lockfile (generated during build). | **Pass (with fix).** Build ran in Docker with pinned `requirements.txt`. First build failed due missing `PYTHONPATH` for pytest import; fixed in Dockerfile. No lockfile beyond pinned requirements (pip-tools/uv lock recommended). | **Pass.** Minimal module build/test/vet/run all in Docker. `go.mod` pins Go line; no external deps in PoC. |
| Runtime/dependency pinning | Base images pinned by tag+digest recorded; Composer deps resolved at build time (not committed lock). Symfony components resolved to 7.4/8.x per constraints; should commit `composer.lock` for real project. | `python:3.13-slim` digest recorded; Python deps pinned in `requirements.txt`. | `golang:1.24-alpine` digest recorded; stdlib only. |
| DDD/modular monolith fit | Strong fit. Symfony supports modular bundles/modules, DI, Messenger, config boundaries; domain can be kept framework-free with explicit application services/ports. Needs discipline to avoid framework-coupled domain. | Good fit with explicit architecture. FastAPI is lightweight; DDD boundaries possible but require team conventions (no built-in module boundary enforcement). | Good fit with package/module boundaries; requires conventions. Strong explicit interfaces; less framework scaffolding. |
| Testability / static analysis | PHPUnit + PHPStan executed in PoC. Symfony supports domain tests without booting kernel if structured well. | Pytest + Ruff + mypy executed in PoC. FastAPI apps testable via TestClient; domain tests easy if isolated. | `go test` + `go vet` built-in; easy fast tests. Static analysis ecosystem good. |
| CI/Docker execution | Practical; image larger than Go, smaller than some Python ML stacks. Composer install adds time. | Practical; pip install/downloads noticeable in PoC. | Fastest/ simplest build+test loop in PoC. |
| Operational simplicity | Good for API/control plane; mature ecosystem. Background jobs via Messenger. Runtime requires PHP-FPM/CLI patterns for real app. | Simple API dev; good async support; background workers need explicit setup (Celery/RQ/Temporal/etc.). | Very simple deploy/runtime (single static binary). Concurrency primitives strong. |
| CodeGenome workload suitability (initial control plane) | Suitable for API/control plane, orchestration, DDD domain, persistence integration. For heavy Git/AST/compute workloads, may need async workers and possibly specialized analyzers; architecture must allow that. | Strong for analysis/prototyping and Python AST/data ecosystem; good for CPU/IO orchestration but GIL/multiprocess tradeoffs for CPU-bound work. | Strong for concurrent Git/history processing and long-running workers; AST ecosystem less rich than Python/TS for some languages; may call specialized analyzers. |
| Risk / constraints observed | PHP version drift in packages requires explicit platform pinning; must commit lockfile and pin PHP/base image consistently. | Dependency ecosystem moves fast; pinning/lock discipline required. Python runtime heavier for simple control plane than Go. | Lower framework ergonomics for CRUD/API than Symfony/FastAPI; more manual architecture choices. |

## Evidence

### Environment / host constraint

- Host: Linux; `python3` present on host (not used for PoCs). No PHP/Composer/Go toolchains required.
- Docker used for all PoC commands.
- Image digests recorded:
  - `python:3.13-slim` -> `python@sha256:168d3a5d10f2152f8e8d77b6843ac82c22a846cfefeef7afdf9aa630404e82a7`
  - `golang:1.24-alpine` -> `golang@sha256:8bee1901f1e530bfb4a7850aa7a479d17ae3a18beb6e09064ed54cfd245b7191`
  - `php:8.3-cli-alpine` -> `php@sha256:c3d0127b2eca76fbbab1ea15f4832b4981a22826f5cccfe0cdc350a4fea02118` (initial failed attempt)
  - `php:8.4-cli-alpine` -> `php@sha256:27dfa2ee8fca616cd19da27b5e14393f0345e531a258d19182fbb0534b17353f` (working PoC)
  - `composer:2.8` -> `composer@sha256:5248900ab8b5f7f880c2d62180e40960cd87f60149ec9a1abfd62ac72a02577c`

PoC source: `investigations/poc/inv-001-backend/`.

### Candidate C: Go (PoC executed)

Files: `investigations/poc/inv-001-backend/go/` (`go.mod`, `main.go`, `main_test.go`, `Dockerfile`).

Exact commands:
- `docker build -t inv001-go investigations/poc/inv-001-backend/go`
  - Result: **PASS**. Docker build ran `go vet ./... && go test ./... && go build -o /out/healthcheck .` (all inside Docker). Image built/tagged `inv001-go:latest`.
- `docker run --rm inv001-go /out/healthcheck` (background) + `docker run --rm --network container:<id> curlimages/curl:8.12.1 -s http://localhost:8080/health`
  - Result: **PASS**. Health endpoint returned `{"status":"ok"}`.

Observed: minimal stdlib HTTP service, no external dependencies.

### Candidate B: Python + FastAPI (PoC executed)

Files: `investigations/poc/inv-001-backend/python-fastapi/` (`requirements.txt`, `app/main.py`, `tests/test_health.py`, `Dockerfile`).

Exact commands:
- `docker build -t inv001-python-fastapi investigations/poc/inv-001-backend/python-fastapi` (first attempt)
  - Result: **FAIL** (exit 2). `pytest -q` failed with `ModuleNotFoundError: No module named 'app'` during collection. Evidence: `/tmp/opencode/inv001-python-build.log`.
- Fix: set `ENV PYTHONPATH=/app` in Dockerfile.
- `docker build -t inv001-python-fastapi investigations/poc/inv-001-backend/python-fastapi` (second attempt)
  - Result: **PASS**. Docker build ran `ruff check . && mypy app && pytest -q` successfully.
- `docker run --rm inv001-python-fastapi python -c "from fastapi.testclient import TestClient; from app.main import app; c=TestClient(app); r=c.get('/health'); print(r.status_code); print(r.json())"`
  - Result: **PASS**. Output: `200` and `{'status': 'ok'}`.

Pinned deps (`requirements.txt`): `fastapi==0.115.6`, `uvicorn==0.34.0`, `pytest==8.3.4`, `httpx==0.28.1`, `ruff==0.9.6`, `mypy==1.15.0`.

### Candidate A: PHP + Symfony (PoC executed)

Files: `investigations/poc/inv-001-backend/php-symfony/` (`composer.json`, `phpunit.xml.dist`, `phpstan.neon`, `src/Controller/HealthController.php`, `tests/HealthControllerTest.php`, `Dockerfile`).

Exact commands:
- `docker build -t inv001-php-symfony investigations/poc/inv-001-backend/php-symfony` (first attempt, `php:8.3-cli-alpine`, composer install with `--ignore-platform-req=ext-ctype`)
  - Result: **FAIL**. Composer resolved dependencies requiring PHP >= 8.4.1 (`platform_check.php` fatal error; host/runtime in image was 8.3.37). Evidence: `/tmp/opencode/inv001-php-build.log`.
- Fix: switched to `php:8.4-cli-alpine`, used `--ignore-platform-req=php` only for deps stage as needed for build reproducibility check, added `php -l` lint.
- `docker build -t inv001-php-symfony investigations/poc/inv-001-backend/php-symfony` (second attempt)
  - Result: **PASS**. Docker build ran `php -l src/Controller/HealthController.php && php vendor/bin/phpstan analyse --no-progress && php vendor/bin/phpunit` successfully (PHPUnit: `OK (1 test, 2 assertions)`).
- `docker run --rm inv001-php-symfony php -r "require 'vendor/autoload.php'; $c=new App\\Controller\\HealthController(); echo $c->health()->getContent().PHP_EOL;"`
  - Result: **PASS**. Output: `{"status":"ok"}`.

Observed: Symfony 7.4 components resolved by Composer (including http-foundation/http-kernel/routing/yaml/framework-bundle dependencies). Real project must commit `composer.lock` and pin PHP version consistently.

## Proof of Concept / Spike

- **Scope**: Minimal Docker-only scaffold per candidate with dependency install, health check, automated test, and compile/type/static-analysis command where applicable. No business functionality, no Git/AST pipeline benchmark.
- **Commands run**: See Evidence section (exact commands and outcomes recorded).
- **Result**: **EVIDENCE CAPTURED FOR ALL 3 CANDIDATES**. All three are technically viable for a minimal reproducible Dockerized scaffold after small PoC fixes (Python import path; PHP runtime pin alignment). No full-scale performance claim.
- **Constraints observed**:
  - Docker-only execution is feasible for all candidates.
  - Pinning must include base-image digest/tag policy and lockfiles (`composer.lock`, Python lock/constraints strategy, Go sum/module workflow when deps exist).
  - PHP/Symfony dependency resolution can require newer PHP than assumed; platform/version pinning must be explicit.
  - Python test runtime needs explicit import path/project packaging convention.
  - PoC does not prove large-scale Git/AST/churn workload performance.

## Risks / Tradeoffs

- **PHP + Symfony**: strong DDD/modular-monolith ergonomics and explicit app structure; risk of framework coupling if boundaries not enforced; PHP version/package drift needs strict pinning.
- **Python + FastAPI**: strong developer ergonomics and data/analysis ecosystem; CPU-bound analysis may require multiprocessing/worker design; packaging discipline needed.
- **Go**: excellent concurrency/deployment simplicity; may be less ergonomic for rich domain/CRUD and some AST ecosystems.
- **Cross-cutting**: selecting one backend runtime for API/control plane must not block specialized analysis workers later (constitution/architecture constraint).

## Recommendation

**Approved selection: PHP 8.x + Symfony (Candidate A)** for the initial backend/control-plane modular monolith. Approved by Mohamed Chehimi (sole maintainer; recorded consensus), 2026-12-10.

Rationale: strongest fit for explicit modular DDD application structure (bounded contexts, DI, Messenger, mature testing/static-analysis ecosystem) with acceptable Docker-based reproducibility after version pinning. This recommendation is based on small-scope PoC viability + architectural fit, not performance proof.

**Guardrail:** keep Git/AST/compute-heavy analysis behind ports/adapters and async jobs so specialized analyzers/workers (possibly other runtimes) can be introduced later without contaminating the core domain model.

## Unresolved Questions

- Confirm final PHP minor version and base image policy (8.4.x pinned digest) and Composer lockfile workflow.
- Define boundary enforcement approach (Deptrac/PHPStan rules/architecture tests) for DDD layers.
- Decide async/message bus for background jobs (Symfony Messenger transport) in a later approved ADR when needed.
- Define strategy for heavy Git/AST analysis workloads (in-process worker vs isolated worker service) when evidence requires it.

## References

- Spec: `specs/001-project-foundation/spec.md`
- Constitution: `.specify/memory/constitution.md`
- Roadmap: `roadmap.md`
- ADR: `docs/adr/0003-backend-technology.md` (Proposed)
- PoC: `investigations/poc/inv-001-backend/`
