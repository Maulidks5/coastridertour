#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")/.."

if [[ $# -ne 1 || -z "${1//[[:space:]]/}" ]]; then
    printf 'Usage: bash scripts/git-push-update.sh "Commit message"\n' >&2
    exit 1
fi

if [[ "$(git branch --show-current)" != "main" ]]; then
    printf 'Switch to main before publishing a production update.\n' >&2
    exit 1
fi

npm ci
node_modules/.bin/tsc --noEmit
npm run build

git add -A
if ! git diff --cached --quiet; then
    git diff --cached --stat
    git commit -m "$1"
fi

git push origin main
