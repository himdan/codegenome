# ADR-0011: Profile-Scoped Code Lineage Identity

- **ID**: ADR-0011
- **Title**: Profile-Scoped Code Lineage Identity
- **Status**: Accepted
- **Date**: 2026-12-23
- **Deciders**: Mohamed Chehimi (sole maintainer; recorded consensus, 2026-12-23)

## Context

Constitution III requires stable entity identity and provenance across commits,
including move/rename/extract/split/merge/copy detection with explicit confidence
and ambiguity. Feature 2 (`ADR-0009`) stores per-file structural fingerprints and
named structural entities, but no per-entity AST fingerprint, and its evidence is
immutable per analysis profile. Feature 4 (`ADR-0010`) schedules profile-drift
re-analysis and must keep its behavior unchanged.

Lineage therefore has to be derived from existing Feature 2 evidence without
mutating analysis results, mixing profiles, or extending the 300 s analysis
budget.

## Decision

**Accepted:**

1. Add a `Lineage` bounded context under `backend/src/Lineage/` with its own
   ports (`LineageEvidencePort`, `LineageStorePort`), PostgreSQL tables
   (`lineage_entity`, `lineage_event`, `lineage_run`, `lineage_watermark`), and
   two Symfony console commands: `app:lineage:run --repository=<id>` and
   `app:lineage:status --repository=<id> [--commit=<sha>|--entity=<id>]`.
   Lineage is an explicit operator step after analysis; it is not called by
   `app:analysis:run` or by the Feature 4 scheduler/worker.
2. Scope identity to `(repository_id, analysis_profile_id)` and advance it across
   consecutive analyzed commits only. Events are append-only and carry event
   type, evidence type (`observed`/`inferred`/`probabilistic`/`unknown`),
   confidence, `rule_version`, source/target entity ids, commits, paths,
   fingerprints, profile and candidate lists. `lineage_entity.deleted_commit_sha`
   records when an entity disappears so later incremental runs still see all
   still-active entities of the profile. A `lineage_watermark` bounds re-runs to
   unprocessed commits; run IDs are deterministic and `ON CONFLICT DO NOTHING`
   prevents duplicate concurrent runs.
3. Derive a per-entity fingerprint deterministically in PHP from stored Feature 2
   evidence (`kind`, `branch_points`, `max_nesting_depth`, `complexity_value`),
   explicitly excluding qualified name, path and line/column so that moves and
   renames preserve identity. Matching uses only these exact signals with fixed
   versioned weights (`lineage_rules_v1`, threshold 0.75 in
   `backend/config/packages/lineage.yaml`). Structural split, merge, extract and
   copy rules use exact path/kind/fingerprint signals and never fabricate a
   parent: ties become `ambiguous`/`probabilistic` with every candidate, and
   missing evidence becomes `unlinked`/`unknown` (confidence 0.0).
4. Make lineage record IDs and event timestamps deterministic (derived from
   repository, profile, commit, rule version and ordinal, plus the commit's
   `committed_at_utc`) so that replaying the same commit range and profile
   yields byte-identical lineage records. Run metadata (`lineage_run.started_at`
   and `finished_at`) retains wall-clock time for auditing.
5. Track only named `function`, `method`, `class`, `interface`, `trait` and
   `enum` entities. No ownership attribution, contribution classification, KPI,
   reporting or UI is added.

- `shortcut: derived fingerprint omits node-level AST text, so two entities with identical shape but different names/paths can collide; qualified name + path + position disambiguate and ties are surfaced as ambiguous, upgrade to parser-emitted per-entity fingerprints if collision rates become material.`

## Alternatives Considered

- **File-level `structural_fingerprint` as entity fingerprint:** rejected
  because a rename or move changes the containing file's fingerprint and would
  break identity preservation across refactors.
- **Compute lineage inside `app:analysis:run`:** rejected to keep Feature 2
  results and the 300 s analysis budget untouched and to keep lineage replayable
  independently.
- **Parser-emitted per-entity AST fingerprint:** strongest signal, but requires
  changing the pinned parser/runtime and invalidating the Feature 2 profile;
  deferred per the shortcut above.
- **Fuzzy string/similarity matching of entity bodies:** rejected because
  Feature 2 stores no per-entity body text and constitution II/III require
  exact-signal, auditable evidence rather than fabricated links.

## Consequences

### Positive
- Stable, profile-scoped identity and auditable lineage events without changing
  Feature 2 or Feature 4 evidence, scheduling or budgets.
- Ambiguity and missing evidence are explicit; no silent definitive links.
- Deterministic replay and incremental watermark processing keep command runs
  bounded.

### Negative / Tradeoffs
- Identically shaped entities can collide on the derived fingerprint; ties are
  reported as `ambiguous` instead of resolved definitively.
- Split/merge/extract/copy detection is structural and heuristic (`inferred`),
  not a full AST diff.
- Lineage is computed only when the operator invokes `app:lineage:run`; status
  reports `pending` until then.

## References

- Spec: `specs/005-code-lineage/spec.md`
- Plan: `specs/005-code-lineage/plan.md`
- Quickstart: `specs/005-code-lineage/quickstart.md`
- Constitution: `.specify/memory/constitution.md`
- Related ADRs: `docs/adr/0009-analysis-profile-versioning.md`, `docs/adr/0010-scheduled-reanalysis.md`

## Supersession

- **Supersedes**: -
- **Superseded by**: -
