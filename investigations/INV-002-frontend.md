# INV-002: Frontend Toolchain Investigation

- **ID**: INV-002
- **Area**: frontend
- **Status**: approved
- **Owner**: Mohamed Chehimi (sole maintainer)
- **Target milestone**: Feature 0 sign-off
- **Decision ADR**: ADR-0002 (Accepted)

## Requirement / Context

Select and validate the future frontend toolchain for CodeGenome (engineering analytics dashboard) per roadmap/Feature 0 constraints. Feature 0 requires no business UI and no frontend runtime integration; this investigation validates toolchain/architecture suitability only. No technology is approved without documented evaluation + small PoC/spike and maintainer approval.

Constitution constraints applied: evidence traceability, reproducibility/determinism/version pinning, DDD boundary fit, testability/CI operability, operational simplicity, no unjustified runtime infrastructure.

**Host constraint (confirmed):** No frontend toolchain is installed on the host machine (no `node`, `npm`, `npx`, `pnpm`, `yarn`). Frontend scaffolding and all frontend CLI commands must run in Docker.

## Candidates

- **Candidate A (preferred, pending PoC validation):** Angular + TypeScript (Angular CLI scaffold/toolchain).
- **Candidate B:** React + TypeScript + Vite.

## Evaluation Criteria

- Reproducibility and version pinning (lockfiles, deterministic commands, pinned scaffold/tool versions)
- DDD boundary fit / feature-oriented structure (clear UI/domain/integration separation; avoids ad-hoc coupling)
- Testability (unit/component test story, CLI-friendly)
- CI compatibility (headless install/build/type-check/test commands)
- Operational simplicity (bootstrap friction, dependency footprint, local/Docker reproducibility)
- Constitution fit for future analytics UI (explainability/auditability support, maintainability)

## Evidence

Environment used for PoC (local, no frontend tooling on host; Docker used for reproducibility):
- Host check: `node`, `npm`, `npx`, `pnpm`, `yarn` not installed on host machine.
- Docker available on host (`docker` present). All scaffold/CLI commands were executed via `docker run ... node:22-alpine ...`.
- Container runtime: `docker run --rm node:22-alpine node --version` => `v22.24.0`
- `docker run --rm node:22-alpine npm --version` => `10.9.9`

### Candidate B: React + TypeScript + Vite (PoC executed)

Scaffold (exact command):
- `docker run --rm -v /tmp/opencode/frontend-spike:/work -w /work node:22-alpine sh -lc "npm create vite@7.3.2 react-spike -- --template react-ts"` 
  - Result: **FAIL** (`npm error notarget No matching version found for create-vite@7.3.2`, exit 1). Evidence: `/tmp/opencode/frontend-spike/react-create.log`.
- Retry with latest scaffold:
  - `docker run --rm -v /tmp/opencode/frontend-spike:/work -w /work node:22-alpine sh -lc "npm create vite@latest react-spike -- --template react-ts"`
  - Result: **PASS** (scaffolded with `create-vite@9.4.0`, exit 0). Evidence: `/tmp/opencode/frontend-spike/react-create2.log`.

Install/build/type-check/lint/test (exact commands):
- `docker run --rm -v /tmp/opencode/frontend-spike/react-spike:/app -w /app node:22-alpine sh -lc "npm install --package-lock=true"`
  - Result: **PASS** (exit 0; added 28 packages, 0 vulnerabilities). Evidence: `/tmp/opencode/frontend-spike/react-spike/install.log`.
- `docker run --rm -v /tmp/opencode/frontend-spike/react-spike:/app -w /app node:22-alpine sh -lc "npx tsc --noEmit"`
  - Result: **PASS** (exit 0). Evidence: `/tmp/opencode/frontend-spike/react-spike/typecheck.log`.
- `docker run --rm -v /tmp/opencode/frontend-spike/react-spike:/app -w /app node:22-alpine sh -lc "npm run build"`
  - Result: **PASS** (exit 0; `vite v8.4.2`, built in 147ms). Evidence: `/tmp/opencode/frontend-spike/react-spike/build.log`.
- `docker run --rm -v /tmp/opencode/frontend-spike/react-spike:/app -w /app node:22-alpine sh -lc "npm run lint"`
  - Result: **PASS** (exit 0; `oxlint`, 0 warnings/0 errors). Evidence: `/tmp/opencode/frontend-spike/react-spike/lint.log`.
- `docker run --rm -v /tmp/opencode/frontend-spike/react-spike:/app -w /app node:22-alpine sh -lc "npm test"`
  - Result: **FAIL (no script)** (`Missing script: "test"`, exit 1). Evidence: `/tmp/opencode/frontend-spike/react-spike/test.log`.

Observed generated versions (from scaffolded `package.json`):
- `react@^19.3.1`, `react-dom@^19.3.1`, `vite@^8.4.0`, `typescript@~7.0.2`, `oxlint@^1.94.0`, `@vitejs/plugin-react@^6.3.0`.

### Candidate A: Angular + TypeScript (PoC executed)

