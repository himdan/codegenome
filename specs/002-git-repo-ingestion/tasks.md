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

- [ ] T001 Create Feature 1 backend scaffold directories per plan in `src/Ingestion/Domain/Model/.gitkeep`, `src/Ingestion/Domain/Value/.gitkeep`, `src/Ingestion/Domain/Service/.gitkeep`, `src/Ingestion/Domain/Port/.gitkeep`, `src/Ingestion/Application/Command/.gitkeep`, `src/Ingestion/Application/Handler/.gitkeep`, `src/Ingestion/Application/DTO/.gitkeep`, `src/Ingestion/Infrastructure/Git/.gitkeep`, `src/Ingestion/Infrastructure/Persistence/.gitkeep`, `src/Ingestion/Infrastructure/Console/.gitkeep`, `tests/Unit/Ingestion/.gitkeep`, and `tests/Integration/Ingestion/.gitkeep`
- [ ] T002 Initialize Symfony/PHP project manifest and dependencies (Symfony Console/Config/DependencyInjection, Doctrine DBAL/ORM, Doctrine Migrations, PHPUnit, PHPStan) in `composer.json` and `composer.lock`
- [ ] T003 [P] Add Docker-only PHP app and PostgreSQL runtime configuration for Feature 1 in `compose.yaml`, `docker/php/Dockerfile`, and `.dockerignore`
- [ ] T004 [P] Add Symfony bootstrap/kernel/console entry points in `bin/console`, `src/Kernel.php`, `config/services.yaml`, and `config/packages/doctrine.yaml`
- [ ] T005 [P] Configure PHPUnit and PHPStan for the new scaffold in `phpunit.xml.dist`, `phpstan.neon`, and `tests/bootstrap.php`
- [ ] T006 [P] Update command wrappers for Docker-only app workflow in `scripts/bootstrap.sh`, `scripts/start.sh`, `scripts/status.sh`, `scripts/test.sh`, and `scripts/verify.sh`

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Core domain/infrastructure needed before any user story.

**⚠️ CRITICAL**: No user story work can begin until this phase is complete.

- [ ] T007 Create base domain enums/value objects for source kind, run status, and scope in `src/Ingestion/Domain/Value/SourceKind.php`, `src/Ingestion/Domain/Value/IngestionRunStatus.php`, and `src/Ingestion/Domain/Value/ScopeRef.php`
- [ ] T008 [P] Implement canonical repository identity normalization and credential-redaction rules in `src/Ingestion/Domain/Service/RepositoryIdentityNormalizer.php` and `src/Ingestion/Domain/Service/SourceReferenceSanitizer.php`
- [ ] T009 [P] Define ingestion ports and DTOs in `src/Ingestion/Domain/Port/GitHistoryPort.php`, `src/Ingestion/Domain/Port/IngestionStorePort.php`, `src/Ingestion/Application/DTO/CommitEvidenceDTO.php`, and `src/Ingestion/Application/DTO/FileChangeEvidenceDTO.php`
- [ ] T010 Create initial PostgreSQL schema migration for repository/run/evidence/watermark tables and uniqueness constraints in `migrations/Version202612120001CreateIngestionSchema.php`
- [ ] T011 [P] Implement Doctrine persistence mappings/repositories for core records in `src/Ingestion/Infrastructure/Persistence/DoctrineRepositoryRegistrationStore.php` and `src/Ingestion/Infrastructure/Persistence/DoctrineIngestionRunStore.php`
- [ ] T012 [P] Implement safe error/diagnostics model and run transition guard in `src/Ingestion/Domain/Service/IngestionRunTransitionGuard.php` and `src/Ingestion/Application/DTO/SafeIngestionError.php`
- [ ] T013 [P] Add shared test fixtures/helpers for Git fixtures and DB-backed integration tests in `tests/Integration/Ingestion/FixtureGitRepositoryFactory.php` and `tests/Integration/Ingestion/DatabaseTestCase.php`
- [ ] T014 Configure console command wiring and service autowiring for ingestion module in `config/services.yaml` and `src/Ingestion/Infrastructure/Console/.gitkeep`

**Checkpoint**: Foundation ready - user story implementation can begin.

---

## Phase 3: User Story 1 - Register a Repository for Analysis (Priority: P1) 🎯 MVP

**Goal**: Register local/HTTPS repositories with canonical identity, validation, and duplicate/alias handling.

**Independent Test**: Run `app:repository:register` for a valid local path and HTTPS URL; verify canonical record creation, duplicate handling, and actionable validation errors.

