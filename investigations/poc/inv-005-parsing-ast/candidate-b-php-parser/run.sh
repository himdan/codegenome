#!/usr/bin/env bash
set -euo pipefail
IMG="composer:2.8.6"
ROOT="$(cd "$(dirname "$0")/../../../.." && pwd)"
docker run --rm -v "$ROOT":/work -w /work/investigations/poc/inv-005-parsing-ast/candidate-b-php-parser "$IMG" sh -eu -c '
composer --version
composer install --no-interaction --prefer-dist --no-dev >/tmp/composer.log 2>&1
php -v | head -n 1
php -r "require \"vendor/autoload.php\"; echo \"nikic/php-parser installed\\n\";"
php run.php
php run.php > /tmp/out1.json
php run.php > /tmp/out2.json
echo "==DETERMINISM=="
sha256sum /tmp/out1.json /tmp/out2.json
'
