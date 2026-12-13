# Feature Specification: Source Code Analysis

**Feature Branch**: `[003-source-code-analysis]`

**Created**: 2026-12-13

**Status**: Draft

**Input**: User description: "Define Feature 2: Source Code Analysis. Using the already-ingested Git evidence, detect languages, measure lines of code, parse source into structural entities (classes, functions, methods) with structural complexity, detect generated code and formatting-only changes, and report analysis failures safely. No lineage matching, ownership attribution, contribution classification, KPI computation, or reporting. Must remain reproducible, evidence-based, and incrementally updatable."

## Clarifications

### Session 2026-12-13

- Q: When analyzing a commit, should the system analyze every file in that commit's snapshot, or only the files changed by that commit? → A: Changed files only; unchanged files reuse their most recent successful per-file analysis evidence until their content changes.
- Q: How should a line that contains both code and a comment be counted in LOC evidence? → A: One category per physical line with code winning: any code token makes it a code line, comment-only lines are comments, whitespace-only lines are blank.
- Q: Which languages must the first implementation support for classification, LOC, and structural entity extraction? → A: PHP, Python, JavaScript, and TypeScript; every other language is explicitly unknown.
- Q: Should generated or vendored files be excluded from the default authored-code LOC totals, or included and only labeled? → A: Excluded from authored totals by default, with raw and authored totals both exposed.
- Q: After parser or grammar versions change, what should happen to previously produced analysis evidence when an operator approves re-analysis? → A: Prior evidence stays immutable and queryable; the approved re-analysis creates a new versioned set, and reads use the latest complete set.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Measure Language and Size Evidence (Priority: P1)

As a maintainer, I can analyze an ingested commit so that every text file has a language classification and evidence-based line counts, giving me a trustworthy size baseline before any structural or metric work.

**Why this priority**: Language and line-of-code evidence is the minimum viable analysis slice. It delivers standalone value and is the input every later structural and metric capability depends on.

**Independent Test**: Analyze a fixture repository containing supported-language files, an unsupported-language file, a binary file, and a file with mixed comments/blanks. Verify per-file language labels and total/blank/comment/code line counts against hand-verified expectations, with unsupported and binary files marked unknown/not measured instead of zero.

**Acceptance Scenarios**:

1. **Given** an ingested repository commit and an analysis request, **When** analysis completes, **Then** an analysis-run record exists with repository, commit, status, configuration, parser versions, timestamps, and counts.
2. **Given** a text file in a supported language, **When** it is analyzed, **Then** its language, total lines, blank lines, comment lines, and code lines are recorded with an explicit evidence type.
3. **Given** a text file in an unsupported or unrecognized language, **When** it is analyzed, **Then** it is explicitly marked as unknown/unsupported and no fabricated line counts or zero-activity conclusions are recorded.
4. **Given** a binary or non-text file, **When** it is analyzed, **Then** it is marked as not measurable with the reason preserved, and it does not contribute zero-valued measurements.
5. **Given** the same commit, configuration, and parser versions are analyzed twice, **When** results are compared, **Then** the canonical measurements are identical.

---

### User Story 2 - Extract Structural Entities and Complexity (Priority: P1)

As a maintainer, I can obtain the classes, interfaces, functions, and methods present in supported-language files, together with structural complexity evidence, so that later lineage and ownership work can reference real code entities rather than raw text.

**Why this priority**: Structural entity evidence is the core value of the phase and the required input for the lineage engine. Without it, later phases cannot track code across commits.

**Independent Test**: Analyze a fixture with nested classes/functions and multiple languages. Verify entity kind, qualified name, source position, parent relationship, and structural complexity for supported files; verify unsupported-language files are marked unknown and a deliberately malformed file fails in isolation without blocking other files.

**Acceptance Scenarios**:

