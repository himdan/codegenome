# INV-004: Git Integration Investigation

- **ID**: INV-004
- **Area**: git-integration
- **Status**: recommended (evidence captured; ADR Proposed, not approved)
- **Owner**: Mohamed Chehimi (sole maintainer)
- **Target milestone**: Feature 0 sign-off
- **Decision ADR**: ADR-0005 (Proposed)

## Requirement / Context

Select and validate the Git integration capability for CodeGenome per roadmap/Feature 0 constraints. CodeGenome needs evidence-grade access to commit history, metadata, diffs, rename/move signals, merge structure, and blame/line attribution for future ingestion, lineage, ownership, and churn analysis. Feature 0 validates capability/toolchain only; no Git ingestion business feature is implemented.

Constraints: evidence fidelity; reproducibility/determinism (pinned versions, stable machine-readable formats); DDD boundary isolation (adapter behind port; no Git leakage into domain); Docker-only PoC execution; no host Git/backend toolchain required; operational simplicity and security hygiene.

## Candidates

- **Candidate A (preferred provisional): Git CLI adapter** — invoke pinned `git` executable as subprocess inside Docker; explicit args and machine-readable formats (`--pretty=format`, `--numstat`, `--name-status`, `-z`, `-M/-C`); encapsulated behind infrastructure adapter/application port.
- **Candidate B: libgit2 (pygit2 binding PoC)** — evaluate libgit2 API via `pygit2` in Docker to assess capability/packaging/viability. (PHP libgit2 binding viability noted as a risk/limitation; no silent runtime substitution for production decision.)
- **Candidate C: Language-native Git library (Gitonomy/Gitlib, PHP)** — PHP library that wraps/executes Git CLI; evaluated for API ergonomics and parity.

No additional candidates added.

## Evaluation Criteria (priority order)

1. **Evidence fidelity**: SHA/parents, author/committer identity+timestamps+timezone offsets, message, add/mod/del/rename/copy, rename detection + thresholds, diff/numstat, binary/empty diff, merge commits/multi-parent, blame capability, shallow/partial history behavior.
2. **Reproducibility/determinism**: pinned Git/runtime versions, recorded config/options, machine-readable/NUL-delimited output where applicable, locale/encoding/timezone handling, repeat run yields equivalent normalized output.
3. **DDD boundary fit**: adapter + port; domain independent of CLI/library objects; normalize to app DTO/records; preserve raw evidence when needed.
4. **Docker/CI operability**: pinned images, no host toolchain, repeatable fixture, deterministic CI, exit-code/timeout/stderr/arg safety.
5. **Performance/large-history viability**: qualitative only (process overhead, batching, large diffs, incremental/resumability, shallow clone limits). No production-scale claim.
6. **Maturity/licensing/operational simplicity**: maintenance, license, runtime compatibility, security constraints, packaging/debuggability.

## Evidence

### Fixture (deterministic)

Fixture script: `investigations/poc/inv-004-git-integration/fixture/create-fixture.sh` (creates repo with controlled history). Includes: initial commit; modification; file addition; deletion; rename with substantial similarity (`README.md` -> `docs/README.md`, `src/hello.txt` -> `src/hello-renamed.txt` with small edit); binary file add/modify (`assets/logo.bin`); empty file (`empty.txt`); merge commit (2 parents); author/committer identity+timestamp distinction (commit 2 uses Bob author / CI Committer with different timestamps and `-0500` offset).

All PoCs executed in Docker (no host Git/PHP/Python/Composer required).

Image digests (recorded):
- `alpine/git:2.47.2` -> `alpine/git@sha256:062a01ad7a0eb17cff382bc5e26086b4d710e56dfdfdf001109a49b6d9bd378c`
- `python:3.13-alpine` -> `python@sha256:758d04216452bb905dc25d2c34792b88c111eb4306b754a4cabb655293fca8a5`
- `php:8.4-cli-alpine` -> `php@sha256:27dfa2ee8fca616cd19da27b5e14393f0345e531a258d19182fbb0534b17353f`
- `composer:2.8` -> `composer@sha256:5248900ab8b5f7f880c2d62180e40960cd87f60149ec9a1abfd62ac72a02577c`

### Candidate A: Git CLI (PoC executed) — PASS

PoC: `investigations/poc/inv-004-git-integration/candidate-a-git-cli/run.sh` (log: `/tmp/opencode/inv004-a-run2.log`).

