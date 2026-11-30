#!/usr/bin/env bash
# The contract against <base> (a contract file or a git revision). Fails on any breaking change, since
# E3 publishes no new dated version, and on a change with no line in docs/changelog/v1.md; --write
# adds those lines. Usage: scripts/openapi/changelog-gate.sh [--write] <base>
set -euo pipefail
cd "$(dirname "$0")/../.."
write=0
[[ ${1:-} == --write ]] && { write=1; shift; }
base="${1:?usage: changelog-gate.sh [--write] <base>}"
oasdiff=scripts/quality/tools/bin/oasdiff
changelog=docs/changelog/v1.md
work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT
if [[ -f $base ]]; then cp "$base" "$work/old.json"; else git show "$base:public/openapi/v1.json" > "$work/old.json"; fi

"$oasdiff" breaking "$work/old.json" public/openapi/v1.json --format json > "$work/breaking.json"
# A schema the new contract declares x-extensible-enum is compared as if the old one did too: oasdiff
# would list the switch as every value removed from every response. docs/changelog/v1.md records it.
php -r '
    $old = json_decode((string) file_get_contents($argv[1]), true, 512, JSON_THROW_ON_ERROR);
    $new = json_decode((string) file_get_contents($argv[2]), true, 512, JSON_THROW_ON_ERROR);
    foreach ($new["components"]["schemas"] ?? [] as $name => $schema) {
        if (isset($schema["x-extensible-enum"], $old["components"]["schemas"][$name]["enum"])) {
            $old["components"]["schemas"][$name]["x-extensible-enum"] = $old["components"]["schemas"][$name]["enum"];
            unset($old["components"]["schemas"][$name]["enum"]);
        }
    }
    file_put_contents($argv[3], json_encode($old, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
' "$work/old.json" public/openapi/v1.json "$work/old-extensible.json"
"$oasdiff" changelog "$work/old-extensible.json" public/openapi/v1.json --format json > "$work/changelog.json"
php -r '
    foreach (json_decode((string) file_get_contents($argv[1]), true, 512, JSON_THROW_ON_ERROR) ?? [] as $c) {
        echo "- `", $c["operation"] ?? "", " ", $c["path"] ?? "", "`: ", $c["text"] ?? $c["id"], "\n";
    }
' "$work/breaking.json" > "$work/breaking.txt"
php -r '
    foreach (json_decode((string) file_get_contents($argv[1]), true, 512, JSON_THROW_ON_ERROR) ?? [] as $c) {
        echo "- `", $c["operation"] ?? "", " ", $c["path"] ?? "", "`: ", $c["text"] ?? $c["id"], "\n";
    }
' "$work/changelog.json" > "$work/lines.txt"

status=0
if [[ -s $work/breaking.txt ]]; then
    echo "breaking changes; E3 allows none (a breaking change needs a new dated version, rail 04 1.3):"
    cat "$work/breaking.txt"
    status=1
fi
[[ -f $changelog ]] || { echo "missing $changelog"; exit 1; }
missing=$(grep -vxFf "$changelog" "$work/lines.txt" || true)
if [[ -n $missing && $write == 1 ]]; then
    printf '\n%s\n' "$missing" >> "$changelog"
    echo "added to $changelog:"
    echo "$missing"
elif [[ -n $missing ]]; then
    echo "changes with no line in $changelog (add them with --write):"
    echo "$missing"
    status=1
fi
exit "$status"
