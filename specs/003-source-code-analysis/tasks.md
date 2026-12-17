# Tasks: Source Code Analysis

**Input**: Design documents from `/specs/003-source-code-analysis/`
**Prerequisites**: plan.md (required), spec.md (required for user stories), research.md, data-model.md, contracts/

**Tests**: Included. Constitution Principle VIII requires automated tests for new behavior (formulas, parsing, detection, failure/limit/idempotency flows); plan.md and quickstart.md define the test suites.

**Organization**: Tasks are grouped by user story to enable independent implementation and testing of each story.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Can run in parallel (different files, no dependencies)
- **[Story]**: Which user story this task belongs to (e.g., US1, US2, US3)
- Include exact file paths in descriptions

## Path Conventions

- **Backend**: `backend/src/Analysis/`, `backend/src/Ingestion/`, `backend/tests/`
- **Parser**: `backend/parser/`
- **Config/infra**: `backend/config/`, `backend/docker/php/`, `backend/migrations/`
- **Scripts/docs**: `scripts/`, `docs/`, `specs/003-source-code-analysis/`

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Add the pinned parser runtime, analysis config, and test scaffolding.

- [X] T001 Add pinned Python runtime and parser venv install to `backend/docker/php/Dockerfile` and create pinned dependencies in `backend/parser/requirements.txt` (per research.md R-002: tree-sitter==0.27.0, tree-sitter-python==0.25.0, tree-sitter-php==0.25.2, tree-sitter-javascript==0.25.0, tree-sitter-typescript==0.23.2)
- [X] T002 [P] Create analysis profile registry in `backend/config/analysis/profile.json` (languages PHP/Python/JavaScript/TypeScript, extension mapping, generated/formatting/complexity rule ids per research.md R-004/R-005/R-006/R-007/R-014)
- [X] T003 [P] Add analysis limits/profile/parser wiring in `backend/config/packages/analysis.yaml` and register Analysis services in `backend/config/services.yaml` (per contracts/analysis-run-contract.md, plan.md Technical Context)
- [X] T004 [P] Create parser package skeleton in `backend/parser/codegenome_parser/__init__.py`, `backend/parser/codegenome_parser/cli.py`, `backend/parser/codegenome_parser/languages.py`, and `backend/parser/codegenome_parser/measurement.py` (per contracts/parser-port-contract.md)
- [X] T005 [P] Create integration test scaffolding in `backend/tests/Integration/Analysis/AnalysisTestCase.php` and `backend/tests/Integration/Analysis/FixtureAnalysisRepositoryFactory.php` (Docker/PostgreSQL + disposable Git fixtures, reuse Feature 1 patterns)

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Core domain, persistence, Git snapshot access, and parser contract required before any user story.

**⚠️ CRITICAL**: No user story work can begin until this phase is complete.

