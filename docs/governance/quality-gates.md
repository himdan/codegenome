# Quality Gates Registry

**Status**: Active
**Owner**: Maintainer group

Registry of required quality gates (QualityGate entity). Tooling is selected by
accepted ADRs. The backend workspace is scaffolded under `backend/`; the
frontend workspace is not scaffolded yet, so frontend gates are reported as
pending-with-action rather than silently passing.

| id | name | type | command | approved tooling / ADR | required | blocking | applies_to | owner | evidence_output |
|---|---|---|---|---|---|---|---|---|---|
| QG-001 | Format check | format | `scripts/verify.sh --gate format` | Backend: PHP-CS-Fixer (`@PSR12` + `declare_strict_types`, ADR-0003). Frontend: Prettier (ADR-0002). | yes | yes | `backend/src`, `backend/tests`, `backend/migrations`; frontend when scaffolded | Maintainer group | CI logs / local terminal |
| QG-002 | Lint | lint | `scripts/verify.sh --gate lint` | Backend: PHPStan (ADR-0003). Frontend: ESLint (ADR-0002). | yes | yes | `backend/src`, `backend/tests`; frontend when scaffolded | Maintainer group | CI logs / local terminal |
| QG-003 | Static/type check | type-check | `scripts/verify.sh --gate typecheck` | Backend: PHPStan level 8 (ADR-0003). Frontend: TypeScript `tsc --noEmit` (ADR-0002). | yes (when applicable) | yes | scaffolded typed code areas | Maintainer group | CI logs / local terminal |
| QG-004 | Tests | test | `scripts/test.sh` | Docs conformance + backend PHPUnit (unit + PostgreSQL integration) in Docker (ADR-0003). Frontend Angular test runner when scaffolded (ADR-0002). | yes | yes | `backend/tests`; frontend when scaffolded | Maintainer group | CI logs / test reports |
| QG-005 | Docs/ADR conformance | docs | `scripts/check-foundation-docs.sh` | Foundation conformance script (Feature 0). | yes | yes | docs/, investigations/, specs/ | Maintainer group | CI logs / local terminal |

## Docker execution

- All PHP gates run through `docker compose run --rm php ...` and never require
  host PHP/Composer.
- `scripts/test.sh` and `scripts/verify.sh` are the canonical wrappers; CI calls
  the same scripts.

## Policy

- Required gates run locally and in CI using the same documented commands.
- Any required gate failure blocks merge/acceptance.
- Gate output MUST be actionable (what failed, where, how to fix).
- A gate with approved tooling but no scaffolded project/config is reported as
  pending-with-action (not a silent pass).
- Flaky required gates are defects; waiver requires documented maintainer
  approval and a follow-up issue.
