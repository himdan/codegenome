# Bootstrap Runbook

**Status**: Active (Feature 1)
**Owner**: Maintainer group

## Prerequisites

- Git
- Docker
- Docker Compose v2 (`docker compose`)
- Bash

No host PHP, Composer, or PostgreSQL client is required (ADR-0008).

## Clean setup

1. Clone the repository.
2. Copy the env template if needed:
   ```bash
   cp .env.example .env
   ```
3. Run bootstrap:
   ```bash
   ./scripts/bootstrap.sh
   ```
   This validates prerequisites, builds the PHP image, starts PostgreSQL, and
   installs Composer dependencies from `backend/composer.lock` inside Docker.
4. Start services:
   ```bash
   ./scripts/start.sh
   ```
5. Check status:
   ```bash
   ./scripts/status.sh
   ```
6. Apply database migrations:
   ```bash
   docker compose run --rm php php bin/console doctrine:migrations:migrate --no-interaction
   ```
7. Run tests and quality checks:
   ```bash
   ./scripts/test.sh
   ./scripts/verify.sh
   ```

## Expected outcome

- Prerequisites validated with actionable errors if missing.
- `postgres` service healthy and `php` service available.
- Composer dependencies installed from the committed lock file without
  platform-requirement errors.
- Tests and quality gates run in Docker through `scripts/`.
- No undocumented manual host steps.

## Failure modes & remediation

| Symptom | Likely cause | Remediation |
|---|---|---|
| `docker: command not found` | Docker not installed | Install Docker; re-run bootstrap |
| `docker compose` fails | Compose v2 missing | Install Docker Compose v2 plugin |
| permission denied running script | not executable / shell policy | `chmod +x scripts/*.sh` or run via `bash scripts/bootstrap.sh` |
| Composer requires a newer PHP than the image | lock file generated on a different platform | regenerate `backend/composer.lock` inside the runtime container (ADR-0003), then re-run bootstrap |
| `Unable to read the "/app/.env" environment file` | `backend/.env` missing | restore the committed non-secret defaults in `backend/.env` |
| PostgreSQL unhealthy | port conflict or stale volume | inspect `docker compose logs postgres`; adjust `POSTGRES_PORT` or reset the dev volume |
| tests fail to connect to `codegenome_test` | test database not created/migrated | follow the test-database steps in `docs/runbooks/local-development.md` |
