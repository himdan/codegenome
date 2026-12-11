#!/usr/bin/env sh
set -eu

TARGET="${1:-/tmp/fixture-repo}"
rm -rf "$TARGET"
mkdir -p "$TARGET"
cd "$TARGET"

git init >/dev/null
git config user.name "Fixture Bot"
git config user.email "fixture@example.com"
# Disable signing/hook surprises for reproducibility
git config commit.gpgsign false
git config advice.detachedHead false

export GIT_AUTHOR_NAME="Alice Author"
export GIT_AUTHOR_EMAIL="alice@example.com"
export GIT_COMMITTER_NAME="Alice Author"
export GIT_COMMITTER_EMAIL="alice@example.com"
export GIT_AUTHOR_DATE="2026-12-01T10:00:00+01:00"
export GIT_COMMITTER_DATE="2026-12-01T10:00:00+01:00"

mkdir -p src docs assets
cat > README.md <<'EOF'
# Fixture
initial
EOF
cat > src/hello.txt <<'EOF'
hello world
line2
line3
EOF
: > empty.txt
git add README.md src/hello.txt empty.txt
git commit -m "initial commit" >/dev/null

# commit 2: modification, author/committer distinction
export GIT_AUTHOR_NAME="Bob Author"
export GIT_AUTHOR_EMAIL="bob@example.com"
export GIT_COMMITTER_NAME="CI Committer"
export GIT_COMMITTER_EMAIL="ci@example.com"
export GIT_AUTHOR_DATE="2026-12-02T09:00:00-05:00"
export GIT_COMMITTER_DATE="2026-12-02T10:30:00-05:00"
cat > src/hello.txt <<'EOF'
hello world
line2 changed
line3
line4
EOF
git add src/hello.txt
git commit -m "modify hello" >/dev/null

# branch commit for merge
git branch feature/multi
git checkout -q feature/multi
export GIT_AUTHOR_NAME="Alice Author"
export GIT_AUTHOR_EMAIL="alice@example.com"
export GIT_COMMITTER_NAME="Alice Author"
export GIT_COMMITTER_EMAIL="alice@example.com"
export GIT_AUTHOR_DATE="2026-12-03T12:00:00+00:00"
export GIT_COMMITTER_DATE="2026-12-03T12:00:00+00:00"
cat > docs/notes.txt <<'EOF'
temporary notes
EOF
# binary file addition
printf '\x00\x01\x02\x03\x04binary' > assets/logo.bin
git add docs/notes.txt assets/logo.bin
git commit -m "add notes and binary" >/dev/null

# back to main/master
git checkout -q -
export GIT_AUTHOR_NAME="Carol Author"
export GIT_AUTHOR_EMAIL="carol@example.com"
export GIT_COMMITTER_NAME="Carol Author"
export GIT_COMMITTER_EMAIL="carol@example.com"
export GIT_AUTHOR_DATE="2026-12-03T13:00:00+00:00"
export GIT_COMMITTER_DATE="2026-12-03T13:00:00+00:00"
mkdir -p docs
mv README.md docs/README.md
# rename with substantial similarity
mv src/hello.txt src/hello-renamed.txt
printf '\nline5\n' >> src/hello-renamed.txt
git add -A
git commit -m "move readme and rename hello" >/dev/null

# merge commit (multiple parents)
export GIT_AUTHOR_NAME="Merge Bot"
export GIT_AUTHOR_EMAIL="merge@example.com"
export GIT_COMMITTER_NAME="Merge Bot"
export GIT_COMMITTER_EMAIL="merge@example.com"
export GIT_AUTHOR_DATE="2026-12-04T08:00:00+00:00"
export GIT_COMMITTER_DATE="2026-12-04T08:05:00+00:00"
git merge --no-ff -m "merge feature/multi" feature/multi >/dev/null

# post-merge binary modification and deletion
export GIT_AUTHOR_NAME="Alice Author"
export GIT_AUTHOR_EMAIL="alice@example.com"
export GIT_COMMITTER_NAME="Alice Author"
export GIT_COMMITTER_EMAIL="alice@example.com"
export GIT_AUTHOR_DATE="2026-12-05T10:00:00+02:00"
export GIT_COMMITTER_DATE="2026-12-05T10:00:00+02:00"
printf '\x00\x01\x02\x03\x04binary-v2' > assets/logo.bin
git rm -q docs/notes.txt
git add assets/logo.bin
git commit -m "modify binary and delete notes" >/dev/null

# print summary
echo "FIXTURE_READY $(git rev-parse --is-inside-work-tree)"
git --no-pager log --graph --all --date=iso-strict --pretty=format:'%H|%P|%an|%ae|%ad|%cn|%ce|%cd|%s'
echo