- [X] T006 Create analysis schema migration in `backend/migrations/Version202612130003CreateAnalysisSchema.php` enforcing constraints from data-model.md (AnalysisProfile.id, AnalysisProfile.fingerprint, AnalysisProfile.registry_version, AnalysisProfile.parser_bundle_version, AnalysisProfile.python_version, AnalysisProfile.grammar_versions, AnalysisProfile.complexity_definition, AnalysisProfile.formatting_rule_version, AnalysisProfile.generated_rules_version, AnalysisProfile.profile_payload, AnalysisProfile.created_at, AnalysisRun.id, AnalysisRun.repository_id, AnalysisRun.profile_id, AnalysisRun.trigger_type, AnalysisRun.execution_mode, AnalysisRun.analysis_mode, AnalysisRun.requested_scope, AnalysisRun.requested_commit_sha, AnalysisRun.from_commit_sha, AnalysisRun.resolved_head_sha, AnalysisRun.status, AnalysisRun.started_at, AnalysisRun.finished_at, AnalysisRun.actor, AnalysisRun.config_snapshot, AnalysisRun.parser_runtime_version, AnalysisRun.commits_discovered, AnalysisRun.commits_analyzed, AnalysisRun.commits_skipped, AnalysisRun.files_total, AnalysisRun.files_analyzed, AnalysisRun.files_reused, AnalysisRun.files_unsupported, AnalysisRun.files_not_analyzable, AnalysisRun.files_failed, AnalysisRun.files_generated, AnalysisRun.formatting_only_files, AnalysisRun.semantic_change_files, AnalysisRun.unknown_formatting_files, AnalysisRun.entity_count, AnalysisRun.raw_loc_completeness, AnalysisRun.authored_loc_completeness, AnalysisRun.error_category, AnalysisRun.safe_error_message, AnalysisRun.parser_artifact_ref, AnalysisRun.created_at)
- [X] T007 Extend `backend/migrations/Version202612130003CreateAnalysisSchema.php` with commit/file/entity/watermark constraints from data-model.md (AnalysisCommit.id, AnalysisCommit.analysis_run_id, AnalysisCommit.repository_id, AnalysisCommit.commit_sha, AnalysisCommit.parent_sha, AnalysisCommit.tree_fingerprint, AnalysisCommit.files_total, AnalysisCommit.files_analyzed, AnalysisCommit.files_reused, AnalysisCommit.files_unsupported, AnalysisCommit.files_not_analyzable, AnalysisCommit.files_failed, AnalysisCommit.files_generated, AnalysisCommit.raw_total_lines, AnalysisCommit.raw_blank_lines, AnalysisCommit.raw_comment_lines, AnalysisCommit.raw_code_lines, AnalysisCommit.raw_loc_completeness, AnalysisCommit.authored_total_lines, AnalysisCommit.authored_blank_lines, AnalysisCommit.authored_comment_lines, AnalysisCommit.authored_code_lines, AnalysisCommit.authored_loc_completeness, AnalysisCommit.entity_count, AnalysisCommit.formatting_only_files, AnalysisCommit.semantic_change_files, AnalysisCommit.unknown_formatting_files, AnalysisCommit.created_at, FileAnalysis.id, FileAnalysis.repository_id, FileAnalysis.profile_id, FileAnalysis.analysis_run_id, FileAnalysis.first_analyzed_commit_sha, FileAnalysis.path, FileAnalysis.blob_sha, FileAnalysis.language, FileAnalysis.language_basis, FileAnalysis.language_evidence, FileAnalysis.status, FileAnalysis.status_reason, FileAnalysis.is_binary, FileAnalysis.encoding, FileAnalysis.total_lines, FileAnalysis.blank_lines, FileAnalysis.comment_lines, FileAnalysis.code_lines, FileAnalysis.loc_exactness, FileAnalysis.loc_basis, FileAnalysis.loc_evidence, FileAnalysis.entity_status, FileAnalysis.entity_count, FileAnalysis.parser_name, FileAnalysis.grammar_name, FileAnalysis.grammar_version, FileAnalysis.ast_fingerprint, FileAnalysis.structural_fingerprint, FileAnalysis.embedded_regions_unknown, FileAnalysis.generated_label, FileAnalysis.generated_basis, FileAnalysis.generated_evidence, FileAnalysis.created_at, StructuralEntity.id, StructuralEntity.file_analysis_id, StructuralEntity.parent_entity_id, StructuralEntity.ordinal, StructuralEntity.kind, StructuralEntity.name, StructuralEntity.qualified_name, StructuralEntity.start_line, StructuralEntity.start_column, StructuralEntity.end_line, StructuralEntity.end_column, StructuralEntity.branch_points, StructuralEntity.max_nesting_depth, StructuralEntity.complexity_value, StructuralEntity.complexity_definition, StructuralEntity.evidence_type, StructuralEntity.created_at, AnalysisCommitFile.id, AnalysisCommitFile.analysis_run_id, AnalysisCommitFile.analysis_commit_id, AnalysisCommitFile.repository_id, AnalysisCommitFile.commit_sha, AnalysisCommitFile.path, AnalysisCommitFile.old_path, AnalysisCommitFile.change_type, AnalysisCommitFile.blob_sha, AnalysisCommitFile.parent_blob_sha, AnalysisCommitFile.file_analysis_id, AnalysisCommitFile.reused, AnalysisCommitFile.formatting_label, AnalysisCommitFile.formatting_basis, AnalysisCommitFile.formatting_evidence, AnalysisCommitFile.created_at, AnalysisWatermark.id, AnalysisWatermark.repository_id, AnalysisWatermark.scope_ref, AnalysisWatermark.last_analyzed_commit_sha, AnalysisWatermark.last_successful_run_id, AnalysisWatermark.profile_id, AnalysisWatermark.updated_at)
- [X] T008 [P] Create domain value objects/enums in `backend/src/Analysis/Domain/Value/AnalysisEvidenceType.php`, `backend/src/Analysis/Domain/Value/AnalysisRunStatus.php`, `backend/src/Analysis/Domain/Value/LocExactness.php`, `backend/src/Analysis/Domain/Value/Completeness.php`, `backend/src/Analysis/Domain/Value/GeneratedLabel.php`, and `backend/src/Analysis/Domain/Value/FormattingLabel.php` (per data-model.md evidence vocabulary and status/label constraints)
- [X] T009 [P] Create domain ports in `backend/src/Analysis/Domain/Port/SourceParserPort.php`, `backend/src/Analysis/Domain/Port/RepositoryEvidencePort.php`, and `backend/src/Analysis/Domain/Port/AnalysisStorePort.php` (per contracts/parser-port-contract.md and plan.md structure)
- [X] T010 [P] Create analysis DTOs in `backend/src/Analysis/Application/DTO/ParserInput.php`, `backend/src/Analysis/Application/DTO/FileParseResult.php`, `backend/src/Analysis/Application/DTO/AnalyzeRepositoryResult.php`, and `backend/src/Analysis/Application/DTO/AnalysisStatusResult.php` (per contracts/analysis-run-contract.md and contracts/analysis-status-contract.md)
- [X] T011 Implement profile fingerprint service in `backend/src/Analysis/Domain/Service/AnalysisProfileFingerprint.php` (canonical JSON SHA-256 over registry/parser/grammar/complexity/formatting versions per data-model.md AnalysisProfile.* and research.md R-008/R-016)
- [X] T012 [P] Implement Git snapshot port in `backend/src/Ingestion/Domain/Port/GitSnapshotPort.php` and extend `backend/src/Ingestion/Infrastructure/Git/GitCliAdapter.php` with `ls-tree` and `cat-file --batch` reads plus deterministic tree fingerprint support (per research.md R-001)
- [X] T013 [P] Implement repository evidence adapter in `backend/src/Analysis/Infrastructure/Ingestion/RepositoryEvidenceAdapter.php` to read registration/ingestion head/commit ancestry/scope through ingestion public ports and GitSnapshotPort (per research.md R-015)
- [X] T014 Implement analysis persistence store in `backend/src/Analysis/Infrastructure/Persistence/DoctrineAnalysisStore.php` for profile upsert, run transitions, idempotent file-analysis reuse, commit summaries, and watermark reads/writes (per data-model.md AnalysisRun.*, FileAnalysis.*, AnalysisCommit.*, AnalysisCommitFile.*, AnalysisWatermark.*)
- [X] T015 [P] Implement parser artifact writer in `backend/src/Analysis/Infrastructure/Persistence/ParserArtifactWriter.php` for deterministic run artifacts under `backend/var/analysis-runs/` (per data-model.md AnalysisRun.parser_artifact_ref, research.md R-011)
- [X] T016 [P] Implement Python parser CLI batch protocol in `backend/parser/codegenome_parser/cli.py` and grammar/entity mapping in `backend/parser/codegenome_parser/languages.py` (per contracts/parser-port-contract.md, research.md R-002/R-014)
- [X] T017 Implement PHP parser adapter in `backend/src/Analysis/Infrastructure/Parser/PythonTreeSitterAdapter.php` (JSONL batch process, timeout, stderr summarized/sanitized via `App\Ingestion\Domain\Service\SourceReferenceSanitizer`, ordered responses, bounded batches per contracts/parser-port-contract.md)

