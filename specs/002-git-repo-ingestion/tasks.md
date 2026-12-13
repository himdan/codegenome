# Tasks: Git Repository Ingestion

**Input**: Design documents from `/specs/002-git-repo-ingestion/`
**Prerequisites**: plan.md (required), spec.md (required), research.md, data-model.md, contracts/, quickstart.md

**Tests**: Included (required by constitution for new behavior; not explicitly requested in spec but necessary for acceptance).

**Organization**: Tasks are grouped by user story to enable independent implementation and testing of each story.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Can run in parallel (different files, no dependencies)
- **[Story]**: Which user story this task belongs to (e.g., US1, US2, US3)
- Every task includes an exact file path

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Create the minimal Symfony/PHP + PostgreSQL scaffold needed for Feature 1 (Docker-only).

- [X] T001 Create Feature 1 backend scaffold directories per plan in `backend/src/Ingestion/Domain/Model/.gitkeep`, `backend/src/Ingestion/Domain/Value/.gitkeep`, `backend/src/Ingestion/Domain/Service/.gitkeep`, `backend/src/Ingestion/Domain/Port/.gitkeep`, `backend/src/Ingestion/Application/Command/.gitkeep`, `backend/src/Ingestion/Application/Handler/.gitkeep`, `backend/src/Ingestion/Application/DTO/.gitkeep`, `backend/src/Ingestion/Infrastructure/Git/.gitkeep`, `backend/src/Ingestion/Infrastructure/Persistence/.gitkeep`, `backend/src/Ingestion/Infrastructure/Console/.gitkeep`, `backend/tests/Unit/Ingestion/.gitkeep`, and `backend/tests/Integration/Ingestion/.gitkeep`
- [X] T002 Initialize Symfony/PHP project manifest and dependencies (Symfony Console/Config/DependencyInjection, Doctrine DBAL/ORM, Doctrine Migrations, PHPUnit, PHPStan) in `backend/composer.json` and `backend/composer.lock`
- [X] T003 [P] Add Docker-only PHP app and PostgreSQL runtime configuration for Feature 1 in `compose.yaml`, `backend/docker/php/Dockerfile`, and `backend/.dockerignore`
- [X] T004 [P] Add Symfony bootstrap/kernel/console entry points in `backend/bin/console`, `backend/src/Kernel.php`, `backend/config/services.yaml`, and `backend/config/packages/doctrine.yaml`
- [X] T005 [P] Configure PHPUnit and PHPStan for the new scaffold in `backend/phpunit.xml.dist`, `backend/phpstan.neon`, and `backend/tests/bootstrap.php`
- [X] T006 [P] Update command wrappers for Docker-only app workflow in `scripts/bootstrap.sh`, `scripts/start.sh`, `scripts/status.sh`, `scripts/test.sh`, and `scripts/verify.sh` (bootstrap/start/status manage compose services; test.sh runs PHPUnit in Docker; verify.sh runs docs check plus scaffolded PHP gates in Docker)

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Core domain/infrastructure needed before any user story.

**⚠️ CRITICAL**: No user story work can begin until this phase is complete.

