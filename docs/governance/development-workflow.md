# Development Workflow Registry

**Status**: Draft  
**Owner**: Maintainer group

Registry of standard workflows (DevelopmentWorkflow entity). Local and CI use the same entry points.

| name | purpose | entrypoint | prerequisites | inputs | expected_outcome | failure_modes | used_by |
|---|---|---|---|---|---|---|---|
| bootstrap | bootstrap | `scripts/bootstrap.sh` | git, docker, docker compose, bash | `.env` (optional) | prereqs checked; repo ready; idempotent | missing docker/compose; permission denied; missing script | both |
| start | start | `scripts/start.sh` | bootstrap complete | `.env` (optional), compose.yaml when justified | baseline components started or explicit no-runtime-service message | missing compose service when required; port conflict | both |
| stop | stop | `scripts/stop.sh` | start attempted | compose.yaml when justified | components stopped or explicit no-runtime-service message | orphaned containers; missing compose file when required | both |
| status | status | `scripts/status.sh` | bootstrap complete | compose.yaml when justified | clear health/status output | docker daemon unavailable; unhealthy service | both |
| test | test | `scripts/test.sh` | bootstrap complete | test config | tests/checks pass with exit code | failing tests; missing test tooling ADR/config | both |
| verify | quality | `scripts/verify.sh` | bootstrap complete | gate selection | required gates run with actionable pass/fail | missing tooling ADR; gate failure | both |
| check-docs | quality | `scripts/check-foundation-docs.sh` | bash, python3 | repo files | docs/ADR/investigation conformance pass | missing required file/field/link | both |

## Rules

- Commands documented in docs index and runbooks.
- Deterministic for same inputs/config.
- No undocumented manual steps.
- CI invokes the same command wrappers.
