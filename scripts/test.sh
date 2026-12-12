#!/usr/bin/env bash
set -euo pipefail

echo "[test] No business/runtime test suite configured for Feature 0 foundation baseline."
echo "[test] Running foundation docs/ADR conformance check instead..."
./scripts/check-foundation-docs.sh
