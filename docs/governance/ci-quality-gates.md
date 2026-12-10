# CI / Quality Gates Policy

**Status**: Draft  
**Owner**: Maintainer group

## Policy

- CI runs the same command entry points as local workflow.
- Required gates: format, lint, static/type check (when applicable), tests, docs/ADR conformance.
- Any required gate failure blocks merge/acceptance.
- Gate output must be actionable (what failed, where, how to fix).
- Evidence (logs/artifacts) retained in CI run.

## Gate command mapping (pending tooling ADRs)

| Gate | Command | Evidence output |
|---|---|---|
| format | `scripts/verify.sh --gate format` | CI log |
| lint | `scripts/verify.sh --gate lint` | CI log |
| typecheck | `scripts/verify.sh --gate typecheck` | CI log |
| test | `scripts/test.sh` | CI log |
| docs/adr conformance | `scripts/check-foundation-docs.sh` | CI log |

## Waivers

No silent waivers. Temporary waiver requires maintainer-group approval, documented reason, and follow-up issue.
