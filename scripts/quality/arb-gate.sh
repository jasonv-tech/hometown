#!/usr/bin/env bash
# Vale and CSpell over the app's ARB strings (standard 06, gate Q10), run before every app release until
# E4 B5 gives the app its own gates. Exit 0 when clean, 1 when a finding is above the baseline, 2 on a
# tool error or a bad call. Usage: scripts/quality/arb-gate.sh <app-arb-dir> [--init | --lower]
set -uo pipefail
root="$(cd "$(dirname "$0")/../.." && pwd)"
cd "$root"
arb="${1:-}"
case "${2:-}" in
    "") command=check ;;
    --init) command=init ;;
    --lower) command=lower ;;
    *) echo "usage: arb-gate.sh <app-arb-dir> [--init | --lower]" >&2; exit 2 ;;
esac
[[ -d $arb ]] || { echo "usage: arb-gate.sh <app-arb-dir> [--init | --lower]" >&2; exit 2; }
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT

php scripts/quality/export-copy.php "$work/all" "$arb" || exit 2
mkdir -p "$work/copy"
mv "$work"/all/app__*.arb.*.md "$work/copy/"

status=0
code=0
(cd "$work" && "$root/scripts/quality/tools/bin/vale" --config "$root/.vale.ini" --minAlertLevel=error --output JSON copy) > "$work/vale.json" 2> "$work/vale.err" || code=$?
[[ $code -le 1 ]] || { cat "$work/vale.err" >&2; exit 2; }
php scripts/quality/fingerprints.php vale < "$work/vale.json" > "$work/vale.fp" || exit 2
php scripts/quality/baseline.php "$command" vale-arb < "$work/vale.fp" || status=$?

code=0
(cd "$work" && npx --prefix "$root" --no-install cspell --config "$root/cspell.json" --no-progress --no-summary "copy/**/*.md") > "$work/cspell.txt" 2> "$work/cspell.err" || code=$?
[[ $code -le 1 ]] || { cat "$work/cspell.err" >&2; exit 2; }
sed -nE 's/^copy\/([^:]+)\.(en|es)\.md:[0-9:]+ - Unknown word \((.*)\).*/\1|cspell|\3/p' "$work/cspell.txt" | sed 's#__#/#g' > "$work/cspell.fp"
spelling=0
php scripts/quality/baseline.php "$command" cspell-arb < "$work/cspell.fp" || spelling=$?
[[ $spelling -gt $status ]] && status=$spelling

[[ $status == 0 ]] && echo "arb-gate: the app's strings pass" || echo "arb-gate: a finding is above the baseline (listed above)"
exit "$status"
