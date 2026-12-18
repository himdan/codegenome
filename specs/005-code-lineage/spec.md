# Feature Specification: Code Lineage Engine

**Feature Branch**: `[005-code-lineage]`

**Created**: 2026-12-18

**Status**: Draft

**Input**: "Track code entities across repository versions with stable identity. Detect moves, renames, extractions, splits, merges and copies between commits. Record lineage event type and confidence, represent ambiguity explicitly, and keep provenance traceable. No ownership attribution, contribution classification, KPI computation, or reporting."

## Clarifications

### Session 2026-12-18

- Q: Do entity identities survive a `--reanalyze` profile change? → A: No. Identity is scoped to `(repository, analysis profile)`; lineage never links entities produced under different grammar/rule versions. Within one profile, re-analysis keeps identities stable for the same entity.
- Q: Should an unchanged entity keep the same identity across commits? → A: Yes. The identity is assigned once and carried forward by matching, not regenerated from each commit's snapshot.
- Q: Should a move or rename be treated as a new entity? → A: No. It is a lineage event (`moved` / `renamed`) linking an existing identity to its new location/name.
- Q: What happens when several candidate parents match equally well? → A: The lineage is recorded as `ambiguous` with all candidates and an explicit confidence; the system does not silently pick one.
- Q: Which change types are in the first slice? → A: Persistent identity plus modification, move, rename. Extraction, split, merge, copy and ambiguity/confidence follow in the same feature but as later tasks.
- Q: When is lineage computed? → A: Via a separate explicit `app:lineage:run <repository>` command after analysis. Lineage does not change Feature 2 or Feature 4 behavior and stays outside the 300 s analysis budget.
- Q: Which entities are tracked? → A: Named functions, methods and classes from Feature 2 only. Variables, imports and other node kinds are out of scope.
- Q: What matching signals does the resolver use? → A: Deterministic exact signals — structural fingerprint, qualified name, path and position — with fixed weighted confidence. No fuzzy or ML heuristics.
- Q: Where does lineage live? → A: A new `Lineage` bounded context (`backend/src/Lineage/`) with its own ports, tables and console command, mirroring the Analysis/Ingestion split.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Persistent Entity Identity (Priority: P1)

As a maintainer, I can follow a code entity across commits so that a refactor does not look like the deletion of old code and the creation of unrelated new code.

**Why this priority**: Without stable identity, every later metric misclassifies routine maintenance as new work. This is the minimum useful lineage slice and the direct consumer of Feature 2 structural entities.

**Independent Test**: Analyze two consecutive commits where a function is unchanged. Verify both commits reference the same entity identity, that the identity is deterministic for the same repository and profile, and that a different profile produces a different identity.

**Acceptance Scenarios**:

1. **Given** an entity first seen in commit A, **When** the same entity is observed in descendant commit B, **Then** both observations share one stable identity scoped to the repository and analysis profile.
2. **Given** the same analysis inputs are replayed, **When** lineage is recomputed, **Then** identities and links are identical.
3. **Given** the analysis profile fingerprint changes, **When** a new analysis set is produced, **Then** entities get a new identity namespace and no lineage link crosses profiles.
4. **Given** no reliable match can be established, **When** the entity is recorded, **Then** it is marked `unknown` lineage and never silently assigned an existing identity.

---

### User Story 2 - Move and Rename Detection (Priority: P1)

As a maintainer, I can see when an entity moved file or was renamed so that code history stays continuous through common refactors.

**Why this priority**: Move and rename are the most frequent refactors and the ones that most distort naive churn and authorship measures.

**Independent Test**: Build a fixture where a class moves between files and a method is renamed, with only formatting changes elsewhere. Verify a `moved` link for the class, a `renamed` link for the method, and no `created` event for either.

**Acceptance Scenarios**:

