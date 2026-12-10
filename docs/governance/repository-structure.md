# Repository Structure

**ID**: gov-repo-structure  
**Title**: Repository Structure  
**Status**: Draft  
**Owner**: Maintainer group  
**Path**: `docs/governance/repository-structure.md`

## Layout (foundation)

```text
.
├── README.md                      # Project overview
├── roadmap.md                     # Product vision/roadmap
├── .specify/                      # Spec Kit memory/templates/scripts (constitution tracked)
├── specs/                         # Feature specs/plans/tasks
├── docs/
│   ├── README.md                  # Documentation index (entry point)
│   ├── glossary.md                # Canonical domain terms
│   ├── governance/                # Principles, conventions, workflow, quality gates
│   ├── architecture/              # Architecture boundaries/data flow
│   ├── adr/                       # ADR template/index/records
│   └── runbooks/                  # Bootstrap/local-dev/validation
├── investigations/                # Technology investigation records + spikes
├── scripts/                       # Standard command wrappers (local + CI)
├── .github/workflows/             # CI workflows
└── .env.example                   # Local env template (no secrets)
```

## Rules

- Governance/spec artifacts are separated from future source code.
- No business-feature source modules are created in Feature 0.
- New runtime services/infra require justification and ADR/investigation evidence.
- `docs/README.md` is the single documentation discovery index.
