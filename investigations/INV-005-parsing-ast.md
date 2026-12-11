# INV-005: Parsing / AST Capability Investigation

- **ID**: INV-005
- **Area**: parsing-ast
- **Status**: approved
- **Owner**: Mohamed Chehimi (sole maintainer)
- **Target milestone**: Feature 0 sign-off
- **Decision ADR**: ADR-0006 (Accepted)

## Requirement / Context

Select and validate the parsing/AST capability for CodeGenome per roadmap/Feature 0 constraints. CodeGenome needs source-code parsing and AST/entity extraction to support future hybrid LOC+AST measurement, lineage, classification, and evidence-based structural metrics. Feature 0 validates capability only; no parsing/analysis business feature is implemented.

Constraints: evidence traceability (parser/version/config recorded), reproducibility/determinism and version pinning, DDD boundary isolation (adapters behind port; no parser leakage into domain), Docker-only PoC execution (no host toolchain), operational simplicity, and future polyglot roadmap fit.

**Host constraint (confirmed):** no host Node/npm/PHP/Composer required for this PoC. All commands executed via Docker containers.

## Candidates

- **Candidate A (preferred provisional): tree-sitter via Python binding (`tree-sitter` + `tree-sitter-languages`) in Docker** — polyglot parser runtime with deterministic ASTs; suitable as infrastructure adapter producing normalized parse/AST artifacts.
- **Candidate B: nikic/PHP-Parser (PHP)** — mature PHP-native AST parser; strong PHP fit but single-language and coupled to PHP runtime.
- **Candidate C (not PoC’d): ANTLR / language-specific parser matrix** — powerful but higher grammar/runtime maintenance complexity for Feature 0.

## Evaluation Criteria

- Reproducibility/determinism/version pinning (pinned images/packages, deterministic output)
- Polyglot / roadmap fit (LOC+AST across languages)
- DDD boundary fit (adapter contract, no domain coupling)
- Testability / CI operability (containerized, scriptable)
- Operational simplicity / risk (setup, dependencies, maintenance)
- Evidence/explainability support (AST shape inspectable, node extraction, error visibility)

## Comparative Matrix (evidence + assessment)

| Criterion | tree-sitter (A) | nikic/PHP-Parser (B) | ANTLR/language-specific (C) |
|---|---|---|---|
| Docker-only PoC | **Pass.** Pinned `python:3.12-alpine3.20`; pinned pip packages installed in container; parse/extract ran. | **Pass.** Pinned `composer:2.8.6`; pinned `nikic/php-parser:5.4.0`; parse/extract ran. | Not PoC’d. |
| Reproducibility/determinism | **Pass.** Same input produced identical JSON output hash across two runs (`48e916...` == `48e916...`). Package versions recorded. | **Pass.** Same input produced identical JSON output hash across two runs (`61731b...` == `61731b...`). Package version recorded. | Unknown. |
| Polyglot roadmap fit | **Strong.** Parsed Python, PHP, JS fixtures in one runtime; extracted function/class/method names and AST hashes. | **Weak for roadmap.** PHP-only; would require separate parsers per language. | Potentially strong but high integration cost. |
| AST/entity extraction evidence | **Pass.** Root/node counts, S-expression hash/preview, extracted declarations, `has_error=false` for all fixtures. | **Pass (PHP only).** Statement count, dump hash/preview, extracted function/class/method names. | Unknown. |
| DDD boundary fit | Good. Can be wrapped behind parser port; emits normalized artifacts. | Good for PHP adapter; but language-scope mismatch. | Mixed (more moving parts). |
| Operational simplicity | Moderate. Python package wheel includes prebuilt grammars (simple PoC) but package is archived/deprecated upstream (`tree-sitter-languages` warning observed); future pin/upgrade strategy needed. | Simple for PHP-only scope. | Higher complexity. |
| Risk | Deprecation/maintenance risk of `tree-sitter-languages` bundle; API deprecation warning (`Language(path,name)`). Mitigation: pin versions, plan migration to maintained grammar packaging. | Low for PHP; strategic mismatch for polyglot AST. | Grammar/runtime maintenance burden. |

## Evidence

### Environment / host constraint

- Docker-only. No host parser toolchain used.
- Images/digests:
  - `python:3.12-alpine3.20` -> `python@sha256:25849f9599e06dfe4d11b552e06f5ac4cc2ad342054eb81f7877e611f6f87c66`
  - `composer:2.8.6` -> `composer@sha256:685473b4cd31d70bfe71926409f812d5dd9245972d38b659ba35d70f4007808c`
- Pinned packages:
  - Candidate A: `tree-sitter==0.21.3`, `tree-sitter-languages==1.10.2`
  - Candidate B: `nikic/php-parser==5.4.0` (composer.lock generated in-container)

PoC source: `investigations/poc/inv-005-parsing-ast/`.

