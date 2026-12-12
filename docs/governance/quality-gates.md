# Quality Gates Registry

**Status**: Draft  
**Owner**: Maintainer group

Registry of required quality gates (QualityGate entity). Tooling is selected by
accepted ADRs, but Feature 0 has no application source scaffold yet. Until a
scaffolded project manifest/config exists for a selected tool, `scripts/verify.sh`
MUST report the gate as pending-with-action (no silent pass, no guessed command).

| id | name | type | command | approved tooling / ADR | required | blocking | applies_to | owner | evidence_output |
|---|---|---|---|---|---|---|---|---|---|
| QG-001 | Format check | format | `scripts/verify.sh --gate format` | Backend: PHP-CS-Fixer / PHP_CodeSniffer (ADR-0003). Frontend: Prettier (ADR-0002). | yes | yes | scaffolded source areas when present | Maintainer group | CI logs / local terminal |
| QG-002 | Lint | lint | `scripts/verify.sh --gate lint` | Backend: PHPStan (ADR-0003). Frontend: ESLint (ADR-0002). | yes | yes | scaffolded source areas when present | Maintainer group | CI logs / local terminal |
| QG-003 | Static/type check | type-check | `scripts/verify.sh --gate typecheck` | Backend: PHPStan static analysis (ADR-0003). Frontend: TypeScript `tsc --noEmit` (ADR-0002). | yes (when applicable) | yes | scaffolded typed code areas when present | Maintainer group | CI logs / local terminal |
| QG-004 | Tests | test | `scripts/test.sh` | Foundation docs check now; backend PHPUnit / frontend Angular test runner when scaffolded (ADR-0002/0003). | yes | yes | foundation checks now; project test suites when scaffolded | Maintainer group | CI logs / test reports |
| QG-005 | Docs/ADR conformance | docs | `scripts/check-foundation-docs.sh` | Foundation conformance script (Feature 0). | yes | yes | docs/, investigations/, specs/ | Maintainer group | CI logs / local terminal |

## Policy

- Required gates run locally and in CI using same documented commands.
- Any required gate failure blocks merge/acceptance.
- Gate output MUST be actionable (what failed, where, how to fix).
- A gate with approved tooling but no scaffolded project/config is reported as pending-with-action (not a silent pass).
- Flaky required gates are defects; waiver requires documented maintainer approval and follow-up issue.
