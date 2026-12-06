#!/usr/bin/env bash
# Raw SQL and tenant-scope escape hatches may only live in the allow-listed paths below.
# Usage: check-raw-sql.sh [dir]   (default: app/; a dir is for the script's own self-test)
set -euo pipefail

cd "$(dirname "$0")/.."

target="${1:-app/}"
target="${target%/}/"

pattern='DB::(select|selectOne|statement|raw|unprepared|table|insert|update|delete|scalar|affectingStatement|query)\('
pattern+='|->(selectRaw|whereRaw|orWhereRaw|orderByRaw|havingRaw|orHavingRaw|groupByRaw|fromRaw|toBase|getQuery)\('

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

# DB::connection(...)->table(...) often spans lines, which grep cannot see. perl -0 slurps each file
# so the chain can break across lines; the match is reported on the line of `DB::connection`.
export CONNECTION_CHAIN='DB::connection\((?:[^()]|\((?:[^()]|\([^()]*\))*\))*\)\s*->\s*(?:table|select|statement|insert|update|delete|unprepared|selectOne|scalar)\('
# find -exec ... + never runs perl without files, so perl cannot fall back to reading stdin.
# perl's stderr goes to its own file: warnings are surfaced but never counted as findings.
perl_errors=$(mktemp)
trap 'rm -f "$perl_errors"' EXIT
chains=$(find "$target" -type f -name '*.php' -exec perl -0ne '
    while (/$ENV{CONNECTION_CHAIN}/g) {
        my $line = substr($_, 0, $-[0]) =~ tr/\n// + 1;
        my $text = (split /\n/, substr($_, $-[0]))[0];
        print "$ARGV:$line:$text\n";
    }
    close ARGV if eof;
' {} + 2>"$perl_errors") || { echo "check-raw-sql: perl failed: $(cat "$perl_errors")" >&2; exit 2; }
if [[ -s "$perl_errors" ]]; then
    cat "$perl_errors" >&2
fi

violations=$(printf '%s\n%s\n' "$matches" "$chains" | grep -vE "$allowed" | grep -v '^$' || true)

if [[ -n "$violations" ]]; then
    echo "Raw SQL or tenant-scope bypass outside the allow-list:"
    echo "$violations"
    exit 1
fi

exit 0
