#!/usr/bin/env bash
set -euo pipefail
IMG="python:3.12-alpine3.20"
ROOT="$(cd "$(dirname "$0")/../../../.." && pwd)"
docker run --rm -v "$ROOT":/work -w /work "$IMG" sh -eu -c '
python --version
pip install --disable-pip-version-check --no-cache-dir tree-sitter==0.21.3 tree-sitter-languages==1.10.2 >/tmp/pip.log 2>&1
pip show tree-sitter tree-sitter-languages | grep -E "Name|Version"
python investigations/poc/inv-005-parsing-ast/candidate-a-tree-sitter/run.py
python investigations/poc/inv-005-parsing-ast/candidate-a-tree-sitter/run.py > /tmp/out1.json
python investigations/poc/inv-005-parsing-ast/candidate-a-tree-sitter/run.py > /tmp/out2.json
echo "==DETERMINISM=="
sha256sum /tmp/out1.json /tmp/out2.json
'
