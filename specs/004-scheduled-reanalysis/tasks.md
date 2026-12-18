# Tasks: Scheduled Background Re-analysis

**Input**: `specs/004-scheduled-reanalysis/spec.md`
**Constitution**: evidence/auditability (I/II/IX), DDD ports (VII), Docker-only (VIII)

- [X] T001 Add job domain port `backend/src/Analysis/Domain/Port/ReanalysisJobPort.php` (enqueue/claim/complete/fail/findPending)
- [X] T002 Add migration `backend/migrations/Version202612170004CreateReanalysisJobSchema.php` with dedupe and claim indexes
- [X] T003 Implement `backend/src/Analysis/Infrastructure/Persistence/DoctrineReanalysisJobStore.php` with `FOR UPDATE SKIP LOCKED`, retry backoff and dead-letter
- [X] T004 Add `listActiveRepositories()` to `RepositoryEvidencePort` and its adapter/registration store
- [X] T005 Allow `trigger_type` / `execution_mode` overrides in `AnalyzeRepositoryHandler::handle()` options
- [X] T006 Implement `backend/src/Analysis/Application/Handler/ScheduleReanalysisHandler.php` (profile drift detection + dedupe enqueue)
- [X] T007 Implement `backend/src/Analysis/Application/Handler/ProcessReanalysisJobHandler.php` (claim, reanalyze, complete/fail)
- [X] T008 Add `app:analysis:schedule-reanalysis` command with `--once` / `--loop` / `--interval`
- [X] T009 Add `app:analysis:worker` command with `--once` / `--loop` / `--poll` / `--limit`
- [X] T010 Add `backend/config/packages/reanalysis.yaml`, environment defaults and DI aliases/arguments in `backend/config/services.yaml`
- [X] T011 Add scheduler and worker services to `compose.yaml` sharing the PHP build/mounts/env
- [X] T012 Add integration tests in `backend/tests/Integration/Analysis/ReanalysisTest.php` for drift, dedupe, background metadata, retry/dead-letter and no-drift
- [X] T013 Add ADR-0010, update ADR-0009 follow-up, runbook, quickstart validation record and glossary
- [X] T014 Run Docker-only gates (`./scripts/verify.sh --gate all`) and commit in coherent slices
