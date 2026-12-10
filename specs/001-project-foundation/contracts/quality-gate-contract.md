# Contract: Quality Gates and CI

## Required gates (minimum for foundation)

| Gate | Required | Blocking | Evidence |
|---|---|---|---|
| Format check | Yes | Yes | command output/log |
| Lint | Yes | Yes | command output/log |
| Static/type check | Yes when applicable | Yes | command output/log |
| Tests | Yes | Yes | test report/log |
| Docs/ADR conformance check | Yes | Yes | check output/log |

## Rules

- Required gates run locally and in CI using same documented commands.
- Any required gate failure blocks merge/acceptance.
- Gate output MUST be actionable (what failed, where, how to fix).
- Flaky required gates are defects; waiver requires documented maintainer approval
  and follow-up issue (no silent waiver).
- CI reports per-gate status.