**Checkpoint**: Foundation ready - user story implementation can now begin.

---
## Phase 3: User Story 1 - Measure Language and Size Evidence (Priority: P1) 🎯 MVP

**Goal**: Analyze changed files for an ingested commit and produce reproducible language + LOC evidence with explicit unknowns.

**Independent Test**: Ingest a fixture containing supported, unsupported, binary, empty, comment-only, and mixed code/comment files, run `app:analysis:run`, inspect `app:analysis:status --commit --files`, and verify exact hand-counted LOC/language outcomes and zero duplicate evidence on rerun.

### Tests for User Story 1

- [X] T018 [P] [US1] Add Python parser LOC/language determinism tests in `backend/parser/tests/test_measurement.py` (cover research.md R-004 line categories and R-016 fingerprint stability)
- [X] T019 [P] [US1] Add unit tests for LOC classification and profile fingerprints in `backend/tests/Unit/Analysis/LocClassifierTest.php` and `backend/tests/Unit/Analysis/AnalysisProfileFingerprintTest.php` (per data-model.md FileAnalysis.total_lines, FileAnalysis.blank_lines, FileAnalysis.comment_lines, FileAnalysis.code_lines, FileAnalysis.loc_exactness, FileAnalysis.loc_basis, FileAnalysis.loc_evidence, AnalysisProfile.fingerprint)
- [X] T020 [P] [US1] Add parser contract integration test in `backend/tests/Integration/Analysis/ParserContractTest.php` (per contracts/parser-port-contract.md request/response/status rules)
- [X] T021 [P] [US1] Add golden language/LOC integration test in `backend/tests/Integration/Analysis/GoldenLanguageLocTest.php` (per spec.md User Story 1 and quickstart.md Scenario 1)