### Fixture (minimal, deterministic)

Files in `investigations/poc/inv-005-parsing-ast/fixture/`:
- `hello.py` (function + class/method)
- `hello.php` (function + class/method)
- `hello.js` (function + class/method)

### Candidate A: tree-sitter (PoC executed)

Files: `investigations/poc/inv-005-parsing-ast/candidate-a-tree-sitter/run.sh`, `run.py`.

Exact command:
- `bash investigations/poc/inv-005-parsing-ast/candidate-a-tree-sitter/run.sh`

Observed result: **PASS**.
- Python 3.12.10; `tree-sitter 0.21.3`; `tree-sitter-languages 1.10.2`.
- Parsed all 3 fixtures with `has_error=false`.
- Extracted expected symbols:
  - Python: `greet` function, `Greeter` class, `run` method
  - PHP: `greet` function, `Greeter` class, `run` method
  - JavaScript: `greet` function, `Greeter` class, `run` method
- Determinism check: two runs produced identical SHA256 (`48e916e06b9c1c1c00598bdcfac6f3039072b76809f943ecdab9f24f7d551deb`).
- Constraint observed: FutureWarning from `tree-sitter-languages` (`Language(path,name)` deprecated; package ecosystem also known to be archived). Recorded as risk; no impact on observed PoC determinism.

Evidence log: `/tmp/opencode/inv005-a.log`.

### Candidate B: nikic/PHP-Parser (PoC executed)

Files: `investigations/poc/inv-005-parsing-ast/candidate-b-php-parser/run.sh`, `run.php`, `composer.json` (lock generated).

Exact command:
- `bash investigations/poc/inv-005-parsing-ast/candidate-b-php-parser/run.sh`

Observed result: **PASS (PHP-only scope)**.
- Composer 2.8.6 / PHP 8.4.5; `nikic/php-parser` installed.
- Parsed PHP fixture and extracted `greet` function, `Greeter` class, `run` method.
- Determinism check: two runs produced identical SHA256 (`61731b7490272d43558b6cc6fb1568ba767999a6a1ab981e6f54596dec2eac4b`).

Evidence log: `/tmp/opencode/inv005-b.log`.

## Proof of Concept / Spike

- **Scope**: Minimal Docker-only parse+symbol-extraction+determinism spike on small Python/PHP/JS fixtures. No ingestion/analysis business feature.
- **Commands run**:
  - `bash investigations/poc/inv-005-parsing-ast/candidate-a-tree-sitter/run.sh`
  - `bash investigations/poc/inv-005-parsing-ast/candidate-b-php-parser/run.sh`
- **Result**: **EVIDENCE CAPTURED**. Candidate A satisfies polyglot parse+AST extraction+determinism in Docker. Candidate B satisfies PHP-only parse+determinism.
- **Constraints observed**:
  - `tree-sitter-languages` is convenient but carries deprecation/maintenance risk; pin versions and define migration path (maintained grammar build/distribution) before production use.
  - Candidate B is not polyglot; would violate roadmap multi-language direction if selected as sole parser strategy.
  - PoC used tiny fixtures; no performance/grammar-coverage benchmark.

## Risks / Tradeoffs

- **tree-sitter**: grammar/version drift and packaging maintenance risk (especially prebuilt bundle); mitigated by pinned versions, adapter boundary, and follow-up migration to maintained grammar packaging.
- **nikic/PHP-Parser**: excellent PHP depth but single-language; would multiply parser stacks.
- **ANTLR/custom matrix**: flexible but heavy for Feature 0.

## Recommendation

**Approved selection: Candidate A — tree-sitter as the initial polyglot parsing/AST engine behind a language-aware parser adapter/port**. Approved by Mohamed Chehimi (sole maintainer; recorded consensus), 2026-12-11.

Rationale: meets Docker-only reproducibility/determinism, supports required polyglot direction (Python/PHP/JS evidence), exposes inspectable AST and symbol extraction, and fits DDD adapter isolation. nikic/PHP-Parser may remain a PHP-specific fallback/secondary adapter only if later evidence shows gaps.

## Unresolved Questions

- Approved production packaging for tree-sitter grammars (replace deprecated `tree-sitter-languages` bundle with maintained pinned grammar artifacts).
- Canonical normalized AST/entity schema and evidence payload format.
- Parser error handling policy (partial AST vs hard fail) and per-language grammar/version registry.
- Performance/memory limits for large files/repos (separate investigation/benchmark).
- Whether PHP-native parser is needed as supplemental adapter for PHP-specific fidelity.

## References

- Spec: `specs/001-project-foundation/spec.md`
- Constitution: `.specify/memory/constitution.md`
- Roadmap: `roadmap.md`
- ADR: `docs/adr/0006-parsing-ast-strategy.md` (Accepted)
- PoC: `investigations/poc/inv-005-parsing-ast/`
