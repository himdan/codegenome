# Tasks: Code Lineage Engine

**Input**: `specs/005-code-lineage/spec.md`, `specs/005-code-lineage/plan.md`
**Constitution**: evidence/auditability (I/II/VI/IX), lineage (III), DDD ports (VII), Docker-only (VIII)

## Phase 1: Setup

- [ ] T001 Add migration `backend/migrations/Version202612180005CreateLineageSchema.php` with `lineage_entity`, `lineage_event`, `lineage_run`, `lineage_watermark` tables and identity/uniqueness indexes
- [ ] T002 Add domain values under `backend/src/Lineage/Domain/Value/` for `LineageEventType` (created, modified, moved, renamed, extracted, split, merged, copied, deleted, unlinked, ambiguous), `EvidenceType` and `LineageRuleVersion`
- [ ] T003 Add domain ports `backend/src/Lineage/Domain/Port/LineageEvidencePort.php` and `LineageStorePort.php`
- [ ] T004 Add `backend/config/packages/lineage.yaml` (weights, thresholds, rule version) and bind ports in `backend/config/services.yaml`

## Phase 2: Persistent Identity (US1, P1)

- [ ] T005 Implement `backend/src/Lineage/Infrastructure/Analysis/AnalysisEvidenceAdapter.php` reading Feature 2 entities, file/commit data and profile id through `AnalysisStorePort` plus read-only DBAL queries
- [ ] T006 Implement `backend/src/Lineage/Infrastructure/Persistence/DoctrineLineageStore.php` (deterministic identity upsert, append-only events, run and watermark records)
- [ ] T007 Implement `backend/src/Lineage/Domain/Service/DeterministicLineageResolver.php`: derived per-entity fingerprint, exact-signal extraction and fixed weighted confidence
- [ ] T008 Implement `backend/src/Lineage/Application/Handler/RunLineageHandler.php`: walk the unprocessed commit range, assign identities and emit `created`/`modified`/`deleted`/`unlinked` events
- [ ] T009 Add console commands `app:lineage:run <repository>` and `app:lineage:status` under `backend/src/Lineage/Infrastructure/Console/`
- [ ] T010 Add `backend/tests/Integration/Lineage/EntityIdentityTest.php`: stable identity across commits, deterministic replay, and zero cross-profile links

## Phase 3: Move and Rename (US2, P1)

- [ ] T011 Extend `DeterministicLineageResolver` with `moved` and `renamed` rules (unchanged derived fingerprint at a new path / new name; formatting-only changes preserve identity)
- [ ] T012 Add move/rename golden fixtures and assertions to `backend/tests/Integration/Lineage/RefactorLineageTest.php`; verify no `created` event for a detectable move/rename

## Phase 4: Complex Change Events (US3, P2)

- [ ] T013 Extend `DeterministicLineageResolver` with `extracted`, `split`, `merged` and `copied` rules and links to all source identities
- [ ] T014 Add extract/split/merge/copy golden fixtures and assertions to `RefactorLineageTest.php`

## Phase 5: Confidence and Ambiguity (US4, P2)

- [ ] T015 Extend the resolver to represent ties as `ambiguous` with every candidate and an explicit `inferred`/`probabilistic` evidence type, and no candidate above threshold as `unlinked` with `unknown`
- [ ] T016 Expose full provenance (source/target ids, commits, paths, fingerprints, profile, rule version, confidence, candidates) through `app:lineage:status`
- [ ] T017 Add `backend/tests/Integration/Lineage/AmbiguityAndFailureTest.php` covering ambiguity, unlinked/unknown, and incomplete/unanalyzed commit ranges marked `pending`

## Phase 6: Documentation and Validation

- [ ] T018 Add ADR-0011, update glossary, local-development runbook and `specs/005-code-lineage/quickstart.md` validation record
- [ ] T019 Run Docker-only gates (`./scripts/verify.sh --gate all`) and commit in coherent slices
