#!/usr/bin/env bash
# Comment policy (standard 06, section 6.2) over the tracked files under the given paths; one fingerprint
# "file|comments|reason" per breach. Usage: scripts/quality/comments.sh <path>...
set -euo pipefail
cd "$(dirname "$0")/../.."
files=$(git ls-files -- "$@" | grep -vE '(^|/)(vendor|node_modules|public/build)/|\.min\.|^scripts/quality/tools/' || true)
ts_files=$(grep -E '\.(ts|tsx|mjs|cjs|js)$' <<< "$files" || true)
other=$(grep -vE '\.(ts|tsx|mjs|cjs|js)$' <<< "$files" || true)
if [[ -n $other ]]; then
    # shellcheck disable=SC2086 # file list split on purpose
    php scripts/quality/comments.php $other
fi
if [[ -n $ts_files ]]; then
    # shellcheck disable=SC2086 # file list split on purpose
    node scripts/quality/comments-ts.ts $ts_files | php scripts/quality/comments.php --blocks
fi