Scaffold (exact command):
- `docker run --rm -v /tmp/opencode/frontend-spike:/work -w /work node:22-alpine sh -lc "npx -y @angular/cli@21.2.9 new angular-spike --skip-git --style=css --ssr=false --package-manager=npm --skip-install=false --defaults"`
  - Result: **PARTIAL/FAIL at install** (project files scaffolded, but `npm install` failed with `npm error Cannot read properties of null (reading 'edgesOut')`; exit 1). Evidence: `/tmp/opencode/frontend-spike/angular-create.log`.

Retry install / build / type-check / test (exact commands):
- `docker run --rm -v /tmp/opencode/frontend-spike/angular-spike:/app -w /app node:22-alpine sh -lc "npm install --package-lock=false"`
  - Result: **FAIL** (same `edgesOut` error under npm 10.9.9, exit 1). Evidence: `/tmp/opencode/frontend-spike/angular-spike/install.log`.
- `docker run --rm -v /tmp/opencode/frontend-spike/angular-spike:/app -w /app node:22-alpine sh -lc "npm install -g npm@11.7.0 >/tmp/npm-up.log 2>&1 && npm --version && npm install --package-lock=false"`
  - Result: **PASS** after npm upgrade (npm `11.7.0`; install exit 0; 15 vulnerabilities reported by npm audit summary). Evidence: `/tmp/opencode/frontend-spike/angular-spike/install2.log`.
- `docker run --rm -v /tmp/opencode/frontend-spike/angular-spike:/app -w /app node:22-alpine sh -lc "npx tsc --noEmit -p tsconfig.app.json"`
  - Result: **PASS** (exit 0). Evidence: `/tmp/opencode/frontend-spike/angular-spike/typecheck.log`.
- `docker run --rm -v /tmp/opencode/frontend-spike/angular-spike:/app -w /app node:22-alpine sh -lc "npm run build"`
  - Result: **PASS** (exit 0; Angular build complete). Evidence: `/tmp/opencode/frontend-spike/angular-spike/build.log`.
- `docker run --rm -v /tmp/opencode/frontend-spike/angular-spike:/app -w /app node:22-alpine sh -lc "CI=1 npm run test -- --watch=false"`
  - Result: **PASS** (exit 0; 1 test file, 2 tests passed via Vitest/Angular test builder). Evidence: `/tmp/opencode/frontend-spike/angular-spike/test.log`.

Observed generated versions (from scaffolded `package.json`):
- `@angular/*@^21.2.0`, `@angular/cli@^21.2.9`, `@angular/build@^21.2.9`, `typescript@~5.9.2`, `vitest@^4.0.8`, packageManager `npm@10.9.9`.

## Proof of Concept / Spike

- **Scope**: Minimal local scaffolding + dependency install + build/type-check/test/lint command validation for Angular and React+Vite candidates using Dockerized Node runtime. No host Node/npm/npx/pnpm/yarn; all frontend scaffold/CLI commands must run in Docker. No business UI, no runtime integration.
- **Commands run**: See Evidence section (exact commands recorded with outcomes/log paths).
- **Result**: **EVIDENCE COMPLETE (both candidates exercised); preferred candidate validated with workaround**.
  - Angular (preferred): scaffold/install/build/type-check/test all passed after upgrading npm to 11.7.0 in-container (initial npm 10.9.9 install failed with `edgesOut`).
  - React+Vite: scaffold/install/build/type-check/lint passed; default template has no `test` script.
- **Constraints observed**:
  - Host has no frontend toolchain installed (no Node/npm/npx/pnpm/yarn); Docker is required for all frontend scaffold/CLI commands.
  - Dockerized Node provides reproducible execution path for spikes.
  - Vite scaffold version must be pinned/verified (`create-vite@7.3.2` not found; `9.4.0` worked).
  - React template has no default `test` script (needs explicit test runner decision).
  - Angular CLI scaffold install failed under npm 10.9.9 but succeeded with npm 11.7.0; tool/runtime versions must be pinned in ADR/runbook.

## Risks / Tradeoffs

- Angular (preferred): stronger conventions/structure for complex dashboard, but PoC install blocker currently unresolved in tested environment; toolchain heavier.
- React+Vite: fast scaffold/build validated, but test script not included by default and architecture/testing/tooling choices are more fragmented (needs explicit conventions).
- Both: version drift risk if scaffolds use floating/latest tags; Feature 0 must pin tool versions and commands in ADR/runbooks once approved.

## Recommendation

**Approved selection: Angular + TypeScript**. Approved by Mohamed Chehimi (sole maintainer; recorded consensus), 2026-12-10, based on structured architecture/maintainability fit for a complex analytics dashboard and successful Docker-based PoC build/type-check/test (with npm 11.7.0 workaround noted). React+Vite remains a viable alternative but was not selected.

## References

- Spec: `specs/001-project-foundation/spec.md`
- Constitution: `.specify/memory/constitution.md`
- Roadmap: `roadmap.md`
- ADR: `docs/adr/0002-frontend-toolchain.md` (Proposed)
