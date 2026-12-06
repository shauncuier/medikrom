#!/usr/bin/env bash
# Raw SQL and tenant-scope escape hatches may only live in the allow-listed paths below.
# Usage: check-raw-sql.sh [dir]   (default: app/; a dir is for the script's own self-test)
set -euo pipefail

cd "$(dirname "$0")/.."

target="${1:-app/}"
target="${target%/}/"

pattern='DB::(select|selectOne|statement|raw|unprepared|table|insert|update|delete|scalar|affectingStatement)\('
pattern+='|->(selectRaw|whereRaw|orWhereRaw|orderByRaw|havingRaw|orHavingRaw|groupByRaw|toBase|getQuery)\('

# app/Support/Database/: the one home for engine-specific SQL.
# TenantBuilder.php: confines writes itself, so it must reach the base query builder.
allowed="^(${target}Support/Database/|${target}Domain/Tenancy/TenantBuilder\.php:)"

status=0
matches=$(grep -rnE "$pattern" "$target") || status=$?

# grep: 0 = matches, 1 = none, anything else = it failed.
if [[ $status -gt 1 ]]; then
    echo "check-raw-sql: grep failed with exit $status" >&2
    exit "$status"
fi

violations=$(printf '%s\n' "$matches" | grep -vE "$allowed" | grep -v '^$' || true)

if [[ -n "$violations" ]]; then
    echo "Raw SQL or tenant-scope bypass outside the allow-list:"
    echo "$violations"
    exit 1
fi

exit 0