1. **Given** an entity with an unchanged structural fingerprint at a new path, **When** the parent commit is compared, **Then** a `moved` lineage event links the prior identity to the new location.
2. **Given** an entity whose name changed but structure and body are unchanged, **When** the parent commit is compared, **Then** a `renamed` event links the prior identity to the new name.
3. **Given** a file deletion plus an addition with the same entity, **When** lineage runs, **Then** the entity is linked, not classified as newly created.
4. **Given** formatting-only changes, **When** lineage runs, **Then** the entity identity is preserved.

---

### User Story 3 - Complex Change Events (Priority: P2)

As a maintainer, I can distinguish extraction, split, merge and copy so that structural refactors are described accurately rather than collapsed into "changed".

**Why this priority**: These events are less frequent but decide whether provenance is preserved for non-trivial refactors.

**Independent Test**: Fixture with a method extracted from another method, a class split into two, two classes merged, and a function copied. Verify each event type with links to all source identities.

**Acceptance Scenarios**:

1. **Given** a new entity whose body is a subset of one parent entity, **When** compared, **Then** an `extracted` event links it to that parent.
2. **Given** one parent producing two entities with disjoint content, **When** compared, **Then** `split` events link both to the parent.
3. **Given** two parents contributing to one new entity, **When** compared, **Then** a `merged` event links all parents.
4. **Given** an entity copied without removing the original, **When** compared, **Then** a `copied` event links the new entity to the original and the original stays active.

---

### User Story 4 - Confidence and Ambiguity (Priority: P2)

As a reviewer, I can see how certain a lineage link is and when several parents are plausible so that I do not trust a guessed match as fact.

**Why this priority**: The constitution requires uncertainty to be represented explicitly; a single silent match would violate evidence rules.

**Independent Test**: Fixture with two identical helper functions moved from two parents into two children. Verify each link is marked `ambiguous` with both candidates and an explicit confidence value, and that no candidate is chosen as definitive.

**Acceptance Scenarios**:

1. **Given** a candidate match, **When** its score is computed, **Then** the link records a confidence value and the rule/version that produced it.
2. **Given** two candidates with equal scores above threshold, **When** the match is resolved, **Then** the link is `ambiguous`, lists both candidates, and carries an evidence type of `inferred` or `probabilistic`.
3. **Given** no candidate above threshold, **When** the match is resolved, **Then** the entity is `unlinked` with evidence `unknown`, never assigned a fabricated parent.
4. **Given** a link is reviewed, **When** its evidence is inspected, **Then** it traces to the parent and child entity identities, commits, file paths, fingerprints and analysis profile used for matching.

## Edge Cases

- An entity whose name and path both change in one commit (rename + move together).
- Two entities in the same file with identical structure (duplicate helpers).
- A file that is generated/vendored in one commit and authored in the next.
- A commit range that is incomplete or unanalyzed: lineage must be marked `pending`, not linked.
- Unicode and case-only renames on case-sensitive filesystems.
- An entity that disappears and reappears later: resurrection must not silently reuse an identity without a confidence check.
- Empty or parse-failed entities: no lineage link is inferred from missing evidence.

## Scope

**In scope**: persistent identity, lineage event records, matching between consecutive analyzed commits, move/rename/extract/split/merge/copy detection, confidence scoring, ambiguity representation, provenance links to Feature 2 evidence, replayability, and Docker-only tests.

**Out of scope**: ownership attribution, contribution classification, original-author calculation, churn/KPI computation, reporting/UI, automatic remediation, and any change to Feature 2 measurement results.

## Dependencies

- Feature 2 (`003-source-code-analysis`): structural entities, AST/structural fingerprints, formatting labels, profile fingerprint.
- Feature 1 (`002-git-repo-ingestion`): commit graph and file-change evidence.
- Feature 4 (`004-scheduled-reanalysis`): background re-analysis trigger (lineage does not depend on it, but must not break it).
- Constitution principles I, II, III, IX.

## Success Criteria *(measurable)*