Commands/capabilities demonstrated:
- `git --version` => `git version 2.47.2`.
- Deterministic fixture creation in container.
- Commit enumeration: `git log --all --reverse --date=iso-strict --pretty=format:...` (machine-readable, NUL/field-delimited record format used for log capture).
- Metadata: SHA, parent SHAs, author/committer names/emails/timestamps/timezone offsets, subject/body captured by format.
- Rename/move detection: `git show --name-status -M --find-renames=50 ...` showed `R100 README.md -> docs/README.md` and `R084 src/hello.txt -> src/hello-renamed.txt`; `git diff-tree --numstat -M ...` showed `0 0 README.md => docs/README.md`, `2 0 src/{hello.txt => hello-renamed.txt}`; NUL-delimited name-status also captured.
- Binary/delete: `git show --numstat --name-status` on binary/delete commit showed `M assets/logo.bin` and `D docs/notes.txt` (binary numstat handled as `- -` by Git in numstat contexts; command output captured without corruption).
- Merge commit: parents shown (`e15d287... 86cca12... 8b9fb8...`); default `diff-tree` for merge produced no file lines (expected without `-m/-c/--cc`); `diff-tree -m` showed per-parent changes. Semantics documented.
- Blame: `git blame --line-porcelain` returned line attribution including original author/committer/time/tz/previous filename (`src/hello.txt`) for renamed file.
- Empty file: `git ls-tree -r HEAD -- empty.txt` returned blob entry (`e69de29...`).
- Determinism: same normalized log command run twice; SHA-256 hashes identical (`2507524077f31b...`).

Observed constraint: requires careful command selection (`-m` for merge diffs, rename threshold config, porcelain/NUL formats) and adapter normalization.

### Candidate B: libgit2 / pygit2 (PoC executed) — PARTIAL

PoC: `investigations/poc/inv-004-git-integration/candidate-b-libgit2/run.sh` (log: `/tmp/opencode/inv004-b-run.log`).

Observed:
- Dockerized Python 3.13 alpine installed `pygit2==1.16.0` (`LIBGIT2_VERSION 1.8.1`) with build deps.
- Commit enumeration/metadata accessible (SHAs, parents, messages shown; author/committer/timestamps accessible via API though not fully printed in script).
- Rename detection worked after `diff.find_similar()`: `R README.md -> docs/README.md sim 100`, `R src/hello.txt -> src/hello-renamed.txt sim 88`.
- Binary/delete detected (`M assets/logo.bin binary None`, `D docs/notes.txt binary None`).
- Merge parents detected.
- Blame attempt failed in script with `TypeError: an integer is required` when indexing blame hunk (`for i,h in enumerate(blame[:2],1)` usage pattern); indicates API usage/ergonomics risk but not proof blame impossible. Needs follow-up.

Assessment: capable low-level API, but binding/build complexity and PHP ecosystem viability concern (for selected PHP backend) are material. Would add native dependency/binding maintenance risk.

### Candidate C: Gitonomy/Gitlib (PHP) (PoC executed) — PARTIAL

PoC: `investigations/poc/inv-004-git-integration/candidate-c-gitonomy/run.sh` (log: `/tmp/opencode/inv004-c-run2.log`).

Observed:
- Composer install succeeded (`gitonomy/gitlib v1.7.2` locked; composer log shows install).
- Gitonomy executed against fixture in Docker and returned commit metadata/parents and author/committer timestamps (ISO atoms); however timezone offsets were normalized to `+00:00` in output (original fixture used `+01:00` / `-0500`) — evidence-fidelity concern for timezone offset preservation.
- Rename commit reported as renames (`isRename=yes`) for both files; binary/delete detected (`isBinary=yes`, delete detected).
- Merge parents detected (2 parents).
- Blame capability reported `blame_supported=yes` (method exists) but line-level attribution details not deeply validated.
- Empty-file inspection via API failed with `Call to undefined method Gitonomy\Git\Blob::getMode()` (API ergonomics/coverage issue in this script/context).
- Important packaging/semantics finding: library uses Git CLI under the hood (`symfony/process` dependency; test container installed git `2.56.1` via apk while PoC also referenced `alpine/git:2.47.2`). This is a wrapper, not an independent Git implementation.

Assessment: convenient PHP API but inherits Git CLI dependency while adding abstraction/version drift risk (container git version differed) and some metadata/ergonomics gaps.

## Capability Matrix

