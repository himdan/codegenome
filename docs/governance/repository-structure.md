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
├── compose.yaml                   # Root Docker Compose entrypoint (when justified)
├── .env.example                   # Local env template (no secrets)
└── backend/                       # Symfony/PHP backend application (when scaffolded)
    ├── src/
    ├── tests/
    ├── config/
    ├── migrations/
    ├── bin/
    ├── public/
    ├── docker/
    └── composer.json
```

## Rules

- Governance/spec artifacts are separated from application source code.
- The backend Symfony application lives under `backend/`; do not place backend runtime code at repository root.
- Future frontend (per ADR-0002) should live under `frontend/` as a sibling to `backend/`.
- New runtime services/infra require justification and ADR/investigation evidence.
- `docs/README.md` is the single documentation discovery index.
