#!/usr/bin/env bash
set -euo pipefail
IMG="python:3.13-alpine"
FIXTURE_DIR="$(cd "$(dirname "$0")/../fixture" && pwd)"
OUT_DIR="/tmp/opencode/inv004-b"
mkdir -p "$OUT_DIR"

echo "==VERSION=="
docker run --rm "$IMG" sh -lc 'python --version && apk add --no-cache libgit2 >/tmp/apk.log 2>&1 && python - <<PY
import subprocess
# show libgit2 package version from apk
print("alpine libgit2 package installed")
PY'

echo "==PYGIT2_INSTALL_AND_TEST=="
docker run --rm -v "$FIXTURE_DIR":/fixture:ro -v "$OUT_DIR":/out "$IMG" sh -eu -c '
set -eu
apk add --no-cache git libgit2 libgit2-dev build-base python3-dev >/tmp/apk.log 2>&1
pip install --no-cache-dir pygit2==1.16.0 >/tmp/pip.log 2>&1
python - <<PY
import pygit2, sys
print("pygit2", pygit2.__version__)
print("libgit2", pygit2.LIBGIT2_VERSION)
PY
cp /fixture/create-fixture.sh /tmp/create-fixture.sh
chmod +x /tmp/create-fixture.sh
/tmp/create-fixture.sh /tmp/repo >/out/fixture.log
python - <<PY
import pygit2, json
repo = pygit2.Repository("/tmp/repo")
# deterministic commit enumeration
commits = list(repo.walk(repo.head.target, pygit2.GIT_SORT_TOPOLOGICAL | pygit2.GIT_SORT_REVERSE))
print("==COMMITS==")
for c in commits:
    print(c.id, [str(p) for p in c.parent_ids], "|", c.message.strip())
# rename/move commit
rename = next(c for c in commits if c.message.strip()=="move readme and rename hello")
prev = repo[rename.parent_ids[0]]
diff = repo.diff(prev, rename)
diff.find_similar(flags=pygit2.GIT_DIFF_FIND_RENAMES)
print("==RENAME_DELTAS==")
for d in diff.deltas:
    print(d.status_char(), d.old_file.path, "->", d.new_file.path, "sim", d.similarity)
# binary/delete commit
bincommit = next(c for c in commits if c.message.strip()=="modify binary and delete notes")
prev = repo[bincommit.parent_ids[0]]
diff2 = repo.diff(prev, bincommit)
print("==BINARY_DELTAS==")
for d in diff2.deltas:
    is_bin = d.is_binary
    print(d.status_char(), d.new_file.path or d.old_file.path, "binary", is_bin)
# merge commit
merge = next(c for c in commits if c.message.strip()=="merge feature/multi")
print("==MERGE==")
print("parents", [str(p) for p in merge.parent_ids])
# blame
print("==BLAME==")
blame = repo.blame("src/hello-renamed.txt")
for i,h in enumerate(blame[:2],1):
    print("hunk",i, h.final_commit_id, h.orig_path)
PY
'