### Tests for User Story 1

- [ ] T015 [P] [US1] Add unit tests for source validation and identity normalization in `tests/Unit/Ingestion/RepositoryIdentityNormalizerTest.php`
- [ ] T016 [P] [US1] Add integration test for register command success/duplicate/invalid-input cases in `tests/Integration/Ingestion/RegisterRepositoryCommandTest.php`

### Implementation for User Story 1

- [ ] T017 [P] [US1] Create repository registration and alias domain models in `src/Ingestion/Domain/Model/RepositoryRegistration.php` and `src/Ingestion/Domain/Model/RepositoryAlias.php`
- [ ] T018 [P] [US1] Add registration command/result DTOs in `src/Ingestion/Application/Command/RegisterRepositoryCommand.php` and `src/Ingestion/Application/DTO/RegisterRepositoryResult.php`
- [ ] T019 [US1] Implement registration use-case handler (validate, normalize, dedupe, alias-link) in `src/Ingestion/Application/Handler/RegisterRepositoryHandler.php`
- [ ] T020 [US1] Implement repository registration persistence methods (find/create/link alias) in `src/Ingestion/Infrastructure/Persistence/DoctrineRepositoryRegistrationStore.php`
- [ ] T021 [US1] Implement `app:repository:register` console command per contract in `src/Ingestion/Infrastructure/Console/RegisterRepositoryConsoleCommand.php`
- [ ] T022 [US1] Add repository status query/read model for last-run/watermark observability in `src/Ingestion/Application/DTO/RepositoryStatusResult.php` and `src/Ingestion/Infrastructure/Persistence/DoctrineRepositoryRegistrationStore.php`

**Checkpoint**: US1 is independently functional and testable.

---

## Phase 4: User Story 2 - Ingest Git History as Evidence (Priority: P1)

**Goal**: Trigger synchronous ingestion run and capture commit/file-change evidence with auditable run records.

**Independent Test**: Register a fixture repo, run `app:ingestion:run`, then verify run record + commit/file-change evidence rows and status output.

### Tests for User Story 2

- [ ] T023 [P] [US2] Add unit tests for Git output parsing (commit metadata, rename/copy/binary/merge parents) in `tests/Unit/Ingestion/GitCliAdapterParsingTest.php`
- [ ] T024 [P] [US2] Add integration test for initial ingestion run and evidence persistence in `tests/Integration/Ingestion/IngestRepositoryCommandTest.php`

### Implementation for User Story 2

- [ ] T025 [P] [US2] Create ingestion run, commit evidence, and file-change evidence domain models in `src/Ingestion/Domain/Model/IngestionRun.php`, `src/Ingestion/Domain/Model/CommitEvidence.php`, and `src/Ingestion/Domain/Model/FileChangeEvidence.php`
- [ ] T026 [P] [US2] Implement Git CLI adapter probe/scope/commit listing/commit detail operations in `src/Ingestion/Infrastructure/Git/GitCliAdapter.php`
- [ ] T027 [US2] Implement Git CLI adapter file-change parsing (name-status/numstat/rename-copy/binary) in `src/Ingestion/Infrastructure/Git/GitCliAdapter.php`
- [ ] T028 [US2] Implement ingestion run/evidence persistence methods (create/finalize run, insert evidence, counts) in `src/Ingestion/Infrastructure/Persistence/DoctrineIngestionRunStore.php`
- [ ] T029 [US2] Implement ingestion use-case handler for initial sync run (default-branch scope, run lifecycle, evidence capture) in `src/Ingestion/Application/Handler/IngestRepositoryHandler.php`
- [ ] T030 [US2] Implement `app:ingestion:run` console command per contract in `src/Ingestion/Infrastructure/Console/IngestRepositoryConsoleCommand.php`
- [ ] T031 [US2] Implement `app:ingestion:status` console command and repository/run status lookup in `src/Ingestion/Infrastructure/Console/IngestionStatusConsoleCommand.php`
- [ ] T032 [US2] Add raw evidence artifact/reference capture and safe diagnostics persistence in `src/Ingestion/Infrastructure/Persistence/DoctrineIngestionRunStore.php` and `src/Ingestion/Infrastructure/Git/GitCliAdapter.php`

**Checkpoint**: US2 is independently functional; initial ingestion evidence is auditable.

---

## Phase 5: User Story 3 - Incrementally Update Repository Evidence (Priority: P2)

**Goal**: Re-run ingestion idempotently and ingest only new commits while advancing watermark safely.

