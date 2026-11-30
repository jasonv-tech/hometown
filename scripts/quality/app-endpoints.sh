#!/usr/bin/env bash
# The API paths the Flutter app calls, from its source, with each variable segment as "*", for
# EveryRouteHasACallerTest. Usage: scripts/quality/app-endpoints.sh [app-lib-dir]
set -euo pipefail
lib="${1:-$(cd "$(dirname "$0")/../../.." && pwd)/wfskills_app/app/lib}"
grep -rhoE "['\"]/api/[^'\"]*['\"]" "$lib" \
    | sed -E "s/^['\"]\/(.*)['\"]$/\1/; s/\?.*$//; s/\\\$\{[^}]*\}/*/g; s/\\\$[A-Za-z_][A-Za-z0-9_]*/*/g; s/\/+$//" \
    | sort -u
