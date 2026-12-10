# Bootstrap Runbook

**Status**: Draft  
**Owner**: Maintainer group

## Prerequisites

- Git
- Docker
- Docker Compose v2 (`docker compose`)
- Bash

## Clean setup (Docker Compose-capable environment)

1. Clone the repository.
2. Copy env template if needed:
   ```bash
   cp .env.example .env
   ```
3. Run bootstrap:
   ```bash
   ./scripts/bootstrap.sh
   ```
4. Start baseline components:
   ```bash
   ./scripts/start.sh
   ```
5. Check status:
   ```bash
   ./scripts/status.sh
   ```
6. Run tests and quality checks:
   ```bash
   ./scripts/test.sh
   ./scripts/verify.sh
   ```

## Expected outcome

- Prerequisites validated with actionable errors if missing.
- No undocumented manual steps.
- Baseline start/stop/status commands execute successfully. For Feature 0 default (no runtime service), they return explicit no-runtime-service status.

## Failure modes & remediation

| Symptom | Likely cause | Remediation |
|---|---|---|
| `docker: command not found` | Docker not installed | Install Docker; re-run bootstrap |
| `docker compose` fails | Compose v2 missing | Install Docker Compose v2 plugin |
| permission denied running script | not executable / shell policy | `chmod +x scripts/*.sh` or run via `bash scripts/bootstrap.sh` |
| start fails with compose error | compose.yaml required but missing/invalid | follow `docs/runbooks/local-development.md` baseline decision; add justified compose.yaml only when needed |