### Implementation for User Story 1

- [X] T022 [P] [US1] Implement LOC measurement and canonical fingerprints in `backend/parser/codegenome_parser/measurement.py` (one-category-per-line, code wins, total=blank+comment+code; per data-model.md FileAnalysis.total_lines, FileAnalysis.blank_lines, FileAnalysis.comment_lines, FileAnalysis.code_lines, FileAnalysis.loc_exactness, FileAnalysis.loc_basis, FileAnalysis.loc_evidence, FileAnalysis.ast_fingerprint, FileAnalysis.structural_fingerprint)
- [X] T023 [US1] Implement parser-side undecodable/parse_failed/defensive-not-analyzable result handling in `backend/parser/codegenome_parser/cli.py` and `backend/parser/codegenome_parser/languages.py` (per contracts/parser-port-contract.md statuses; data-model.md FileAnalysis.status, FileAnalysis.status_reason, FileAnalysis.encoding)
- [X] T024 [US1] Implement content-addressed analysis orchestration in `backend/src/Analysis/Application/Handler/AnalyzeRepositoryHandler.php` (profile resolution, change-scoped file selection, pre-classify unsupported/binary/symlink/submodule before parsing, reuse by path+blob+profile, run/commit persistence; per data-model.md AnalysisRun.*, AnalysisCommit.*, AnalysisCommitFile.*, FileAnalysis.* and contracts/analysis-run-contract.md)
- [X] T025 [US1] Implement `app:analysis:run` command in `backend/src/Analysis/Application/Command/AnalyzeRepositoryCommand.php` and `backend/src/Analysis/Infrastructure/Console/AnalyzeRepositoryConsoleCommand.php` (per contracts/analysis-run-contract.md)
- [X] T026 [US1] Implement `app:analysis:status` repository/commit summary in `backend/src/Analysis/Application/Command/ShowAnalysisStatusCommand.php`, `backend/src/Analysis/Application/Handler/ShowAnalysisStatusHandler.php`, and `backend/src/Analysis/Infrastructure/Console/ShowAnalysisStatusConsoleCommand.php` (per contracts/analysis-status-contract.md, including completeness and versions)

**Checkpoint**: US1 is independently functional - language and LOC evidence can be produced and inspected for an ingested commit.