| Capability | Git CLI (A) | libgit2/pygit2 (B) | Gitonomy (C, PHP) |
|---|---|---|---|
| Commit SHA/parents | Pass | Pass | Pass |
| Author/committer identity | Pass | Pass (API) | Pass |
| Author/committer timestamps + timezone offset | Pass (explicit format) | Pass (API; not fully printed) | Partial (timestamps present; offsets normalized to +00:00 in observed output) |
| Commit message/body | Pass | Pass | Pass (subject shown) |
| File add/mod/del/rename/copy | Pass | Pass | Partial (rename/add/del/binary seen; copy not tested) |
| Rename detection + threshold | Pass (`-M`/`-C`, threshold) | Pass (`find_similar`) | Partial (rename flagged; threshold/control not validated) |
| Diff content + numstat | Pass | Pass (diff API) | Partial (raw diff/ranges; numstat totals not direct) |
| Binary/empty diff handling | Pass | Pass/Partial (binary flag None) | Partial (binary detected; empty-file API error) |
| Merge parents + diff semantics | Pass (explicit `-m`) | Pass (parents) | Pass parents / not deeply tested diff semantics |
| Blame/line attribution | Pass | Partial (script error; needs follow-up) | Partial (method exists; not deeply validated) |
| Shallow/partial history behavior | Known/controllable (documented limitation) | Possible but not tested | Depends on underlying Git; not tested |
| Docker/CI operability | Pass (simple pinned image) | Partial (native build deps) | Pass but wrapper around Git CLI |
| DDD adapter fit | Excellent (normalize CLI output) | Good (normalize library objects) | Good (normalize library objects) but leaky abstraction risk |
| Licensing/maturity/ops | Mature (GPLv2 Git tool; operationally standard) | libgit2 GPLv2 w/ linking exception; binding maintenance risk | MIT package; wrapper depends on Git CLI |

## Security / Operational Considerations (for future adapter)

- Use subprocess exec with argument array (no shell interpolation).
- Isolate repo paths/workdirs; enforce allowlisted commands/options.
- Set timeouts/resource limits/cancellation; capture exit code/stderr.
- Disable/avoid hooks and repo-controlled execution (`core.hooksPath=/dev/null`, no `git -c` unsafe overrides from untrusted input, never execute repo scripts).
- Treat untrusted repos as hostile (path traversal/symlink/binary/huge diff/LFS considerations).
- Preserve raw evidence + normalized records; log command/version/config for audit.
- Do not use shallow clones where lineage/churn evidence completeness is required unless missing-history is explicitly represented.

## Proof of Concept / Spike

- **Scope**: Minimal Docker-only capability spike for Git CLI, libgit2/pygit2, and Gitonomy/PHP against deterministic fixture repo. No ingestion business feature.
- **Commands run**:
  - `bash investigations/poc/inv-004-git-integration/candidate-a-git-cli/run.sh` (PASS)
  - `bash investigations/poc/inv-004-git-integration/candidate-b-libgit2/run.sh` (PARTIAL; blame script error, but core capabilities observed)
  - `bash investigations/poc/inv-004-git-integration/candidate-c-gitonomy/run.sh` (PARTIAL; API/timezone/empty-file issues; confirms Git CLI wrapper)
- **Result**: **EVIDENCE CAPTURED**. Candidate A provides the most complete and deterministic evidence surface for required Git metadata/diff/rename/merge/blame scenarios.
- **Constraints observed**:
  - Git rename/copy are inferred by similarity, not objective historical facts.
  - Merge diff semantics depend on flags (`-m/-c/--cc`); default diff-tree can hide merge file changes.
  - Gitonomy normalized timestamps to UTC offset in observed output and exposed an empty-file API error; it also depends on system Git.
  - pygit2 required native build deps and had a blame indexing API misuse/error in script.

## Risks / Tradeoffs

- **Git CLI adapter**: process/parsing complexity and command-semantics footguns; mitigated by strict adapter, stable formats, fixtures/tests.
- **libgit2**: binding/runtime compatibility and maintenance risk, especially for PHP backend.
- **Gitonomy**: convenient but wrapper abstraction can hide Git semantics and version/config drift.

## Recommendation

**Provisional recommendation (not approved): Candidate A — Git CLI behind a dedicated infrastructure adapter/port** using pinned Dockerized Git version, explicit machine-readable commands (`--pretty=format`, `--numstat`, `--name-status -z`, `-M`/`-C` with recorded thresholds, explicit merge-diff mode, `--line-porcelain` blame), and normalized application DTOs while preserving raw evidence.

Do not mark ADR-0005 Accepted until maintainer explicitly approves.

## Unresolved Questions

- Final PHP/Symfony process-execution abstraction (Symfony Process) and timeout/cancellation policy.
- Canonical command set for merge commits and rename/copy detection thresholds.
- How to persist raw Git evidence blobs/outputs for audit/replay.
- Shallow/partial clone policy and explicit “incomplete history” marker.
- Whether libgit2 is needed later for performance; requires separate evidence.

## References

- Spec: `specs/001-project-foundation/spec.md`
- Constitution: `.specify/memory/constitution.md`
- Roadmap: `roadmap.md`
- ADR: `docs/adr/0005-git-integration.md` (Proposed)
- PoC: `investigations/poc/inv-004-git-integration/`