1. **Given** a supported-language file, **When** it is parsed, **Then** its top-level and nested entities are recorded with kind, qualified name, start/end positions, and parent relationships.
2. **Given** an entity body, **When** structural complexity is measured, **Then** the configured structural indicators (for example branch points and nesting depth) are recorded with the metric definition/version used.
3. **Given** a file with a syntax error, **When** analysis runs, **Then** that file records an explicit failure with safe diagnostics, other files still complete, and the run is marked partial rather than silently successful.
4. **Given** an unsupported language, **When** entity extraction is attempted, **Then** the result is explicitly unknown and never reported as "no entities".
5. **Given** entity evidence is stored, **When** a reviewer inspects it, **Then** it traces to the repository, commit, file version, analysis run, and parser version that produced it.

---

### User Story 3 - Separate Formatting-Only and Generated Changes (Priority: P2)

As a maintainer, I can distinguish formatting-only changes and generated or vendored code from authored semantic changes, so that later activity metrics are not inflated by noise.

**Why this priority**: Formatting noise and generated code distort every downstream indicator. Detecting them early prevents systematic measurement bias.

**Independent Test**: Analyze fixture commits that (a) change whitespace/formatting only, (b) change semantics, (c) modify a file with a generated-code marker, and (d) combine these. Verify each file-change assessment is labeled with evidence, raw measurements are preserved, and mixed commits split assessments per file.

**Acceptance Scenarios**:

1. **Given** a file change that alters formatting but not structure, **When** it is assessed, **Then** it is labeled formatting-only with the comparison basis and evidence type recorded.
2. **Given** a file change that alters structure or content semantics, **When** it is assessed, **Then** it is not labeled formatting-only and the distinction is explained by the recorded evidence.
3. **Given** a file matching generated/vendored conventions or markers, **When** it is analyzed, **Then** it is labeled as generated with an inferred evidence type while its raw language/LOC measurements remain available.
4. **Given** a commit mixing authored, formatting-only, and generated changes, **When** assessments are produced, **Then** each file receives its own label and no commit-wide assumption overrides file-level evidence.
5. **Given** no reliable basis exists to classify a change, **When** the assessment runs, **Then** the label is unknown/insufficient evidence rather than a guessed category.

---

### User Story 4 - Re-analyze Incrementally and Fail Safely (Priority: P3)

As a maintainer, I can re-run analysis without duplicating work, and when analysis cannot complete I receive actionable diagnostics while previously stored evidence stays intact.

**Why this priority**: Repositories grow continuously; safe, incremental, idempotent analysis keeps the evidence current without corrupting it. It is important but depends on the core measurement slices.

**Independent Test**: Analyze a repository, re-run unchanged (no duplicates), add commits and re-run (only new work), then force an unsupported file, a parse failure, and a configured limit. Verify run statuses, failure detail, preserved prior evidence, and no partial committed measurements.

**Acceptance Scenarios**:

1. **Given** a repository already analyzed at a commit, **When** analysis is re-run with no new commits, **Then** zero new measurements are created and existing evidence is unchanged.
2. **Given** new commits after a successful analysis, **When** analysis is re-run, **Then** only the new commits are analyzed and the analysis watermark advances once.
3. **Given** configured limits (files per run, file size, runtime) are exceeded, **When** analysis runs, **Then** the run fails safely with an actionable category, commits no partial measurements, and leaves prior evidence intact.
4. **Given** a partial failure, **When** a reviewer inspects status, **Then** counts, failure categories, affected files, and parser versions are visible with sanitized diagnostics.
5. **Given** parser or grammar versions changed since the last successful analysis, **When** analysis is requested, **Then** the system requires an explicit re-analysis decision instead of silently mixing evidence from different parser versions.

---

### Edge Cases