---

## Phase 4: User Story 2 - Extract Structural Entities and Complexity (Priority: P1)

**Goal**: Extract structural entities and versioned complexity for supported files with isolated parse failures.

**Independent Test**: Analyze a multi-language fixture with nested entities and one malformed file; verify entity kind/name/positions/parent/complexity and a partial run with sanitized failure evidence.

### Tests for User Story 2

- [X] T027 [P] [US2] Extend parser entity/complexity tests in `backend/parser/tests/test_measurement.py` (nested entities, branch points, max nesting depth, deterministic ordering per research.md R-005/R-016)
- [X] T028 [P] [US2] Add structural complexity unit tests in `backend/tests/Unit/Analysis/StructuralComplexityTest.php` (per data-model.md StructuralEntity.branch_points, StructuralEntity.max_nesting_depth, StructuralEntity.complexity_value, StructuralEntity.complexity_definition, StructuralEntity.evidence_type)
- [X] T029 [P] [US2] Add entity extraction integration test in `backend/tests/Integration/Analysis/EntityExtractionTest.php` (per spec.md User Story 2 and quickstart.md Scenario 2)

### Implementation for User Story 2

- [X] T030 [P] [US2] Implement entity extraction and structural complexity in `backend/parser/codegenome_parser/measurement.py` and `backend/parser/codegenome_parser/languages.py` (per data-model.md StructuralEntity.*, research.md R-005, contracts/parser-port-contract.md)
- [X] T031 [US2] Persist entity rows and file entity counts in `backend/src/Analysis/Infrastructure/Persistence/DoctrineAnalysisStore.php` and wire parser entity mapping in `backend/src/Analysis/Application/Handler/AnalyzeRepositoryHandler.php` (per data-model.md StructuralEntity.*, FileAnalysis.entity_status, FileAnalysis.entity_count)
- [X] T032 [US2] Implement parse-failure isolation and partial-run accounting in `backend/src/Analysis/Application/Handler/AnalyzeRepositoryHandler.php` and `backend/src/Analysis/Infrastructure/Parser/PythonTreeSitterAdapter.php` (sanitize failure reasons/messages via `App\Ingestion\Domain\Service\SourceReferenceSanitizer`; per data-model.md AnalysisRun.files_failed, AnalysisRun.raw_loc_completeness, AnalysisRun.authored_loc_completeness, FileAnalysis.status, FileAnalysis.status_reason)
- [X] T033 [US2] Expose entity/failure drill-down in `backend/src/Analysis/Application/Handler/ShowAnalysisStatusHandler.php` and `backend/src/Analysis/Infrastructure/Console/ShowAnalysisStatusConsoleCommand.php` (per contracts/analysis-status-contract.md file/entity/failure fields)

**Checkpoint**: US2 is independently functional - entities and complexity are queryable and parse failures are isolated.

---

## Phase 5: User Story 3 - Separate Formatting-Only and Generated Changes (Priority: P2)

**Goal**: Label generated/vendored files and formatting-only changes while preserving raw measurements and exposing authored/raw totals.

**Independent Test**: Analyze a fixture with generated/vendor/minified files plus formatting-only and semantic commits; verify inferred labels, dual totals, and unknown when evidence is insufficient.

### Tests for User Story 3

- [X] T034 [P] [US3] Add unit tests for generated/vendored detection in `backend/tests/Unit/Analysis/GeneratedCodeDetectorTest.php` (per data-model.md FileAnalysis.generated_label, FileAnalysis.generated_basis, FileAnalysis.generated_evidence, research.md R-006)
- [X] T035 [P] [US3] Add unit tests for formatting-only classification in `backend/tests/Unit/Analysis/FormattingChangeClassifierTest.php` (per data-model.md AnalysisCommitFile.formatting_label, AnalysisCommitFile.formatting_basis, AnalysisCommitFile.formatting_evidence, research.md R-007)
- [X] T036 [P] [US3] Add generated/formatting integration test in `backend/tests/Integration/Analysis/DetectionAndIncrementalTest.php` (per spec.md User Story 3 and quickstart.md Scenario 3)

