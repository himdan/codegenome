# Domain Glossary

**Status**: Draft  
**Owner**: Maintainer group  
**References**: `roadmap.md`, `.specify/memory/constitution.md`, `specs/001-project-foundation/spec.md`

Canonical terms for CodeGenome. Definitions align with roadmap and constitution.

| term | definition | aliases (use carefully) | not_to_use | source_refs | owner | status |
|---|---|---|---|---|---|---|
| Evidence | Observable repository artifact/data used to support a metric or classification (commits, diffs, file paths, entity IDs, timestamps, measurements). | source evidence | guess, assumption | constitution I, roadmap 2.1 | Maintainer group | draft |
| Observed fact | A value directly extracted from repository evidence without inference. | direct observation | inferred value | constitution I | Maintainer group | draft |
| Inferred classification | A classification derived by deterministic/probabilistic rules from evidence; must be labeled as inferred/probabilistic. | derived classification | fact (when inferred) | constitution I | Maintainer group | draft |
| Probabilistic classification | An inferred classification with explicit uncertainty/confidence. | confidence-based classification | certain classification | constitution I | Maintainer group | draft |
| Unknown / insufficient evidence | State when evidence is missing or inadequate to support a conclusion. Must not be represented as zero activity. | unknown | zero, none | constitution I | Maintainer group | draft |
| Lineage | The tracked history of a code entity across commits, including identity-preserving changes. | code lineage | file history only | constitution III, roadmap 2.3 | Maintainer group | draft |
| Provenance | The recorded origin and transformation path of a code entity/contribution. | origin trace | ownership (alone) | constitution III | Maintainer group | draft |
| Code entity | A trackable unit of code (e.g., file/symbol/function/class/block as defined by model) with stable identity across history when resolvable. | entity | line only | constitution III, roadmap 4.1 | Maintainer group | draft |
| Lineage event | A classified change connecting entity versions (`created`, `modified`, `moved`, `renamed`, `extracted`, `split`, `merged`, `copied`, `deleted`, `unlinked`, `ambiguous`) with explicit evidence type, confidence and rule version. | evolution event | edit | constitution III, specs/005-code-lineage/spec.md | Maintainer group | draft |
| Lineage entity | Stable identity for a named function/method/class/interface/trait/enum scoped to `(repository_id, analysis_profile_id)` and carried forward by exact-signal matching. | tracked symbol | file path alone | specs/005-code-lineage/spec.md, ADR-0011 | Maintainer group | draft |
| Derived entity fingerprint | Per-entity SHA-256 over kind and structural complexity fields (`branch_points`, `max_nesting_depth`, `complexity_value`), excluding name, path and position so moves/renames preserve identity. | shape hash | file structural fingerprint | specs/005-code-lineage/plan.md, ADR-0011 | Maintainer group | draft |
| Lineage rule version | Versioned identifier (`lineage_rules_v1`) attached to every lineage event so confidence weights and matching rules stay auditable. | scoring version | run id | specs/005-code-lineage/spec.md, ADR-0011 | Maintainer group | draft |
| Original author | Contributor who initially introduced the code/entity. | creator | owner (ambiguous) | constitution V, roadmap 2.4 | Maintainer group | draft |
| Active maintainer | Contributor currently responsible for maintaining the code/entity at a point in time. | maintainer | original author | constitution V, roadmap 2.4 | Maintainer group | draft |
| Ownership attribution | Assignment of contribution/maintenance shares to contributors; may be fractional and time-dependent. | attribution | blame only | constitution V | Maintainer group | draft |
| Churn exposure | Fraction of originally introduced code subsequently modified or deleted within an observation window. | exposure | churn (ambiguous) | roadmap 2.5 | Maintainer group | draft |
| Rework activity | Cumulative activity associated with modifying/deleting previously introduced code. | rework | churn (ambiguous) | roadmap 2.5 | Maintainer group | draft |
| Observation window | Configurable time period used to evaluate post-introduction changes (e.g., 30-day initial model). | window | deadline | roadmap 2.5 | Maintainer group | draft |
| Hybrid measurement | Combined measurement using normalized LOC and AST units with explicit configurable weight. | hybrid model | LOC-only or AST-only | constitution IV, roadmap 2.2 | Maintainer group | draft |
| LOC (Lines of Code) | Text-line based size/change measure; raw value preserved independently. | lines changed | AST | constitution IV | Maintainer group | draft |
| AST (Abstract Syntax Tree) | Structured syntax-tree representation of source code used for structural measurement/classification. | syntax tree | text diff | constitution IV | Maintainer group | draft |
| AST unit | Normalized structural measurement unit derived from AST analysis; raw value preserved independently. | structural unit | LOC | constitution IV | Maintainer group | draft |
| Normalization | Documented transformation of raw measurements into comparable values for hybrid aggregation. | scaling | guessing | constitution II/IV | Maintainer group | draft |
| Reproducibility | Ability to obtain the same result from the same repository state, config, and model version. | deterministic replay | approximate repeat | constitution II | Maintainer group | draft |
| Snapshot | Identified repository state used as analysis input. | repo snapshot | latest state only | constitution IX | Maintainer group | draft |
| Pending | State indicating an observation window/calculation is not complete; not a final value. | in-progress | zero | constitution I, roadmap 2.5 | Maintainer group | draft |
| Ambiguous lineage | Lineage case where multiple plausible origins exist; must be represented explicitly with uncertainty. | uncertain lineage | resolved by guess | constitution III | Maintainer group | draft |
| Analysis profile | Versioned registry of languages, grammar pins, and LOC/complexity/formatting/generated rule ids used for a measurement set. | profile, config snapshot | ad-hoc settings | specs/003-source-code-analysis/data-model.md, ADR-0009 | Maintainer group | draft |
| Profile fingerprint | Canonical SHA-256 over the analysis profile and resolved parser/runtime/grammar versions; identifies an immutable evidence set. | config hash | run id | specs/003-source-code-analysis/data-model.md, ADR-0009 | Maintainer group | draft |
| Structural fingerprint | Hash of a file's normalized syntax structure, insensitive to whitespace/comments; used to classify formatting-only change. | AST hash | content hash | specs/003-source-code-analysis/research.md R-007 | Maintainer group | draft |
| LOC category | Exactly one of blank/comment/code assigned to each physical line; `total = blank + comment + code`, code wins on mixed lines. | line class | double-counted line | specs/003-source-code-analysis/research.md R-004 | Maintainer group | draft |
| Structural complexity | Versioned value `structural_complexity_v1 = 1 + branch_points` for a structural entity. | cyclomatic complexity (unqualified) | guessed complexity | specs/003-source-code-analysis/data-model.md | Maintainer group | draft |
| Generated/vendored file | File labeled generated, vendored, or minified by path/content rules; raw LOC retained, excluded from authored totals. | third-party code (unqualified) | authored code | specs/003-source-code-analysis/research.md R-006 | Maintainer group | draft |
| Formatting-only change | File change whose structural fingerprint is unchanged from its parent while content differs; labeled observed/inferred, never assumed. | whitespace change (when comments changed) | semantic change | specs/003-source-code-analysis/research.md R-007 | Maintainer group | draft |
| Analysis completeness | Per-total state (`complete`/`partial`) indicating whether any file lacked reliable LOC evidence; unknown is never zero. | coverage | 100% (when partial) | specs/003-source-code-analysis/data-model.md | Maintainer group | draft |
| Profile drift | State where a repository's analysis watermark references a profile id other than the current pinned profile; triggers one background re-analysis job. | stale profile | periodic re-analysis | specs/004-scheduled-reanalysis/spec.md, ADR-0010 | Maintainer group | draft |
| Reanalysis job | Durable, atomically-claimable unit of background work keyed by repository+scope+profile fingerprint; retried with backoff then dead-lettered. | queue item | ad-hoc command | specs/004-scheduled-reanalysis/spec.md, ADR-0010 | Maintainer group | draft |
| Dead letter | Terminal job state after the maximum attempts are exhausted; requires operator intervention, never auto-recovered. | failed (ambiguous) | dropped job | ADR-0010 | Maintainer group | draft |

## Rules

- Use canonical `term` in specs/docs/ADRs.
- Add new domain terms here when introduced.
- If a term conflicts with constitution/roadmap, constitution/roadmap wins and glossary must be corrected.
