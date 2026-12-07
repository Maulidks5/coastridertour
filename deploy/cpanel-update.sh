#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")/.."

if [[ "$(git branch --show-current)" != "main" ]]; then
    printf 'The production checkout must be on main.\n' >&2
    exit 1
fi

if [[ -n "$(git status --porcelain)" ]]; then
    printf 'The production checkout has local changes. Review git status before updating.\n' >&2
    exit 1
fi

git pull --ff-only origin main
bash deploy/cpanel-deploy.sh