- [X] T007 Create base domain enums/value objects for source kind, run status, and scope in `backend/src/Ingestion/Domain/Value/SourceKind.php`, `backend/src/Ingestion/Domain/Value/IngestionRunStatus.php`, and `backend/src/Ingestion/Domain/Value/ScopeRef.php` (data-model.md: `RepositoryRegistration.source_kind/status`, `IngestionRun.status`, `IngestionRun.requested_scope/resolved_scope_ref`)
- [X] T008 [P] Implement canonical repository identity normalization and credential-redaction rules in `backend/src/Ingestion/Domain/Service/RepositoryIdentityNormalizer.php` and `backend/src/Ingestion/Domain/Service/SourceReferenceSanitizer.php`
- [X] T009 [P] Define ingestion ports and DTOs in `backend/src/Ingestion/Domain/Port/GitHistoryPort.php`, `backend/src/Ingestion/Domain/Port/IngestionStorePort.php`, `backend/src/Ingestion/Application/DTO/CommitEvidenceDTO.php`, and `backend/src/Ingestion/Application/DTO/FileChangeEvidenceDTO.php`
- [X] T010 Create initial PostgreSQL schema migration for repository/run/evidence/watermark tables and uniqueness constraints in `backend/migrations/Version202612120001CreateIngestionSchema.php` (data-model.md: `RepositoryRegistration.canonical_identity`, `RepositoryAlias.normalized_alias_identity`, `CommitEvidence.repository_id+commit_sha`, `FileChangeEvidence.ordinal`, `IngestionWatermark.repository_id+scope_ref`)
- [X] T011 [P] Implement Doctrine persistence mappings/repositories for core records in `backend/src/Ingestion/Infrastructure/Persistence/DoctrineRepositoryRegistrationStore.php` and `backend/src/Ingestion/Infrastructure/Persistence/DoctrineIngestionRunStore.php`
- [X] T012 [P] Implement safe error/diagnostics model and run transition guard in `backend/src/Ingestion/Domain/Service/IngestionRunTransitionGuard.php` and `backend/src/Ingestion/Application/DTO/SafeIngestionError.php` (data-model.md: `IngestionRun.status` transitions, `IngestionRun.error_category/safe_error_message`)
- [X] T013 [P] Add shared test fixtures/helpers for Git fixtures and DB-backed integration tests in `backend/tests/Integration/Ingestion/FixtureGitRepositoryFactory.php` and `backend/tests/Integration/Ingestion/DatabaseTestCase.php`
- [X] T014 Configure console command wiring and service autowiring for ingestion module in `backend/config/services.yaml` (register ingestion handlers/commands as services)

**Checkpoint**: Foundation ready - user story implementation can begin.

---

## Phase 3: User Story 1 - Register a Repository for Analysis (Priority: P1) 🎯 MVP

**Goal**: Register local/HTTPS repositories with canonical identity, validation, and duplicate/alias handling.

**Independent Test**: Run `app:repository:register` for a valid local path and HTTPS URL; verify canonical record creation, duplicate handling, and actionable validation errors.

### Tests for User Story 1

- [X] T015 [P] [US1] Add unit tests for source validation and identity normalization in `backend/tests/Unit/Ingestion/RepositoryIdentityNormalizerTest.php`
- [X] T016 [P] [US1] Add integration test for register command success/duplicate/invalid-input cases in `backend/tests/Integration/Ingestion/RegisterRepositoryCommandTest.php`

### Implementation for User Story 1

- [X] T017 [P] [US1] Create repository registration and alias domain models in `backend/src/Ingestion/Domain/Model/RepositoryRegistration.php` and `backend/src/Ingestion/Domain/Model/RepositoryAlias.php` (data-model.md: `RepositoryRegistration.*`, `RepositoryAlias.*`)
- [X] T018 [P] [US1] Add registration command/result DTOs in `backend/src/Ingestion/Application/Command/RegisterRepositoryCommand.php` and `backend/src/Ingestion/Application/DTO/RegisterRepositoryResult.php`
- [X] T019 [US1] Implement registration use-case handler (validate, normalize, dedupe, alias-link) in `backend/src/Ingestion/Application/Handler/RegisterRepositoryHandler.php`
- [X] T020 [US1] Implement repository registration persistence methods (find/create/link alias) in `backend/src/Ingestion/Infrastructure/Persistence/DoctrineRepositoryRegistrationStore.php` (data-model.md: `RepositoryRegistration.canonical_identity/primary_source_reference`, `RepositoryAlias.normalized_alias_identity`)
- [X] T021 [US1] Implement `app:repository:register` console command per contract in `backend/src/Ingestion/Infrastructure/Console/RegisterRepositoryConsoleCommand.php`
- [X] T022 [US1] Add repository status query/read model for last-run/watermark observability in `backend/src/Ingestion/Application/DTO/RepositoryStatusResult.php` and `backend/src/Ingestion/Infrastructure/Persistence/DoctrineRepositoryRegistrationStore.php`

**Checkpoint**: US1 is independently functional and testable.

---

## Phase 4: User Story 2 - Ingest Git History as Evidence (Priority: P1)

**Goal**: Trigger synchronous ingestion run and capture commit/file-change evidence with auditable run records.

**Independent Test**: Register a fixture repo, run `app:ingestion:run`, then verify run record + commit/file-change evidence rows and status output.

### Tests for User Story 2

- [X] T023 [P] [US2] Add unit tests for Git output parsing (commit metadata, rename/copy/binary/merge parents) in `backend/tests/Unit/Ingestion/GitCliAdapterParsingTest.php`
- [X] T024 [P] [US2] Add integration test for initial ingestion run and evidence persistence in `backend/tests/Integration/Ingestion/IngestRepositoryCommandTest.php`

