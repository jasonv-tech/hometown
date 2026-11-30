#!/usr/bin/env bash
# Installs the quality binaries at the versions the standard pins, from their official releases,
# each checked against the release's published SHA-256. Usage: scripts/quality/tools/install.sh
set -euo pipefail

here="$(cd "$(dirname "$0")" && pwd)"
bin="$here/bin"
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT
mkdir -p "$bin"

case "$(uname -s)-$(uname -m)" in
    Darwin-arm64) os=darwin; arch=arm64; vale_os=macOS ;;
    Darwin-x86_64) os=darwin; arch=amd64; vale_os=macOS ;;
    Linux-x86_64) os=linux; arch=amd64; vale_os=Linux ;;
    *) echo "unsupported platform: $(uname -s)-$(uname -m)" >&2; exit 2 ;;
esac
vale_arch=$([[ $arch == amd64 ]] && echo 64-bit || echo arm64)

fetch() {
    local url=$1 out=$2
    curl -fsSL --retry 3 -o "$out" "$url"
}

verify() {
    local file=$1 sums=$2
    local want
    want=$(grep -E "[ *]$(basename "$file")\$" "$sums" | awk '{print $1}' | head -1)
    [[ -n $want ]] || { echo "no checksum for $(basename "$file")" >&2; exit 1; }
    [[ $(shasum -a 256 "$file" | awk '{print $1}') == "$want" ]] || { echo "checksum mismatch: $(basename "$file")" >&2; exit 1; }
}

install_tarball() {
    local name=$1 url=$2 sums_url=$3 member=$4
    local tgz="$work/$(basename "$url")"
    fetch "$url" "$tgz"
    fetch "$sums_url" "$work/$name.sums"
    verify "$tgz" "$work/$name.sums"
    tar -xzf "$tgz" -C "$work" "$member"
    install -m 755 "$work/$member" "$bin/$name"
}

VALE=3.23.0
install_tarball vale \
    "https://github.com/errata-ai/vale/releases/download/v$VALE/vale_${VALE}_${vale_os}_${vale_arch}.tar.gz" \
    "https://github.com/errata-ai/vale/releases/download/v$VALE/vale_${VALE}_checksums.txt" vale

GITLEAKS=8.30.1
install_tarball gitleaks \
    "https://github.com/gitleaks/gitleaks/releases/download/v$GITLEAKS/gitleaks_${GITLEAKS}_${os}_$([[ $arch == amd64 ]] && echo x64 || echo arm64).tar.gz" \
    "https://github.com/gitleaks/gitleaks/releases/download/v$GITLEAKS/gitleaks_${GITLEAKS}_checksums.txt" gitleaks

TRUFFLEHOG=3.97.9
install_tarball trufflehog \
    "https://github.com/trufflesecurity/trufflehog/releases/download/v$TRUFFLEHOG/trufflehog_${TRUFFLEHOG}_${os}_${arch}.tar.gz" \
    "https://github.com/trufflesecurity/trufflehog/releases/download/v$TRUFFLEHOG/trufflehog_${TRUFFLEHOG}_checksums.txt" trufflehog

OASDIFF=1.33.0
install_tarball oasdiff \
    "https://github.com/oasdiff/oasdiff/releases/download/v$OASDIFF/oasdiff_${OASDIFF}_${os}_all.tar.gz" \
    "https://github.com/oasdiff/oasdiff/releases/download/v$OASDIFF/checksums.txt" oasdiff

OSV=2.6.0
fetch "https://github.com/google/osv-scanner/releases/download/v$OSV/osv-scanner_${os}_${arch}" "$work/osv-scanner_${os}_${arch}"
fetch "https://github.com/google/osv-scanner/releases/download/v$OSV/osv-scanner_SHA256SUMS" "$work/osv.sums"
verify "$work/osv-scanner_${os}_${arch}" "$work/osv.sums"
install -m 755 "$work/osv-scanner_${os}_${arch}" "$bin/osv-scanner"

for tool in vale gitleaks trufflehog oasdiff osv-scanner; do
    printf '%-12s %s\n' "$tool" "$("$bin/$tool" --version 2>&1 | head -1)"
done
