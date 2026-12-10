# INV: background-processing Investigation

- **ID**: INV
- **Area**: background-processing
- **Status**: planned
- **Owner**: Maintainer group (assign individual before investigation starts)
- **Target milestone**: Feature 0 sign-off
- **Decision ADR**: -

## Requirement / Context

Select background-processing capability for CodeGenome per roadmap/Feature 0 constraints. Must not be assumed before documented evaluation + small PoC/spike.

## Candidates

- Candidate A: TBD (to be selected during evidence review; minimum 2 required)
- Candidate B: TBD (to be selected during evidence review)
- Evaluation note: candidates will be documented before PoC; no selection assumed.

## Evaluation Criteria

- Constitution fit (evidence traceability, reproducibility, lineage/AST needs, historical consistency, testability, operational simplicity)
- Domain fit / DDD boundary isolation
- Docker Compose reproducibility / pinned versions
- Integration fit and operational complexity
- Risk/licensing/maturity

## Evidence

- Roadmap/constitution constraints collected (reproducibility, explainability, DDD boundaries, historical consistency).
- Evaluation matrix to be completed during investigation.
- PoC evidence pending candidate selection (see spike section).

## Proof of Concept / Spike

- **Scope**: Minimal spike validating key background processing constraints (Docker Compose run, deterministic command, integration boundary/adapter fit, observability of errors).
- **Commands run**: TBD (to be recorded when spike executed; will include exact bootstrap/run/test commands).
- **Result**: PENDING - spike not executed yet. No technology selected.
- **Constraints observed**: Pending. Must record version pinning, setup complexity, and constitution-fit findings.

## Risks / Tradeoffs

- Premature selection without PoC (mitigated by FR-016/FR-018).
- Tooling/stack lock-in.
- Operational complexity exceeding Feature 0 needs.

## Recommendation

No recommendation yet. Status remains planned/in-progress until documented evaluation + PoC/spike evidence is recorded. ADR must be created/updated only after evidence; maintainer-group approval required before Feature 0 sign-off.

## References

- Spec: `specs/001-project-foundation/spec.md`
- Constitution: `.specify/memory/constitution.md`
- Roadmap: `roadmap.md`