- A file contains multiple embedded languages (for example markup with embedded scripts): the primary language is recorded and any unanalyzed embedded regions are marked unknown/insufficient.
- An empty file, or a file containing only comments/whitespace: counts are recorded as measured zeros with the file still classified, not as "no evidence".
- A very large file or a file exceeding the configured size limit: the file is marked not analyzed with a limit reason; the run follows the safe-limit policy.
- Non-UTF-8 or invalid-encoding text: the file is marked undecodable/unknown with a reason; no guessed content counts.
- Minified, bundled, or compressed source: marked as inferred generated/minified; raw measures preserved.
- Vendored third-party directories: marked inferred as vendored/generated per configuration; distinguishable from authored code.
- Renamed or moved files: entity and LOC evidence attach to the file version at the analyzed commit, independent of rename history.
- Deleted files: no new measurements; prior evidence remains queryable.
- Merge commits: analysis operates on the resulting commit snapshot, not on diff composition.
- Symlinks, submodules, and empty directories: marked as not analyzable with a reason, never zero measurements.
- Parser crash or timeout on one file: isolated failure evidence; other files continue; run status reflects partial completion.
- History rewrite conflict inherited from ingestion: analysis is blocked until the ingestion conflict is resolved.
- The same file content appears under multiple paths: each path is measured and traced independently; deduplication is not assumed.

## Requirements *(mandatory)*

### Functional Requirements

**Analysis runs and traceability**

- **FR-001**: System MUST analyze code content for a registered, ingested repository at a specific commit, defaulting to the latest successfully ingested default-branch head. Per-commit analysis MUST cover the files changed by that commit and MUST reuse the most recent successful per-file analysis for unchanged files, preserving file-version identity.
- **FR-002**: System MUST create an analysis-run record capturing repository, commit, requested/analyzed scope, status, configuration snapshot, parser/grammar versions, timestamps, and counts.
- **FR-003**: System MUST link every measurement and assessment to its repository, commit, file version, and analysis run.
- **FR-004**: System MUST produce reproducible results: the same commit content, configuration, and parser versions MUST yield identical canonical measurements.
- **FR-005**: System MUST support partial analysis, recording per-file failures while completing unaffected files, and MUST mark the run partial rather than successful when any requested file could not be analyzed.
- **FR-006**: System MUST require explicit re-analysis when parser/grammar versions or analysis configuration change, and MUST NOT silently mix measurements produced under different versions. An approved re-analysis MUST preserve prior evidence immutably, create a new versioned analysis set, and make reads use the latest complete set for the repository.
- **FR-007**: System MUST block analysis for a repository in an unresolved ingestion conflict state.

**Language, LOC, and content classification**

- **FR-008**: System MUST classify each file's language using a declared language registry and MUST record an explicit unknown/unsupported result when no supported language matches.
- **FR-009**: System MUST measure text-file size evidence: total lines, blank lines, comment lines, and code lines, per file and per analyzed commit. Each physical line MUST fall into exactly one category — code when it contains any code token, otherwise comment when it contains comment content, otherwise blank — and the total MUST equal code + comment + blank.
- **FR-010**: System MUST record whether each measurement is exact or approximate and the basis used.
- **FR-011**: System MUST mark binary, non-text, undecodable, or non-analyzable files explicitly with a reason and MUST NOT record zero-valued measurements for them.
- **FR-012**: System MUST detect generated or vendored code candidates using configurable markers and path conventions, record them with an inferred evidence type, and preserve their raw measurements separately from authored-code measurements. Default authored-code totals MUST exclude generated/vendored files, and both raw and authored totals MUST be exposed.
- **FR-013**: System MUST detect formatting-only file changes by comparing structural content before and after the change, recording the comparison basis and evidence type.
- **FR-014**: System MUST record an unknown/insufficient-evidence assessment when formatting-only status cannot be determined, rather than guessing.

**Structural analysis**