### Implementation for User Story 2

- [X] T025 [P] [US2] Create ingestion run, commit evidence, and file-change evidence domain models in `backend/src/Ingestion/Domain/Model/IngestionRun.php`, `backend/src/Ingestion/Domain/Model/CommitEvidence.php`, and `backend/src/Ingestion/Domain/Model/FileChangeEvidence.php` (data-model.md: `IngestionRun.status/counts`, `CommitEvidence.raw/utc timestamps`, `FileChangeEvidence.change_type/old_path/new_path`)
- [X] T026 [P] [US2] Implement Git CLI adapter probe/scope/commit listing/commit detail operations in `backend/src/Ingestion/Infrastructure/Git/GitCliAdapter.php` (data-model.md: `IngestionRun.git_adapter_version/resolved_scope_ref/resolved_head_sha`, `CommitEvidence.*`)
- [X] T027 [US2] Implement Git CLI adapter file-change parsing (name-status/numstat/rename-copy/binary) in `backend/src/Ingestion/Infrastructure/Git/GitCliAdapter.php` (data-model.md: `FileChangeEvidence.ordinal/change_type/path/old_path/new_path/additions/deletions/is_binary/rename_score/copy_score`)
- [X] T028 [US2] Implement ingestion run/evidence persistence methods (create/finalize run, insert evidence, counts) in `backend/src/Ingestion/Infrastructure/Persistence/DoctrineIngestionRunStore.php` (data-model.md: `IngestionRun.*`, `CommitEvidence.repository_id+commit_sha`, `FileChangeEvidence` deterministic key)
- [X] T029 [US2] Implement ingestion use-case handler for initial sync run (default-branch scope, run lifecycle, evidence capture) in `backend/src/Ingestion/Application/Handler/IngestRepositoryHandler.php` (data-model.md: `IngestionRun.status/started_at/finished_at`, `CommitEvidence.ingestion_run_id`, `FileChangeEvidence.ingestion_run_id`)
- [X] T030 [US2] Implement `app:ingestion:run` console command per contract in `backend/src/Ingestion/Infrastructure/Console/IngestRepositoryConsoleCommand.php`
- [X] T031 [US2] Implement `app:ingestion:status` console command and repository/run status lookup in `backend/src/Ingestion/Infrastructure/Console/IngestionStatusConsoleCommand.php`
- [X] T032 [US2] Add raw evidence artifact/reference capture and safe diagnostics persistence in `backend/src/Ingestion/Infrastructure/Persistence/DoctrineIngestionRunStore.php` and `backend/src/Ingestion/Infrastructure/Git/GitCliAdapter.php`

**Checkpoint**: US2 is independently functional; initial ingestion evidence is auditable.

---

## Phase 5: User Story 3 - Incrementally Update Repository Evidence (Priority: P2)

**Goal**: Re-run ingestion idempotently and ingest only new commits while advancing watermark safely.

**Independent Test**: Ingest a fixture repo twice with no changes (no duplicates), add N commits, ingest again (only N ingested, watermark advanced once).

### Tests for User Story 3

- [X] T033 [P] [US3] Add integration test for idempotent re-run and incremental watermark advance in `backend/tests/Integration/Ingestion/IncrementalIngestionTest.php`
- [X] T034 [P] [US3] Add unit test for watermark ancestry/conflict detection rules in `backend/tests/Unit/Ingestion/WatermarkConflictPolicyTest.php`

### Implementation for User Story 3

- [X] T035 [P] [US3] Create watermark domain model and policy service in `backend/src/Ingestion/Domain/Model/IngestionWatermark.php` and `backend/src/Ingestion/Domain/Service/WatermarkConflictPolicy.php` (data-model.md: `IngestionWatermark.last_ingested_commit_sha`, `IngestionWatermark.status`)
- [X] T036 [US3] Implement watermark persistence (load/update active watermark per repo+scope) in `backend/src/Ingestion/Infrastructure/Persistence/DoctrineIngestionRunStore.php` (data-model.md: `IngestionWatermark.repository_id+scope_ref`, `IngestionWatermark.last_ingested_commit_sha/last_successful_run_id`)
- [X] T037 [US3] Add incremental commit selection (`afterSha`/ancestry-safe range) to Git adapter in `backend/src/Ingestion/Infrastructure/Git/GitCliAdapter.php`
- [X] T038 [US3] Update ingestion handler for idempotent no-op and incremental ingest flow in `backend/src/Ingestion/Application/Handler/IngestRepositoryHandler.php` (data-model.md: `IngestionRun.commits_discovered/commits_ingested/commits_skipped`, `IngestionWatermark.status`)
- [X] T039 [US3] Enforce idempotent insert behavior for commit/file-change evidence in `backend/src/Ingestion/Infrastructure/Persistence/DoctrineIngestionRunStore.php` (data-model.md: `CommitEvidence.repository_id+commit_sha`, `FileChangeEvidence` deterministic key)

