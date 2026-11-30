#!/usr/bin/env bash
# The quality gates Q1 to Q6 and Q8 to Q12 of the private tree. Exit 0 when every gate passes and 1
# when one fails. Exit 2 when a tool is missing, off its pinned version or crashes, or the call is
# wrong. Modes, baselines and what to do on a failure: docs/runbooks/calidad.md.
set -uo pipefail

root="$(cd "$(dirname "$0")/../.." && pwd)"
cd "$root"
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT

usage="usage: gate.sh [--diff <base> | --lower-baselines | --init-baselines]  (--public <dir> arrives in E4 B19)"
mode=full
base=""
case "${1:-}" in
    "") ;;
    --diff) mode=diff; base="${2:-}"; [[ -n $base ]] || { echo "$usage" >&2; exit 2; } ;;
    --lower-baselines) mode=lower ;;
    --init-baselines) mode=init ;;
    --public) echo "--public is not available until E4 B19, which materializes the open tree" >&2; exit 2 ;;
    *) echo "$usage" >&2; exit 2 ;;
esac

# shellcheck source=scripts/quality/gates.sh
source "$root/scripts/quality/gates.sh"

versions="$work/versions.txt"
require_version() {
    local name=$1 want=$2 got=$3
    if ! grep -qE "(^|[^0-9.])${want//./\\.}([^0-9.]|$)" <<< "$got"; then
        echo "$name: version $want required, found '${got:-missing}'" >&2
        exit 2
    fi
    echo "$name $want" >> "$versions"
}
composer_version() { composer show "$@" 2> /dev/null | grep -m1 '^versions'; }
npm_version() { node -p "require('./node_modules/$1/package.json').version" 2> /dev/null; }

require_version phpstan 2.2.16 "$(vendor/bin/phpstan --version 2> /dev/null)"
require_version pint 1.32.1 "$(vendor/bin/pint --version 2> /dev/null)"
require_version phpcs 4.0.4 "$(vendor/bin/phpcs --version 2> /dev/null)"
require_version rector 2.6.7 "$(vendor/bin/rector --version 2> /dev/null)"
require_version deptrac 4.7.2 "$(composer_version deptrac/deptrac)"
require_version infection 0.35.5 "$(composer_version infection/infection)"
require_version composer-dependency-analyser 1.8.4 "$(composer_version shipmonk/composer-dependency-analyser)"
require_version class-leak 2.2.4 "$(composer_version --working-dir=scripts/quality/tools/class-leak tomasvotruba/class-leak)"
require_version typescript 6.0.3 "$(npm_version typescript)"
require_version eslint 9.39.5 "$(npm_version eslint)"
require_version prettier 3.9.9 "$(npm_version prettier)"
require_version knip 6.38.0 "$(npm_version knip)"
require_version dependency-cruiser 18.4.0 "$(npm_version dependency-cruiser)"
require_version jscpd 5.3.3 "$(npm_version jscpd)"
require_version markdownlint-cli2 0.23.3 "$(npm_version markdownlint-cli2)"
require_version cspell 10.3.6 "$(npm_version cspell)"
require_version license-checker-rseidelsohn 5.0.1 "$(npm_version license-checker-rseidelsohn)"
require_version openapi-generator-cli 2.41.0 "$(npm_version @openapitools/openapi-generator-cli)"
require_version vale 3.23.0 "$("$bin/vale" --version 2> /dev/null)"
require_version gitleaks 8.30.1 "$("$bin/gitleaks" version 2> /dev/null)"
require_version trufflehog 3.97.9 "$("$bin/trufflehog" --version 2>&1)"
require_version osv-scanner 2.6.0 "$("$bin/osv-scanner" --version 2> /dev/null)"
require_version oasdiff 1.33.0 "$("$bin/oasdiff" --version 2> /dev/null)"

if [[ $mode == init ]]; then
    if [[ -e .github/quality-baseline.json || -e phpstan-baseline.php ]]; then
        echo "baselines exist and only go down; use --lower-baselines" >&2
        exit 2
    fi
    echo '<?php return [];' > phpstan-baseline.php
    vendor/bin/phpstan analyse -c phpstan.neon.dist --memory-limit=4G --no-progress --generate-baseline=phpstan-baseline.php --allow-empty-baseline > "$work/phpstan-init.txt" 2>&1 || { cat "$work/phpstan-init.txt" >&2; exit 2; }
    php scripts/quality/phpstan-baseline.php normalize phpstan-baseline.php
    echo "  phpstan baseline created with $(php scripts/quality/phpstan-baseline.php total phpstan-baseline.php) error(s)"
fi

touched="$work/touched.txt"
: > "$touched"
if [[ $mode == diff ]]; then
    git rev-parse --verify -q "$base^{commit}" > /dev/null || { echo "unknown base: $base" >&2; exit 2; }
    { git diff --name-only --diff-filter=ACMR --merge-base "$base"; git ls-files --others --exclude-standard; } | sort -u > "$touched"
    echo "gate --diff $base: $(wc -l < "$touched" | tr -d ' ') file(s) touched"
fi

# The exact tree under test, committed or not: a tree hash of the working copy.
tree=$(GIT_INDEX_FILE="$work/index" bash -c 'git read-tree HEAD && git add -A && git write-tree')
dirty=$(git status --porcelain | wc -l | tr -d ' ')

for check in "${ALL_GATES[@]}"; do
    "$check"
done

# --lower-baselines writes only when every gate passed, so a crash can never empty a baseline.
if [[ $mode == lower && $failed == 0 ]]; then
    while read -r key; do
        "${ratchet[@]}" lower "$key" < "$work/$key.fp" 2>&1 | tee -a "$work/report.txt" || failed=1
    done < "$work/lower.keys"
    echo "  phpstan baseline $(php scripts/quality/phpstan-baseline.php total phpstan-baseline.php) -> $(php scripts/quality/phpstan-baseline.php total phpstan-baseline.candidate.php)" | tee -a "$work/report.txt"
    mv phpstan-baseline.candidate.php phpstan-baseline.php
elif [[ $mode == lower ]]; then
    rm -f phpstan-baseline.candidate.php
    echo "baselines not rewritten: a gate failed" | tee -a "$work/report.txt"
fi

result=$([[ $broken == 1 ]] && echo 2 || echo "$failed")
evidence="docs/runbooks/evidencia/calidad/$(date +%F-%H%M%S)-$(git rev-parse --short=8 HEAD)-$mode.txt"
mkdir -p "$(dirname "$evidence")"
{
    echo "fecha: $(date -Iseconds)"
    echo "head: $(git rev-parse HEAD)"
    echo "árbol probado: $tree ($dirty archivo(s) sin commitear)"
    echo "modo: $mode${base:+ $base}"
    echo "línea base: $(shasum -a 256 .github/quality-baseline.json | cut -c1-16) quality-baseline.json, $(shasum -a 256 phpstan-baseline.php | cut -c1-16) phpstan-baseline.php"
    echo "herramientas: $(tr '\n' ',' < "$versions" | sed 's/,$//; s/,/, /g')"
    if [[ $mode == diff ]]; then
        echo "archivos tocados ($(wc -l < "$touched" | tr -d ' ')):"
        sed 's/^/  /' "$touched"
    fi
    echo
    cat "$work/report.txt"
    echo
    echo "resultado: $result"
} > "$evidence"
echo
echo "gate: $([[ $result == 0 ]] && echo 'every gate passes' || echo 'a gate failed'); evidence in $evidence"
exit "$result"
