#!/usr/bin/env bash
# Public copy that Vale cannot read in place, written as Markdown under <dir>, one file per source
# and language. Usage: scripts/quality/export-copy.sh <dir>
set -euo pipefail
cd "$(dirname "$0")/../.."
out="${1:?usage: export-copy.sh <dir>}"
php scripts/quality/export-copy.php "$out"
pages=$(git ls-files 'resources/js/**/pages/**/*.tsx' 'resources/js/**/features/**/*.tsx' 'resources/js/pages/*.tsx' 'resources/js/portal/copy/*.json')
# shellcheck disable=SC2086 # file list split on purpose
node scripts/quality/export-copy-ts.ts "$out" $pages
