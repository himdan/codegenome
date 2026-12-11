#!/usr/bin/env bash
set -euo pipefail
FIXTURE_DIR="$(cd "$(dirname "$0")/../fixture" && pwd)"
POC_DIR="$(cd "$(dirname "$0")" && pwd)"
OUT_DIR="/tmp/opencode/inv004-c"
mkdir -p "$OUT_DIR"

echo "==PHP/COMPOSER/GIT_VERSIONS=="
docker run --rm php:8.4-cli-alpine sh -lc 'php -v | head -n1'
docker run --rm composer:2.8 --version | tail -n1
docker run --rm alpine/git:2.47.2 --version

echo "==INSTALL_DEPS=="
docker run --rm -v "$POC_DIR":/app -w /app composer:2.8 install --no-interaction --prefer-dist --no-progress --ignore-platform-req=ext-ctype > "$OUT_DIR/composer-install.log" 2>&1
echo "COMPOSER_EXIT:$?"
tail -n 5 "$OUT_DIR/composer-install.log"

echo "==RUN=="
docker run --rm -v "$POC_DIR":/app -v "$FIXTURE_DIR":/fixture:ro -v "$OUT_DIR":/out -w /app php:8.4-cli-alpine sh -eu -c '
set -eu
apk add --no-cache git >/tmp/apk.log 2>&1
git --version
cp /fixture/create-fixture.sh /tmp/create-fixture.sh
chmod +x /tmp/create-fixture.sh
/tmp/create-fixture.sh /tmp/repo >/out/fixture.log
php /app/inspect.php /tmp/repo
' > "$OUT_DIR/run.log" 2>&1 || { echo "RUN_EXIT:$?"; tail -n 120 "$OUT_DIR/run.log"; exit 1; }
echo "RUN_EXIT:0"
tail -n 120 "$OUT_DIR/run.log"