### Implementation for User Story 3

- [X] T037 [P] [US3] Implement generated/vendored/minified detection in `backend/src/Analysis/Domain/Service/GeneratedCodeDetector.php` and wire rules from `backend/config/analysis/profile.json` (per data-model.md FileAnalysis.generated_label, FileAnalysis.generated_basis, FileAnalysis.generated_evidence)
- [X] T038 [P] [US3] Implement formatting-only comparison in `backend/src/Analysis/Domain/Service/FormattingChangeClassifier.php` using structural fingerprints from parser results (per data-model.md AnalysisCommitFile.formatting_label, AnalysisCommitFile.formatting_basis, AnalysisCommitFile.formatting_evidence, FileAnalysis.structural_fingerprint)
- [X] T039 [US3] Integrate generated labels and authored/raw totals in `backend/src/Analysis/Application/Handler/AnalyzeRepositoryHandler.php` and `backend/src/Analysis/Infrastructure/Persistence/DoctrineAnalysisStore.php` (per data-model.md AnalysisCommit.raw_* , AnalysisCommit.authored_* , AnalysisRun.files_generated, FileAnalysis.generated_*)
- [X] T040 [US3] Integrate per-file change assessment storage and drill-down in `backend/src/Analysis/Infrastructure/Persistence/DoctrineAnalysisStore.php` and `backend/src/Analysis/Application/Handler/ShowAnalysisStatusHandler.php` (per data-model.md AnalysisCommitFile.*, AnalysisCommit.formatting_only_files, AnalysisCommit.semantic_change_files, AnalysisCommit.unknown_formatting_files)

**Checkpoint**: US3 is independently functional - generated labels and formatting assessments are visible without inflating authored totals.

---
## Phase 6: User Story 4 - Re-analyze Incrementally and Fail Safely (Priority: P3)

**Goal**: Make analysis idempotent, incremental, version-guarded, and safe on limits/conflicts/missing evidence.

**Independent Test**: Re-run unchanged (no duplicates), add commits (only new work), force limit and conflict/profile-mismatch cases; verify safe failures, preserved evidence, and versioned re-analysis.

### Tests for User Story 4

- [X] T041 [P] [US4] Add failure/limit/conflict/history-rewrite integration test in `backend/tests/Integration/Analysis/AnalysisFailureAndLimitTest.php` (assert no secret/token/path-leak patterns in stored/printed diagnostics; per spec.md User Story 4, contracts/analysis-run-contract.md error categories, research.md R-010/R-011)
- [X] T042 [P] [US4] Add incremental/idempotent/version-guard integration cases in `backend/tests/Integration/Analysis/DetectionAndIncrementalTest.php` (per spec.md User Story 4, quickstart.md Scenarios 4-5, data-model.md AnalysisWatermark.*)

### Implementation for User Story 4

- [X] T043 [US4] Implement profile-mismatch guard, explicit `--reanalyze`, and watermark/profile selection in `backend/src/Analysis/Application/Handler/AnalyzeRepositoryHandler.php` (per data-model.md AnalysisRun.profile_id, AnalysisRun.analysis_mode, AnalysisWatermark.repository_id, AnalysisWatermark.scope_ref, AnalysisWatermark.last_analyzed_commit_sha, AnalysisWatermark.last_successful_run_id, AnalysisWatermark.profile_id, AnalysisWatermark.updated_at, contracts/analysis-run-contract.md)
- [X] T044 [US4] Implement incremental commit-range selection and ancestry/history-rewrite handling in `backend/src/Analysis/Application/Handler/AnalyzeRepositoryHandler.php` and `backend/src/Analysis/Infrastructure/Ingestion/RepositoryEvidenceAdapter.php` (watermark not ancestor of target => fail `history_rewrite`, no evidence/watermark change; per data-model.md AnalysisRun.from_commit_sha, AnalysisRun.resolved_head_sha, AnalysisRun.requested_commit_sha, AnalysisRun.error_category, research.md R-003/R-008)
- [X] T045 [US4] Implement safe limit enforcement (max files/file size/runtime) with no-partial-commit behavior in `backend/src/Analysis/Application/Handler/AnalyzeRepositoryHandler.php` and `backend/src/Analysis/Infrastructure/Persistence/DoctrineAnalysisStore.php` (sanitize error messages via `App\Ingestion\Domain\Service\SourceReferenceSanitizer`; per data-model.md AnalysisRun.error_category, AnalysisRun.safe_error_message, AnalysisRun.status, contracts/analysis-run-contract.md, research.md R-010)
- [X] T046 [US4] Implement idempotent watermark advancement and failed-run preservation in `backend/src/Analysis/Infrastructure/Persistence/DoctrineAnalysisStore.php` and `backend/src/Analysis/Application/Handler/ShowAnalysisStatusHandler.php` (per data-model.md AnalysisRun.status, AnalysisRun.finished_at, AnalysisWatermark.*, contracts/analysis-status-contract.md default read semantics)

