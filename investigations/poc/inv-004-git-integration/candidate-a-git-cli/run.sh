#!/usr/bin/env bash
set -euo pipefail
IMG="alpine/git:2.47.2"
FIXTURE_DIR="$(cd "$(dirname "$0")/../fixture" && pwd)"
OUT_DIR="/tmp/opencode/inv004-a"
mkdir -p "$OUT_DIR"

echo "==VERSION=="
docker run --rm "$IMG" --version

echo "==CREATE_FIXTURE_AND_TEST=="
docker run --rm --entrypoint sh -v "$FIXTURE_DIR":/fixture:ro -v "$OUT_DIR":/out "$IMG" -eu -c '
set -eu
cp /fixture/create-fixture.sh /tmp/create-fixture.sh
chmod +x /tmp/create-fixture.sh
/tmp/create-fixture.sh /tmp/repo >/out/fixture.log
cd /tmp/repo

echo "==LOG_FORMAT=="
# deterministic machine-readable log (NUL-delimited fields per record separated by newline record marker)
git --no-pager log --all --reverse --date=iso-strict --pretty=format:"%H%x00%P%x00%an%x00%ae%x00%ad%x00%cn%x00%ce%x00%cd%x00%s%x00%b%x1e" > /out/log.txt

printf "\n==COMMITS==\n"
git --no-pager log --all --reverse --pretty=format:"%H %P | %s" 

printf "\n==SHOW_RENAME_COMMIT==\n"
# find commit by subject
RENAME=$(git log --all --grep="move readme and rename hello" --format=%H | head -n1)
echo "RENAME_COMMIT=$RENAME"
git --no-pager show --name-status -M --find-renames=50 --format="commit:%H%nparents:%P" "$RENAME"

echo "==NUMSTAT_RENAME=="
git --no-pager diff-tree --no-commit-id --numstat -M --find-renames=50 -r "$RENAME"

echo "==DIFF_TREE_NUL=="
git --no-pager diff-tree --no-commit-id --name-status -z -M --find-renames=50 -r "$RENAME" | sed "s/\x0/|/g"; echo

echo "==BINARY_AND_DELETE_COMMIT=="
BIN=$(git log --all --grep="modify binary and delete notes" --format=%H | head -n1)
echo "BIN_COMMIT=$BIN"
git --no-pager show --numstat --name-status --format="commit:%H%nparents:%P" "$BIN"

echo "==MERGE_COMMIT=="
MERGE=$(git log --all --grep="merge feature/multi" --format=%H | head -n1)
echo "MERGE_COMMIT=$MERGE"
git --no-pager log --no-walk --pretty=format:"%H%x00%P%x00%s" "$MERGE"; echo
echo "--diff-tree default (no -m) may be empty for merge--"
git --no-pager diff-tree --no-commit-id --name-status -r "$MERGE" || true
echo "--diff-tree -m shows per-parent--"
git --no-pager diff-tree --no-commit-id --name-status -m -r "$MERGE" || true

echo "==BLAME=="
# blame on final renamed file (exists in HEAD)
git --no-pager blame --line-porcelain -L1,5 HEAD -- src/hello-renamed.txt | sed -n "1,40p"

echo "==EMPTY_FILE_CHECK=="
git --no-pager ls-tree -r HEAD -- empty.txt

echo "==DETERMINISM=="
git --no-pager log --all --reverse --date=iso-strict --pretty=format:"%H%x00%P%x00%ad%x00%cd%x00%s" > /out/norm1.txt
git --no-pager log --all --reverse --date=iso-strict --pretty=format:"%H%x00%P%x00%ad%x00%cd%x00%s" > /out/norm2.txt
sha256sum /out/norm1.txt /out/norm2.txt
'

echo "==NORMALIZED_HASH_COMPARE=="
sha256sum "$OUT_DIR/norm1.txt" "$OUT_DIR/norm2.txt"
