#!/usr/bin/env bash
set -euo pipefail

gate="${1:-all}"
if [ "$gate" = "--gate" ]; then
  gate="${2:-all}"
fi

run_docs() {
  echo "[verify] Gate: docs/ADR conformance"
  ./scripts/check-foundation-docs.sh
}

run_pending_scaffold() {
  local name="$1"
  local tooling="$2"
  local adr="$3"
  echo "[verify] Gate: $name"
  echo "[verify] PENDING (no scaffold): tooling approved ($tooling; $adr), but no project manifest/config is scaffolded in this repository yet."
  echo "[verify] Remediation: scaffold the approved project, add the pinned tool/config, then register the exact command in docs/governance/quality-gates.md and scripts/verify.sh."
  return 2
}

case "$gate" in
  docs)
    run_docs
    ;;
  format)
    run_pending_scaffold "format" "PHP-CS-Fixer/PHP_CodeSniffer + Prettier" "ADR-0002, ADR-0003"
    ;;
  lint)
    run_pending_scaffold "lint" "PHPStan + ESLint" "ADR-0002, ADR-0003"
    ;;
  typecheck)
    run_pending_scaffold "typecheck" "PHPStan + TypeScript tsc --noEmit" "ADR-0002, ADR-0003"
    ;;
  all)
    run_docs
    echo "[verify] NOTE: format/lint/typecheck tooling is approved (ADR-0002/0003) but gates are pending project scaffold/config; see docs/governance/quality-gates.md."
    ;;
  *)
    echo "[verify] ERROR: unknown gate '$gate' (use: all|format|lint|typecheck|docs)" >&2
    exit 1
    ;;
esac