- **FR-015**: System MUST parse supported-language files into a structural representation and extract entities: classes, interfaces, traits/enums where the language supports them, functions, methods, namespaces/modules, and their nesting relationships.
- **FR-016**: System MUST record entity evidence: kind, qualified name, start/end source positions, parent entity, and the containing file version.
- **FR-017**: System MUST record structural complexity evidence per entity using a named, versioned definition (for example branch points and nesting depth), without inventing values for unparsed content.
- **FR-018**: System MUST record parse failures per file with a safe, actionable reason and MUST isolate failures so other files continue.
- **FR-019**: System MUST mark entity and complexity evidence as unknown/insufficient for unsupported languages instead of reporting empty entity sets as fact.
- **FR-020**: System MUST retain an auditable parser-output reference or deterministic fingerprint sufficient to replay/inspect the parse result.

**Evidence integrity**

- **FR-021**: Every measurement and assessment MUST carry an evidence type: `observed`, `inferred`, `probabilistic`, or `unknown`.
- **FR-022**: Incomplete or unmeasured inputs MUST be marked `incomplete`, `pending`, or `unknown` and MUST NOT be emitted as zero activity.
- **FR-023**: System MUST persist sanitized diagnostics only; credentials, tokens, and secret-bearing URLs MUST NOT appear in stored or printed analysis output.
- **FR-024**: System MUST expose analysis status, counts, version information, and failure summaries through a safe operator-facing command.
- **FR-025**: System MUST enforce configurable safe limits for files per run, maximum file size, and maximum runtime, failing safely without committing partial measurements.
- **FR-026**: System MUST apply idempotent uniqueness rules so repeated analysis cannot create duplicate measurements for the same repository, commit, file version, configuration, and parser versions.
- **FR-027**: System MUST support incremental analysis keyed to a per-repository analysis watermark, analyzing only commits not yet successfully analyzed.
- **FR-028**: System MUST keep analysis-run and evidence records auditable and immutable once complete; corrections are new runs, not in-place rewrites.
- **FR-029**: System MUST record the language registry, parser/grammar versions, generated-code rules, complexity definition, and formatting-comparison rules in effect for each run.
- **FR-030**: System MUST allow an operator to request analysis for one repository/commit and to inspect the resulting evidence without requiring host tooling beyond the documented Docker workflow.

### Key Entities *(include if feature involves data)*

- **AnalysisRun**: A single analysis execution for one repository commit; holds status, scope, configuration snapshot, parser/grammar versions, timestamps, counts, failure summary, and evidence references.
- **FileVersion**: The content identity of a file at an analyzed commit (path plus content fingerprint), independent of later renames.
- **LanguageClassification**: The declared language assigned to a file version, with confidence/evidence type and the registry version used.
- **LocMeasurement**: Per-file line evidence (total, blank, comment, code), exactness indicator, and evidence type.
- **StructuralEntity**: A class/interface/trait/enum/function/method/module extracted from a file version, with kind, qualified name, positions, and parent relationship.
- **ComplexityMeasurement**: A named, versioned structural complexity value attached to an entity or file, with its definition and evidence type.
- **GeneratedCodeAssessment**: Indicates whether a file version is generated or vendored, the detected basis, and evidence type, while preserving raw measurements.
- **FormattingOnlyAssessment**: Indicates whether a file change is formatting-only, the comparison basis, and evidence type.
- **AnalysisFailure**: A per-file failure with category, safe reason, and affected file/commit/run references.
- **AnalysisWatermark**: The last successfully analyzed commit and analysis configuration/version state for a repository, used for incremental runs and version-change detection.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: For the canonical fixture repository, language and LOC evidence matches hand-verified expectations for 100% of supported-language files, including exact total/blank/comment/code counts.
- **SC-002**: 100% of analysis outputs carry an evidence type, and 0 unmeasurable files are reported as zero-activity measurements.
- **SC-003**: Re-analyzing the same commit, configuration, and parser versions produces identical canonical evidence (identical fingerprint) in 100% of repeated runs.
- **SC-004**: Structural entity extraction identifies 100% of expected entities with correct kind, qualified name, and parent relationship on the curated fixture set.
- **SC-005**: Formatting-only detection correctly labels 100% of curated formatting-only and semantic-change fixtures, with no guessed labels when evidence is insufficient.
- **SC-006**: Generated/vendored detection labels 100% of curated generated fixtures while preserving their raw measurements, and default authored-code totals exclude those files in 100% of runs.
- **SC-007**: An analysis run with at least one unparseable or unsupported file completes the remaining files, reports the failures, and marks the run partial in 100% of such cases.
- **SC-008**: A re-run with no new commits creates zero new measurements; a run after N new commits analyzes only those N commits and advances the analysis watermark once.
- **SC-009**: Exceeding any configured limit fails the run safely with an actionable category, commits no partial measurements, and preserves prior evidence in 100% of tested cases.
- **SC-010**: An operator can trace any reported measurement back to repository, commit, file version, analysis run, configuration, and parser versions in a single status/inspection query without host tooling.
- **SC-011**: Analysis of a representative 1,000-file, mixed-language fixture completes within the documented default runtime budget or fails safely at the configured limit.
- **SC-012**: After an approved parser-version change re-analysis, 100% of prior evidence remains queryable and reads return only the latest complete versioned set, with no mixed-version results.

