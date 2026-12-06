#!/usr/bin/env bash
# Engine-specific / raw SQL may only live in app/Support/Database/.
set -euo pipefail

cd "$(dirname "$0")/.."

matches=$(grep -rnE 'DB::(select|statement|raw|unprepared)|->(selectRaw|whereRaw|orderByRaw)\(' app/ | grep -v '^app/Support/Database/' || true)

if [[ -n "$matches" ]]; then
    echo "Raw SQL outside app/Support/Database/:"
    echo "$matches"
    exit 1
fi

exit 0