**Checkpoint**: US3 works independently (idempotent + incremental).

---

## Phase 6: User Story 4 - Diagnose Ingestion Failures Safely (Priority: P3)

**Goal**: Fail safely on invalid source, history rewrite conflict, or limits exceeded without leaking secrets or corrupting prior evidence.

**Independent Test**: Trigger invalid-source, rewritten-history, and limit-exceeded runs; verify failed run status, safe diagnostics, conflict blocking, and preserved prior evidence.

### Tests for User Story 4

- [X] T040 [P] [US4] Add integration test for invalid source safe failure diagnostics in `backend/tests/Integration/Ingestion/IngestionFailureSafetyTest.php`
- [X] T041 [P] [US4] Add integration test for history-rewrite conflict blocking and limit-exceeded safe failure in `backend/tests/Integration/Ingestion/IngestionConflictAndLimitTest.php` (data-model.md: `RepositoryRegistration.status`, `IngestionRun.error_category/conflict_detected`)

### Implementation for User Story 4

- [X] T042 [P] [US4] Implement redaction/error-mapping utilities for git/validation failures in `backend/src/Ingestion/Domain/Service/SourceReferenceSanitizer.php` and `backend/src/Ingestion/Application/DTO/SafeIngestionError.php`
- [X] T043 [US4] Implement history-rewrite detection and repository conflict-state blocking (no incremental ingest while conflicted) in `backend/src/Ingestion/Application/Handler/IngestRepositoryHandler.php` and `backend/src/Ingestion/Infrastructure/Persistence/DoctrineRepositoryRegistrationStore.php` (data-model.md: `RepositoryRegistration.status`, `IngestionRun.conflict_detected`, `IngestionWatermark.status`)
- [X] T044 [US4] Implement configurable safe-limit enforcement (max commits per run, max changed files per commit, max runtime seconds) with transactional fail-safe behavior in `backend/config/packages/ingestion.yaml`, `backend/config/services.yaml`, and `backend/src/Ingestion/Application/Handler/IngestRepositoryHandler.php` (data-model.md: `IngestionRun.config_snapshot`, `IngestionRun.error_category`)
- [X] T045 [US4] Persist and expose safe failure summaries in status command/output in `backend/src/Ingestion/Infrastructure/Persistence/DoctrineIngestionRunStore.php` and `backend/src/Ingestion/Infrastructure/Console/IngestionStatusConsoleCommand.php`
- [X] T046 [US4] Implement explicit operator conflict-resolution action that records actor/reason/timestamp and unblocks repository for ingestion in `backend/src/Ingestion/Application/Command/ResolveIngestionConflictCommand.php`, `backend/src/Ingestion/Application/Handler/ResolveIngestionConflictHandler.php`, `backend/src/Ingestion/Infrastructure/Persistence/DoctrineRepositoryRegistrationStore.php`, and `backend/src/Ingestion/Infrastructure/Console/ResolveIngestionConflictConsoleCommand.php` (contract: `contracts/conflict-resolution-contract.md`)
- [X] T047 [P] [US4] Add integration test proving conflicted repository is blocked until resolution action is recorded, then incremental ingestion can proceed in `backend/tests/Integration/Ingestion/ResolveIngestionConflictCommandTest.php`
- [X] T048 [P] [US4] Document safe ingestion limit policy/defaults, config keys, and fail-safe operator behavior in `docs/runbooks/local-development.md` and `docs/runbooks/validation.md`
- [X] T049 [P] [US4] Document supported HTTPS credential injection mechanism (env/secret mount only), confirm no-persistence/redaction rules, and add verification steps in `docs/runbooks/local-development.md` and `backend/tests/Integration/Ingestion/IngestionFailureSafetyTest.php` (spec FR-024)

