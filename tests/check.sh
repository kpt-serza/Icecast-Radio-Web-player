#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
find public src tests -name '*.php' -print0 | xargs -0 -n1 php -l
php tests/unit.php
node --check public/js/script.js
if grep -Eq "innerHTML|outerHTML|insertAdjacentHTML|document\.write" public/js/script.js; then
  echo "Unsafe HTML sink found" >&2; exit 1
fi
python3 tests/integration.py
