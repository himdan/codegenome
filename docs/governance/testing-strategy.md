# Testing Strategy (Foundation)

**Status**: Draft  
**Owner**: Maintainer group

## Scope

Foundation phase (Feature 0): documentation, decision records, scripts, and CI workflow. No business metric logic is implemented.

## Test levels / checks

| Level | Purpose | Required | Blocking | Applies to |
|---|---|---|---|---|
| Docs/ADR conformance check | Validate required files/fields/links | Yes | Yes | docs/, investigations/, specs/ |
| Script smoke checks | Verify command entry points execute and return actionable output | Yes | Yes | scripts/ |
| Unit tests | Future domain logic (pure rules) | When code exists | Yes | src/domain/* (future) |
| Integration tests | Future boundary flows | When code exists | Yes | ingestion/analysis/lineage etc. |
| Regression tests | Every confirmed defect in metric logic | When applicable | Yes | affected area |

## Conventions

- Tests/checks are runnable locally and in CI via same command wrappers.
- Approved tooling (ADR-0002/0003): backend PHPUnit + PHPStan; frontend Angular test runner (Karma/Jasmine via Angular CLI) + TypeScript `tsc --noEmit` + ESLint + Prettier. Exact commands are registered when the corresponding project scaffold/config is added.
- Required gates must emit actionable failure messages.

## Ownership

- Maintainer group owns policy.
- Feature owners add/update tests/checks for changed behavior.
