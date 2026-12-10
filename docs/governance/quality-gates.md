# Quality Gates Registry

**Status**: Draft  
**Owner**: Maintainer group

Registry of required quality gates (QualityGate entity). Gate commands are
finalized by approved tooling ADRs; until then, scripts must emit clear
"pending tooling ADR" failures rather than guessing tools.

| id | name | type | command | required | blocking | applies_to | owner | evidence_output |
|---|---|---|---|---|---|---|---|---|
| QG-001 | Format check | format | `scripts/verify.sh --gate format` | yes | yes | all tracked source/docs as applicable | Maintainer group | CI logs / local terminal |
| QG-002 | Lint | lint | `scripts/verify.sh --gate lint` | yes | yes | all tracked source as applicable | Maintainer group | CI logs / local terminal |
| QG-003 | Static/type check | type-check | `scripts/verify.sh --gate typecheck` | yes (when applicable) | yes | typed code areas | Maintainer group | CI logs / local terminal |
| QG-004 | Tests | test | `scripts/test.sh` | yes | yes | test suites | Maintainer group | CI logs / test reports |
| QG-005 | Docs/ADR conformance | docs | `scripts/check-foundation-docs.sh` | yes | yes | docs/, investigations/, specs/ | Maintainer group | CI logs / local terminal |

## Policy

- Required gates run locally and in CI using same documented commands.
- Any required gate failure blocks merge/acceptance.
- Gate output MUST be actionable (what failed, where, how to fix).
- Flaky required gates are defects; waiver requires documented maintainer approval and follow-up issue.
