#!/usr/bin/env bash
set -euo pipefail

fail=0
ok() { echo "[docs-check] OK: $1"; }
bad() { echo "[docs-check] ERROR: $1" >&2; fail=1; }

echo "[docs-check] Checking required foundation artifacts..."

req_files=(
  "docs/README.md"
  "docs/glossary.md"
  "docs/architecture/README.md"
  "docs/adr/README.md"
  "docs/adr/0000-template.md"
  "docs/governance/README.md"
  "docs/governance/development-principles.md"
  "docs/governance/documentation-conventions.md"
  "docs/governance/development-workflow.md"
  "docs/governance/quality-gates.md"
  "docs/governance/testing-strategy.md"
  "docs/governance/ci-quality-gates.md"
  "docs/governance/repository-structure.md"
  "docs/governance/decision-records.md"
  "docs/governance/feature-0-signoff.md"
  "docs/runbooks/bootstrap.md"
  "docs/runbooks/local-development.md"
  "docs/runbooks/validation.md"
  "investigations/README.md"
  "investigations/TEMPLATE.md"
)
for f in "${req_files[@]}"; do
  if [ -f "$f" ]; then ok "exists $f"; else bad "missing required file: $f"; fi
done

# required investigation records
for f in investigations/INV-001-backend.md investigations/INV-002-frontend.md investigations/INV-003-database.md investigations/INV-004-git-integration.md investigations/INV-005-parsing-ast.md investigations/INV-006-background-processing.md investigations/INV-007-infrastructure.md; do
  if [ -f "$f" ]; then ok "exists $f"; else bad "missing investigation record: $f"; fi
done

# index links (basic)
for link in "glossary.md" "architecture/README.md" "adr/README.md" "governance/README.md" "runbooks/" "../investigations/"; do
  if grep -Fq -- "$link" docs/README.md; then ok "docs index links $link"; else bad "docs/README.md missing link to $link"; fi
done

# ADR required fields in template
for field in "**Status**" "**Date**" "## Context" "## Decision" "## Alternatives Considered" "## Consequences" "## References" "## Supersession"; do
  if grep -Fq -- "$field" docs/adr/0000-template.md; then ok "ADR template has $field"; else bad "ADR template missing $field"; fi
done

# check each non-template ADR has required fields
shopt -s nullglob
for adr in docs/adr/[0-9][0-9][0-9][0-9]-*.md; do
  [ "$(basename "$adr")" = "0000-template.md" ] && continue
  for field in "- **ID**:" "- **Status**:" "- **Date**:" "- **Deciders**:" "## Context" "## Decision" "## Alternatives Considered" "## Consequences" "## References"; do
    if grep -Fq -- "$field" "$adr"; then :; else bad "$adr missing field \"$field\""; fi
  done
  ok "ADR fields present: $adr"
done

# investigation completeness
for inv in investigations/INV-*.md; do
  for field in "- **ID**:" "- **Area**:" "- **Status**:" "- **Owner**:" "- **Target milestone**:" "## Evaluation Criteria" "## Proof of Concept / Spike" "## Risks / Tradeoffs" "## Recommendation"; do
    if grep -Fq -- "$field" "$inv"; then :; else bad "$inv missing field \"$field\""; fi
  done
  ok "investigation fields present: $inv"
done

if [ "$fail" -ne 0 ]; then
  echo "[docs-check] FAILED. Fix missing files/fields/links above." >&2
  exit 1
fi
echo "[docs-check] PASSED."
