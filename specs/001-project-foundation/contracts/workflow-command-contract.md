# Contract: Developer Workflow Commands

## Purpose

Provide stable, documented entry points used identically by local developers and
CI for Feature 0 foundation validation.

## Required commands (names may be wrapped, behavior is required)

| Command | Purpose | Required outcome |
|---|---|---|
| `bootstrap` | Install/setup prerequisites and project dependencies | Idempotent setup on clean Docker Compose-capable env |
| `start` | Start required local components | Components running/healthy or actionable error |
| `stop` | Stop required local components | Clean shutdown |
| `status` | Show component/health status | Clear running/not-running state |
| `test` | Run required tests | Pass/fail exit code and report |
| `quality` (or `verify`) | Run required quality gates | Runs same gates as CI; non-zero on failure |

## Rules

- Commands MUST be documented in runbook and README/index.
- Commands MUST be deterministic for same inputs/config.
- Commands MUST not require undocumented manual steps.
- CI MUST invoke the same command/wrapper set (or a strict superset that includes
  all required commands).
- Failure output MUST identify failing check and remediation hint.