**Checkpoint**: US4 works independently; failures are safe and actionable.

---

## Phase 7: Polish & Cross-Cutting Concerns

**Purpose**: Documentation, hardening, and end-to-end validation.

- [X] T050 [P] Update runbooks for Feature 1 Docker/console workflow in `docs/runbooks/bootstrap.md`, `docs/runbooks/local-development.md`, and `docs/runbooks/validation.md`
- [X] T051 [P] Update governance/quality command mappings for scaffolded PHP tooling in `docs/governance/quality-gates.md`, `docs/governance/testing-strategy.md`, and `docs/governance/ci-quality-gates.md` (map Docker-wrapped PHPUnit/PHPStan/format/lint commands)
- [X] T052 Run quickstart validation scenarios and record evidence in `specs/002-git-repo-ingestion/quickstart.md`
- [X] T053 [P] Add/adjust CI workflow for Docker-only PHP tests and quality gates in `.github/workflows/foundation-quality.yml` (use the same scripts: bootstrap/start/status/test/verify)
- [X] T054 Perform final conformance pass (verify FR/AC mapping, scope guard no metrics/lineage/ownership/KPI, commands/docs/contracts aligned) and record evidence in `specs/002-git-repo-ingestion/quickstart.md`

---

## Dependencies & Execution Order

### Phase Dependencies

- **Phase 1 (Setup)**: No dependencies
- **Phase 2 (Foundational)**: Depends on Phase 1 - BLOCKS all user stories
- **Phase 3 (US1)**: Depends on Phase 2
- **Phase 4 (US2)**: Depends on Phase 2 and benefits from US1 registration flow (but handler can be tested with seeded repo)
- **Phase 5 (US3)**: Depends on US2 ingestion flow
- **Phase 6 (US4)**: Depends on US2 ingestion flow; can be parallelized with US3 after T029/T030
- **Phase 7 (Polish)**: Depends on desired user stories completion

### User Story Dependencies

- **US1 (P1)**: Independent after Foundational
- **US2 (P1)**: Depends on Foundational; uses registered repositories (US1) for end-to-end flow
- **US3 (P2)**: Depends on US2 ingestion/watermark baseline
- **US4 (P3)**: Depends on US2 run pipeline; independent of US3 except shared handler file coordination

### Parallel Opportunities

- T003, T004, T005, T006 can run in parallel after T002.
- T008, T009, T011, T012, T013 can run in parallel within Phase 2.
- US1 tests T015/T016 can run in parallel.
- US2 model/adapter tasks T025/T026 can run in parallel.
- US3 tests T033/T034 can run in parallel; US4 tests T040/T041 in parallel.
- Docs/CI tasks T048/T049/T050/T051/T053 can run in parallel (across phases where dependencies allow).

## Parallel Example: User Story 2

```bash
Task: "T023 [US2] Unit tests for Git CLI parsing in tests/Unit/Ingestion/GitCliAdapterParsingTest.php"
Task: "T025 [US2] Create ingestion domain models in src/Ingestion/Domain/Model/IngestionRun.php, src/Ingestion/Domain/Model/CommitEvidence.php, src/Ingestion/Domain/Model/FileChangeEvidence.php"
Task: "T026 [US2] Implement Git CLI adapter probe/scope/list/read operations in src/Ingestion/Infrastructure/Git/GitCliAdapter.php"
```

## Implementation Strategy

### MVP First (US1 + US2)

1. Complete Phase 1: Setup
2. Complete Phase 2: Foundational
3. Complete Phase 3: US1 (repository registration)
4. Complete Phase 4: US2 (initial ingestion evidence capture)
5. **STOP and VALIDATE**: run quickstart scenarios 1-2

### Incremental Delivery

1. Setup + Foundational → scaffold ready
2. US1 → repository registration usable
3. US2 → initial ingestion evidence usable (MVP)
4. US3 → idempotent incremental updates
5. US4 → safe failure/conflict/limit handling
6. Polish → docs/CI/validation evidence

## Notes

- All tasks follow required checklist format (`- [ ] T### [P?] [US?] ... path`).
- Feature 1 scope guard: no LOC/AST/lineage/ownership/KPI/reporting implementation tasks included.
- Docker-only execution is required for all app/test commands.