**Checkpoint**: US4 is independently functional - reruns are safe, incremental, and version-guarded.

---

## Phase 7: Polish & Cross-Cutting Concerns

**Purpose**: Documentation, gates, and end-to-end validation across stories.

- [X] T047 [P] Update operator docs in `docs/runbooks/local-development.md` and `docs/architecture/README.md` for analysis commands, limits, profile/version guard, and artifact locations
- [X] T048 [P] Update glossary and ADR follow-up in `docs/glossary.md` and `docs/adr/0009-analysis-profile-versioning.md` (record ADR-0006 grammar-packaging resolution and analysis profile/versioning decision)
- [X] T049 Wire parser self-test and analysis checks into `scripts/verify.sh` and `scripts/test.sh` (Python parser unittest + PHPUnit analysis suites, Docker-only)
- [X] T050 Run quickstart validation and record evidence in `specs/003-source-code-analysis/quickstart.md` (include commands, counts, and any limit/runtime notes per quickstart.md Validation record)
- [X] T051 Run an opt-in 1,000-file mixed-language Docker fixture analysis to validate SC-011 (completes within default budget or fails safely at configured limit) and record the result in `specs/003-source-code-analysis/quickstart.md` Validation record (per spec.md SC-011, quickstart.md Validation checks)

---

## Dependencies & Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: No dependencies - can start immediately.
- **Foundational (Phase 2)**: Depends on Setup completion - BLOCKS all user stories.
- **User Story 1 (Phase 3)**: Depends on Foundational - MVP.
- **User Story 2 (Phase 4)**: Depends on Foundational and builds on US1 run/status flow; independently testable for entity/complexity outcomes.
- **User Story 3 (Phase 5)**: Depends on Foundational and US1 file-analysis pipeline; independently testable for detection/totals.
- **User Story 4 (Phase 6)**: Depends on US1 persistence/run lifecycle; can proceed after US1, with US2/US3 cases added where present.
- **Polish (Phase 7)**: Depends on desired user stories being complete.

### User Story Dependencies

- **US1 (P1)**: First deliverable after Foundational - no dependency on other stories.
- **US2 (P1)**: Depends on US1 parser/store/run skeleton; adds entities/complexity without changing US1 LOC contract.
- **US3 (P2)**: Depends on US1 file analyses and change links; adds labels/totals without breaking US1/US2 evidence.
- **US4 (P3)**: Depends on US1 run/watermark lifecycle; hardens idempotency/limits/version guard across all analysis evidence.

### Within Each User Story

- Tests FIRST (must fail before implementation).
- Parser/domain rules before handler wiring.
- Store/schema changes before status exposure.
- Story checkpoint before moving to next priority.

### Parallel Opportunities

- Setup: T002, T003, T004, T005 can run in parallel after T001.
- Foundational: T008, T009, T010, T012, T013, T015, T016 can run in parallel; T006→T007; T011/T014/T017 follow their dependencies.
- US1: T018-T021 in parallel; T022 parallel with T019/T020; T025/T026 follow T024.
- US2: T027-T029 in parallel; T030 parallel with T028; T031-T033 after T030.
- US3: T034-T036 in parallel; T037/T038 parallel; T039/T040 after them.
- US4: T041/T042 in parallel; T044/T045 touch same handler as T043 so sequence them.

