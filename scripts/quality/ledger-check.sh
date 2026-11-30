#!/usr/bin/env bash
# Checks a review record (standard 06, section 7.7) against the tree it covers. Exit 0 when it holds;
# 1 when a file is missing or changed; 2 when a high or medium finding is open; 3 when the signature
# is missing or does not verify.
set -euo pipefail
cd "$(dirname "$0")/../.."
tree="${1:?usage: ledger-check.sh <tree> <record-dir>}"
record="${2:?usage: ledger-check.sh <tree> <record-dir>}"

# SHA256 fingerprint of the SSH key that signs the records.
SIGNER_FINGERPRINT="SHA256:GXlPi4lnA1zwzk9jxGIqzXXGlRx+TqnVWXA9pZI2zyw"

ledger="$record/ledger.tsv"
findings="$record/hallazgos.tsv"
[[ -f $ledger && -f $findings ]] || { echo "missing ledger.tsv or hallazgos.tsv in $record"; exit 1; }

status=0
while IFS= read -r -d '' file; do
    path="${file#"$tree"/}"
    blob=$(git hash-object "$file")
    if ! awk -F'\t' -v p="$path" -v b="$blob" 'NR > 1 && $1 == p && $2 == b {found = 1} END {exit !found}' "$ledger"; then
        echo "no row with the current blob: $path"
        status=1
    fi
done < <(find "$tree" -type f -not -path '*/.git/*' -print0)
[[ $status == 0 ]] || exit 1

open=$(awk -F'\t' 'NR > 1 && ($7 > 0 || $8 > 0)' "$ledger" | wc -l | tr -d ' ')
open_findings=$(awk -F'\t' 'NR > 1 && $7 == "abierto" && ($5 == "alta" || $5 == "media")' "$findings" | wc -l | tr -d ' ')
if [[ $open != 0 || $open_findings != 0 ]]; then
    echo "open high or medium findings: $open row(s), $open_findings finding(s)"
    exit 2
fi

[[ -n $SIGNER_FINGERPRINT ]] || { echo "no signing key named in ledger-check.sh"; exit 3; }
signers=docs/quality/allowed_signers
[[ -f $signers ]] || { echo "missing $signers"; exit 3; }
key_fingerprint=$(awk '{print $2" "$3}' "$signers" | ssh-keygen -lf - 2>/dev/null | awk '{print $2}')
[[ $key_fingerprint == "$SIGNER_FINGERPRINT" ]] || { echo "$signers does not hold the pinned key"; exit 3; }
last=$(git log -1 --format=%H -- "$record")
git -c gpg.format=ssh -c gpg.ssh.allowedSignersFile="$signers" verify-commit "$last" > /dev/null 2>&1 \
    || { echo "the last commit to $record is not signed by the pinned key"; exit 3; }
echo "ledger-check: $record covers $tree, signed"
