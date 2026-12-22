#!/usr/bin/env bash
# Definition of done for the website repo (frontend/ = esbuild, craftcms/ = Craft CMS 5).
# Runs every available check and fails if any fail. The agent cannot change this file.
set -uo pipefail
cd "$(dirname "$0")/.."
fail=0
run() { echo "▶ $*"; "$@" || { echo "✖ failed: $*"; fail=1; }; }

if [ -f frontend/package.json ]; then
  ( cd frontend
    [ -d node_modules ] || { echo "ℹ frontend/node_modules missing: run npm ci first"; exit 1; }
    run npm run build --silent
    grep -q '"lint"' package.json && run npm run lint --silent
    grep -q '"test"' package.json && run npm test --silent
    exit $fail ) || fail=1
fi
if [ -f craftcms/composer.json ]; then
  ( cd craftcms
    command -v composer >/dev/null && run composer validate --no-check-publish --quiet
    [ -x vendor/bin/phpstan ] && run vendor/bin/phpstan analyse --no-progress --memory-limit=1G
    [ -x vendor/bin/ecs ] && run vendor/bin/ecs check
    exit $fail ) || fail=1
fi
exit $fail