---

## Parallel Example: User Story 1

```bash
# Tests first (parallel):
Task: "T018 [US1] backend/parser/tests/test_measurement.py"
Task: "T019 [US1] backend/tests/Unit/Analysis/LocClassifierTest.php + AnalysisProfileFingerprintTest.php"
Task: "T020 [US1] backend/tests/Integration/Analysis/ParserContractTest.php"
Task: "T021 [US1] backend/tests/Integration/Analysis/GoldenLanguageLocTest.php"

# Implementation (parallel where safe):
Task: "T022 [US1] backend/parser/codegenome_parser/measurement.py"
Task: "T023 [US1] backend/parser/codegenome_parser/cli.py + languages.py"
# Then:
Task: "T024 [US1] backend/src/Analysis/Application/Handler/AnalyzeRepositoryHandler.php"
Task: "T025 [US1] run command + console"
Task: "T026 [US1] status command + handler + console"
```

## Parallel Example: User Story 2

```bash
Task: "T027 [US2] backend/parser/tests/test_measurement.py"
Task: "T028 [US2] backend/tests/Unit/Analysis/StructuralComplexityTest.php"
Task: "T029 [US2] backend/tests/Integration/Analysis/EntityExtractionTest.php"
Task: "T030 [US2] backend/parser/codegenome_parser/measurement.py + languages.py"
```

## Parallel Example: User Story 3

```bash
Task: "T034 [US3] backend/tests/Unit/Analysis/GeneratedCodeDetectorTest.php"
Task: "T035 [US3] backend/tests/Unit/Analysis/FormattingChangeClassifierTest.php"
Task: "T036 [US3] backend/tests/Integration/Analysis/DetectionAndIncrementalTest.php"
Task: "T037 [US3] backend/src/Analysis/Domain/Service/GeneratedCodeDetector.php"
Task: "T038 [US3] backend/src/Analysis/Domain/Service/FormattingChangeClassifier.php"
```

---

## Implementation Strategy

### MVP First (User Story 1 Only)

1. Complete Phase 1: Setup.
2. Complete Phase 2: Foundational.
3. Complete Phase 3: User Story 1.
4. **STOP and VALIDATE**: run Scenario 1 from `specs/003-source-code-analysis/quickstart.md`.
5. Demo/commit the LOC+language evidence slice.

### Incremental Delivery

1. Setup + Foundational → parser/runtime/schema ready.
2. US1 → language/LOC evidence (MVP).
3. US2 → structural entities + complexity + parse-failure isolation.
4. US3 → generated/vendored + formatting-only separation and authored/raw totals.
5. US4 → incremental/idempotent/version-guarded/safe-limit hardening.
6. Each story adds value without breaking previous evidence contracts.

### Parallel Team Strategy

With multiple developers:

1. Together: Phase 1-2.
2. After Foundational: Dev A US1, Dev B parser/entity rules for US2 (after US1 handler skeleton), Dev C detection rules for US3.
3. US4 handled last on shared handler/store paths.

---

## Notes

- [P] tasks = different files, no dependencies.
- [Story] label maps task to a user story for traceability.
- Each user story is independently testable per its checkpoint.
- No lineage, ownership, classification, KPI, or reporting tasks included (spec out of scope).
- All commands/tests run via Docker (`docker compose run --rm php ...`); run parser Python tests in the same container.
- Keep diagnostics sanitized; never persist source content or secrets (research.md R-011).
- Test-file deviations: LOC classification and structural-complexity unit coverage live in `backend/parser/tests/test_measurement.py` (the rules are implemented in Python, not PHP classes), and the parser contract test lives at `backend/tests/Unit/Analysis/ParserContractTest.php` rather than under `Integration/`. End-to-end behavior is covered by the `backend/tests/Integration/Analysis/` suites; see `quickstart.md` Validation record for results.
