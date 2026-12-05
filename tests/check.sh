#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
find . -name '*.php' -not -path './.git/*' -print0 | xargs -0 -n1 php -l
php tests/smoke.php