- **SC-001**: 100% of matched entities carry an evidence type from `observed`, `inferred`, `probabilistic`, `unknown`.
- **SC-002**: 0 entities are classified as newly created when a move or rename is detectable in the golden fixtures.
- **SC-003**: Replaying the same commit range and profile yields byte-identical lineage records.
- **SC-004**: 0 lineage links cross analysis-profile boundaries.
- **SC-005**: All ambiguous fixtures expose every plausible candidate and none is marked definitive.
- **SC-006**: Lineage resolution for a 1,000-entity commit range completes within 300 s via `app:lineage:run`, with no change to analysis run duration.
- **SC-007**: No unmeasured or unlinked entity is represented with confidence `1.0` or evidence `observed`.

## Requirements *(mandatory)*

- **FR-001**: System MUST assign a stable entity identity scoped to repository and analysis profile.
- **FR-002**: System MUST carry identity forward across commits when a match is established.
- **FR-003**: System MUST record lineage events as distinct types: `created`, `modified`, `moved`, `renamed`, `extracted`, `split`, `merged`, `copied`, `deleted`, `unlinked`, `ambiguous`.
- **FR-004**: System MUST NOT classify a detectable move or rename as creation.
- **FR-005**: System MUST record a confidence value and the matching rule/version for every link.
- **FR-006**: System MUST represent ambiguity explicitly with all plausible candidates.
- **FR-007**: System MUST NOT fabricate a parent for missing evidence; use `unknown`/`pending`.
- **FR-008**: System MUST keep every link traceable to source and target entity identities, commits, paths, fingerprints, and profile.
- **FR-009**: System MUST produce deterministic results for the same inputs, profile, and rule version, matching only on exact signals: structural fingerprint, qualified name, path and position, with fixed weighted confidence.
- **FR-010**: System MUST isolate lineage identity by analysis profile fingerprint.
- **FR-011**: System MUST provide an explicit `app:lineage:run <repository>` command to compute lineage after analysis, plus a status/query command to inspect lineage for an entity or commit.
- **FR-012**: System MUST run entirely with Docker-only tooling and sanitized diagnostics.
- **FR-013**: System MUST limit tracked entities to named functions, methods and classes; variables, imports and other node kinds are out of scope.
- **FR-014**: System MUST NOT change Feature 2 analysis results or Feature 4 scheduling behavior.

### Key Entities *(include if feature involves data)*

- **LineageEntity**: stable identity for a named function/method/class, scoped to `(repository, profile)`; immutable once assigned.
- **LineageEvent**: one append-only event linking a source and/or target entity, with event type, confidence, evidence type, matching rule version, commits, paths, fingerprints, profile and candidate list.
- **LineageRun**: records the command invocation, commit range, rule version and counts for replayability.
- **LineageWatermark**: last commit resolved for a `(repository, profile)` so re-runs process only new commits.
- **EntityObservation**: a Feature 2 structural entity read for one analyzed commit, with its derived fingerprint and containing-file evidence.

## Assumptions

- Feature 2 `structural_entity` rows are immutable within a profile and remain queryable after re-analysis.
- Feature 2 `analysis_commit` / `analysis_commit_file` rows provide a consecutive, ancestor-ordered commit range for the repository/profile.
- Analysis runs complete before `app:lineage:run` is invoked; the command does not trigger analysis itself.
- Named functions, methods and classes in Feature 2 carry a stable `kind` and `qualified_name` per profile.
- No per-entity AST fingerprint exists in Feature 2; Lineage derives one from stored evidence (see plan).

## References

- [Constitution III - Code Lineage and Provenance](../../.specify/memory/constitution.md)
- [Roadmap Phase 3](../../roadmap.md)
- [Feature 2 spec](../003-source-code-analysis/spec.md)
- [Feature 4 spec](../004-scheduled-reanalysis/spec.md)

## Supersession

- **Supersedes**: None
- **Superseded by**: None
