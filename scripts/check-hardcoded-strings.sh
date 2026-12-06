#!/usr/bin/env bash
# Fails when a React page or component renders literal English text instead of t('...').
set -euo pipefail

cd "$(dirname "$0")/.."

# Brand names that are the same in every language.
allow='DocFlow'

found=0

scan() {
    local pattern="$1" status=0 matches
    matches=$(grep -rnE --include='*.tsx' --exclude-dir=ui "$pattern" resources/js/pages resources/js/components) || status=$?

    if [ "$status" -gt 1 ]; then
        exit "$status"
    fi

    matches=$(printf '%s\n' "$matches" | grep -vE "(>|\")(${allow})(<|\")" || true)

    if [ -n "$matches" ]; then
        printf '%s\n' "$matches"
        found=1
    fi
}

# JSX text node of 2+ letters on one line: >Some text<
scan '(^|[^=])>[[:space:]]*[A-Za-z][A-Za-z ,.'"'"'!?-]+[[:space:]]*<'
# Text-only lines inside JSX (multi-line text nodes), skipping code-looking lines.
scan '^[[:space:]]+[A-Z][a-z]+([ ,.'"'"'!?-]+[A-Za-z]+)*[.!?]?[[:space:]]*$'
# Literal English attribute values.
scan '(placeholder|title|aria-label|alt|description|label)="[A-Za-z]{2,}'

if [ "$found" -ne 0 ]; then
    echo "Hardcoded UI strings found. Move them to lang/en/app.php and lang/bn/app.php and use t()." >&2
    exit 1
fi
