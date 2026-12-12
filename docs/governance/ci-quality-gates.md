# CI / Quality Gates Policy

**Status**: Draft  
**Owner**: Maintainer group

## Policy

- CI runs the same command entry points as local workflow.
- Required gates: format, lint, static/type check (when applicable), tests, docs/ADR conformance.
- Any required gate failure blocks merge/acceptance.
- Gate output must be actionable (what failed, where, how to fix).
- Evidence (logs/artifacts) retained in CI run.

## Gate command mapping (approved tooling; scaffold pending for code gates)

| Gate | Command | Approved tooling / ADR | Evidence output |
|---|---|---|---|
| format | `scripts/verify.sh --gate format` | PHP-CS-Fixer/PHP_CodeSniffer + Prettier (ADR-0002/0003) | CI log / actionable pending-scaffold message |
| lint | `scripts/verify.sh --gate lint` | PHPStan + ESLint (ADR-0002/0003) | CI log / actionable pending-scaffold message |
| typecheck | `scripts/verify.sh --gate typecheck` | PHPStan + TypeScript `tsc --noEmit` (ADR-0002/0003) | CI log / actionable pending-scaffold message |
| test | `scripts/test.sh` | docs conformance now; PHPUnit / Angular test runner when scaffolded (ADR-0002/0003) | CI log |
| docs/adr conformance | `scripts/check-foundation-docs.sh` | Foundation conformance script | CI log |

## Waivers

No silent waivers. Temporary waiver requires maintainer-group approval, documented reason, and follow-up issue.
