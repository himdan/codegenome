# CI / Quality Gates Policy

**Status**: Active
**Owner**: Maintainer group

## Policy

- CI runs the same command entry points as the local workflow.
- Required gates: format, lint, static/type check (when applicable), tests,
  docs/ADR conformance.
- Any required gate failure blocks merge/acceptance.
- Gate output must be actionable (what failed, where, how to fix).
- Evidence (logs/artifacts) retained in the CI run.

## Gate command mapping (Docker-wrapped)

| Gate | Command | Tooling / ADR | Evidence output |
|---|---|---|---|
| format | `scripts/verify.sh --gate format` | PHP-CS-Fixer in Docker (`@PSR12` + `declare_strict_types`, ADR-0003) | CI log with dry-run diff for any violation |
| lint | `scripts/verify.sh --gate lint` | PHPStan in Docker (ADR-0003) | CI log |
| typecheck | `scripts/verify.sh --gate typecheck` | PHPStan level 8 in Docker (ADR-0003) | CI log |
| test | `scripts/test.sh` | Docs conformance + PHPUnit (unit + PostgreSQL integration) in Docker (ADR-0003) | CI log |
| docs/adr conformance | `scripts/check-foundation-docs.sh` | Foundation conformance script | CI log |

## Workflow

`.github/workflows/foundation-quality.yml` runs:

1. `./scripts/bootstrap.sh`
2. `./scripts/status.sh`
3. Database migrations for dev + test databases
4. `./scripts/test.sh`
5. `./scripts/verify.sh`
6. `./scripts/check-foundation-docs.sh`

The GitHub runner provides Docker; no PHP/Composer/PostgreSQL setup steps are
allowed outside Docker.

## Waivers

No silent waivers. A temporary waiver requires maintainer-group approval, a
documented reason, and a follow-up issue.
