# Testing Strategy

**Status**: Active
**Owner**: Maintainer group

## Scope

Feature 0 governance plus the Feature 1 backend slice: repository registration
and Git evidence ingestion (`backend/src/Ingestion`). Business metric logic
(LOC/AST/lineage/ownership/KPI/reporting) is out of scope.

## Test levels / checks

| Level | Purpose | Required | Blocking | Applies to |
|---|---|---|---|---|
| Docs/ADR conformance check | Validate required files/fields/links | Yes | Yes | docs/, investigations/, specs/ |
| Script smoke checks | Verify command entry points execute and return actionable output | Yes | Yes | scripts/ |
| Backend unit tests | Pure domain/parsing rules (normalization, redaction, Git output parsing, conflict policy) | Yes | Yes | `backend/tests/Unit` |
| Backend integration tests | PostgreSQL-backed command flows (registration, ingestion, incremental runs, failures, conflict resolution) | Yes | Yes | `backend/tests/Integration` |
| Regression tests | Every confirmed defect fix | Yes | Yes | affected area |

## Conventions

- Tests run in Docker through `scripts/test.sh` and `scripts/verify.sh`; host
  PHP/Composer is not required.
- Backend tooling (ADR-0003): PHPUnit 11 + PHPStan level 8.
- Integration tests use a real PostgreSQL database (`codegenome_test`) and
  truncate ingestion tables between tests; Git fixtures are disposable local
  repositories created by `FixtureGitRepositoryFactory`.
- `phpunit.xml.dist` sets `failOnEmptyTestSuite="true"` so the test gate cannot
  silently pass with no tests.
- Required gates must emit actionable failure messages.

## Ownership

- Maintainer group owns policy.
- Feature owners add/update tests for changed behavior.