## Assumptions

- Initial supported languages are PHP, Python, JavaScript, and TypeScript (confirmed by clarification), matching the languages validated for the approved parsing strategy; additional languages are additive through the language registry.
- Analysis operates on file content materialized from the repository at the analyzed commit, not on a developer working tree or on diff text alone.
- Per-commit analysis is change-scoped: files unchanged since their last successful analysis reuse that evidence until their content changes, so run cost stays proportional to actual activity.
- v1 analysis executes synchronously but keeps run records async-compatible, consistent with the ingestion baseline and the approved background-processing strategy.
- Structural complexity v1 is a configurable, named measure based on branch points and nesting depth; a specific complexity formula is finalized during planning and recorded per run.
- Generated/vendored detection defaults to well-known markers and path conventions, is configurable, and reports inferred evidence rather than certainty.
- Formatting-only detection compares structural content for supported languages; unsupported languages remain unknown rather than approximating.
- The feature is triggered through the existing Docker-only operator console flow; scheduling, queuing, API, and UI are deferred.
- Analysis limits default to conservative values and are configurable per environment, following the ingestion safe-limit pattern.
- The feature is scoped to a single repository commit snapshot per run; multi-ref and tag analysis remain deferred.
- Feature 1 ingestion evidence, watermarks, conflict handling, and sanitization patterns are reused rather than duplicated.

## Out of Scope

- Code lineage, entity matching across commits, move/rename/extraction/split/merge detection (later phase).
- Ownership attribution, original-author/active-maintainer calculations, ownership history (later phase).
- Contribution classification (New Work, Refactoring, Help Others, Churn/Rework), KPI computation, and metric aggregation (later phases).
- Reporting, dashboards, exports, and user interfaces (later phase).
- Analysis of non-default refs, tags, multiple branches in one run, or organization-wide discovery.
- Semantic code quality grading, vulnerability scanning, test-coverage analysis, and security analysis.
- Distributed workers, streaming analysis, and cross-repository analysis.
- Automatic re-analysis of historical commits when parser versions change beyond the explicit version-change guard.

## Dependencies

- Feature 1 ingestion: registered repositories, commit/file-change evidence, raw artifacts, watermarks, conflict state, and safe diagnostics.
- Approved parsing strategy decision (polyglot parser behind a language-aware adapter boundary, deterministic output, version pinning); production grammar packaging follow-up must be resolved during planning.
- Backend application and PostgreSQL evidence store decisions already accepted for the modular monolith.
- Constitution principles: evidence-based metrics, reproducibility, explainability/audit, DDD boundaries, test/quality gates, and no silent historical rewrites.
