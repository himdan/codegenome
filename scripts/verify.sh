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

run_pending() {
  local name="$1"
  echo "[verify] Gate: $name"
  echo "[verify] PENDING: no approved tooling ADR/config selected for '$name' yet."
  echo "[verify] Remediation: complete tooling investigation + ADR, then register command in docs/governance/quality-gates.md and implement this gate."
  return 2
}

case "$gate" in
  docs)
    run_docs
    ;;
  format|lint|typecheck)
    run_pending "$gate"
    ;;
  all)
    run_docs
    echo "[verify] NOTE: format/lint/typecheck gates are pending approved tooling ADRs (see docs/governance/quality-gates.md)."
    ;;
  *)
    echo "[verify] ERROR: unknown gate '$gate' (use: all|format|lint|typecheck|docs)" >&2
    exit 1
    ;;
esac