**Independent Test**: Ingest a fixture repo twice with no changes (no duplicates), add N commits, ingest again (only N ingested, watermark advanced once).

### Tests for User Story 3

- [ ] T033 [P] [US3] Add integration test for idempotent re-run and incremental watermark advance in `tests/Integration/Ingestion/IncrementalIngestionTest.php`
- [ ] T034 [P] [US3] Add unit test for watermark ancestry/conflict detection rules in `tests/Unit/Ingestion/WatermarkConflictPolicyTest.php`

### Implementation for User Story 3

- [ ] T035 [P] [US3] Create watermark domain model and policy service in `src/Ingestion/Domain/Model/IngestionWatermark.php` and `src/Ingestion/Domain/Service/WatermarkConflictPolicy.php`
- [ ] T036 [US3] Implement watermark persistence (load/update active watermark per repo+scope) in `src/Ingestion/Infrastructure/Persistence/DoctrineIngestionRunStore.php`
- [ ] T037 [US3] Add incremental commit selection (`afterSha`/ancestry-safe range) to Git adapter in `src/Ingestion/Infrastructure/Git/GitCliAdapter.php`
- [ ] T038 [US3] Update ingestion handler for idempotent no-op and incremental ingest flow in `src/Ingestion/Application/Handler/IngestRepositoryHandler.php`
- [ ] T039 [US3] Enforce idempotent insert behavior for commit/file-change evidence in `src/Ingestion/Infrastructure/Persistence/DoctrineIngestionRunStore.php`

**Checkpoint**: US3 works independently (idempotent + incremental).

---

## Phase 6: User Story 4 - Diagnose Ingestion Failures Safely (Priority: P3)

**Goal**: Fail safely on invalid source, history rewrite conflict, or limits exceeded without leaking secrets or corrupting prior evidence.

**Independent Test**: Trigger invalid-source, rewritten-history, and limit-exceeded runs; verify failed run status, safe diagnostics, conflict blocking, and preserved prior evidence.

### Tests for User Story 4

- [ ] T040 [P] [US4] Add integration test for invalid source safe failure diagnostics in `tests/Integration/Ingestion/IngestionFailureSafetyTest.php`
- [ ] T041 [P] [US4] Add integration test for history-rewrite conflict blocking and limit-exceeded safe failure in `tests/Integration/Ingestion/IngestionConflictAndLimitTest.php`

### Implementation for User Story 4

- [ ] T042 [P] [US4] Implement redaction/error-mapping utilities for git/validation failures in `src/Ingestion/Domain/Service/SourceReferenceSanitizer.php` and `src/Ingestion/Application/DTO/SafeIngestionError.php`
- [ ] T043 [US4] Implement history-rewrite detection and repository conflict-state blocking in `src/Ingestion/Application/Handler/IngestRepositoryHandler.php` and `src/Ingestion/Infrastructure/Persistence/DoctrineRepositoryRegistrationStore.php`
- [ ] T044 [US4] Implement configurable safe-limit enforcement (max commits/runtime) with transactional fail-safe behavior in `src/Ingestion/Application/Handler/IngestRepositoryHandler.php`
- [ ] T045 [US4] Persist and expose safe failure summaries in status command/output in `src/Ingestion/Infrastructure/Persistence/DoctrineIngestionRunStore.php` and `src/Ingestion/Infrastructure/Console/IngestionStatusConsoleCommand.php`

**Checkpoint**: US4 works independently; failures are safe and actionable.

---

## Phase 7: Polish & Cross-Cutting Concerns

**Purpose**: Documentation, hardening, and end-to-end validation.

- [ ] T046 [P] Update runbooks for Feature 1 Docker/console workflow in `docs/runbooks/bootstrap.md`, `docs/runbooks/local-development.md`, and `docs/runbooks/validation.md`
- [ ] T047 [P] Update governance/quality command mappings for scaffolded PHP tooling in `docs/governance/quality-gates.md`, `docs/governance/testing-strategy.md`, and `docs/governance/ci-quality-gates.md`
- [ ] T048 Run quickstart validation scenarios and record evidence in `specs/002-git-repo-ingestion/quickstart.md`
- [ ] T049 [P] Add/adjust CI workflow for Docker-only PHP tests and quality gates in `.github/workflows/foundation-quality.yml`
- [ ] T050 Perform code cleanup and final constitution/contract conformance pass in `specs/002-git-repo-ingestion/plan.md` and `specs/002-git-repo-ingestion/spec.md`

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
- Polish docs/CI tasks T046/T047/T049 can run in parallel.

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
