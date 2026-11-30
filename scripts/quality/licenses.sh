#!/usr/bin/env bash
# Dependency licenses against the allowed list of standard 06, gate Q12, for Composer and npm production
# packages. Exit 1 names each package outside the list.
set -euo pipefail
cd "$(dirname "$0")/../.."
composer licenses --no-dev --format=json | php scripts/quality/licenses.php
npm run --silent quality:licenses > /dev/null
