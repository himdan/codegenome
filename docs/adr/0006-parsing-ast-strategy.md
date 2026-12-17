# ADR-0006: Parsing and AST Extraction Strategy

- **ID**: ADR-0006
- **Title**: Parsing and AST Extraction Strategy
- **Status**: Accepted
- **Date**: 2026-12-11
- **Deciders**: Mohamed Chehimi (sole maintainer; recorded consensus, 2026-12-11)

## Context

CodeGenome needs a source-code parsing/AST capability to support future hybrid LOC+AST measurement, structural analysis, lineage, and explainable metrics. Feature 0 validates capability only (no parsing/analysis business feature). Constraints: Docker-only reproducibility, pinned versions, deterministic evidence, DDD boundary isolation (no parser leakage into domain), and roadmap polyglot fit.

INV-005 ran Docker-only PoCs on deterministic Python/PHP/JS fixtures:
- Candidate A: tree-sitter via Python bindings (`tree-sitter==0.21.3`, `tree-sitter-languages==1.10.2`) on `python:3.12-alpine3.20` — parsed all 3 languages, extracted symbols, deterministic output hash.
- Candidate B: nikic/PHP-Parser `5.4.0` on `composer:2.8.6` — parsed PHP fixture, extracted symbols, deterministic output hash; PHP-only.

## Decision

**Accepted:** Adopt **tree-sitter as the initial polyglot parsing/AST engine behind a language-aware parser adapter/port**.

The adapter will expose application-level parse/extract operations and return normalized parser-agnostic DTOs/evidence records (language, grammar/parser version, source ref, AST representation/hash, extracted symbols, parse errors). Raw parser outputs/hashes needed for audit/replay must be preservable. Domain logic must not depend on tree-sitter node types/APIs or Python runtime details.

## Alternatives Considered

- **nikic/PHP-Parser (PHP-only):** strong PHP-native parser with deterministic PoC, but cannot satisfy CodeGenome polyglot roadmap as the sole strategy.
- **ANTLR / language-specific parser matrix:** potentially powerful, but higher grammar/runtime integration and maintenance complexity for Feature 0.
- **Additional candidates:** none PoC’d.

## Consequences

### Positive
- Polyglot capability demonstrated (Python/PHP/JS) in a single Docker-only PoC runtime.
- Deterministic parse outputs observed for identical inputs.
- Inspectable AST/symbol extraction supports evidence-oriented metrics and future lineage work.
- Adapter boundary preserves DDD isolation and future parser substitution.

### Negative / Tradeoffs
- `tree-sitter-languages` bundle used in PoC is deprecated/maintenance-risk; production grammar packaging must be replaced with maintained pinned artifacts.
- Tree-sitter API deprecation warning observed (`Language(path,name)`); binding/API versions must be managed explicitly.
- PoC did not benchmark performance, memory, or grammar coverage on large real repositories.

### Follow-up
- Define maintained pinned grammar packaging/distribution strategy (no deprecated bundle for production).
- Define normalized AST/entity evidence schema and parser error policy.
- Add language/grammar version registry and deterministic conformance fixtures per supported language.
- Benchmark parse throughput/memory on representative repositories before production ingestion.
- Approved by Mohamed Chehimi (sole maintainer; recorded consensus), 2026-12-11.
- Resolved for Feature 2 by [ADR-0009](0009-analysis-profile-versioning.md): pinned grammar wheels, pinned parser runtime, JSONL batch port, and profile fingerprinting with explicit re-analysis. The benchmark follow-up remains open.

## References

- Investigation: `investigations/INV-005-parsing-ast.md`
- PoC: `investigations/poc/inv-005-parsing-ast/`
- Spec: `specs/001-project-foundation/spec.md`
- Constitution: `.specify/memory/constitution.md`
- Roadmap: `roadmap.md`

## Supersession

- **Supersedes**: -
- **Superseded by**: -
