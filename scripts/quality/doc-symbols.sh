#!/usr/bin/env bash
# Names in the docs that do not exist (standard 06, gate Q11), skipping the historical records that cite
# retired names on purpose. Prints "doc|doc-symbols|symbol" per missing name.
set -euo pipefail
cd "$(dirname "$0")/../.."
commands=$(mktemp)
trap 'rm -f "$commands"' EXIT
php artisan list --raw 2>/dev/null | awk '{print $1}' > "$commands"
docs=$(git ls-files 'docs/*.md' 'docs/**/*.md' 'README.md' '*/README.md' \
    | grep -vE '^docs/(decisions\.md|changelog/|runbooks/evidencia/|quality/actas/|internal/audit/)' || true)
# shellcheck disable=SC2086 # file list split on purpose
php scripts/quality/doc-symbols.php "$commands" $docs
