#!/usr/bin/env bash
# Runs everything that must pass before a merge: backend tests, frontend tests, production build.
set -euo pipefail

echo "== PHPUnit =="
php vendor/bin/phpunit

echo "== Vitest =="
npm run test

echo "== Build =="
npm run build

echo "All checks passed."
