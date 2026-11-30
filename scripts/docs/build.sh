#!/usr/bin/env bash
# Builds developers.wfskills.com into docs-site/build: the error pages from Problem::CATALOGUE and
# docs-site/errors/texts.json, the reference from public/openapi/v1.json, both languages, a .md copy
# of each page and llms.txt. Usage: scripts/docs/build.sh
set -euo pipefail
cd "$(dirname "$0")/../.."

php artisan platform:export-errors --path=docs-site/static/errors.json
node scripts/docs/error-pages.mjs
mkdir -p docs-site/static/scalar docs-site/static/openapi
cp docs-site/node_modules/@scalar/api-reference/dist/browser/standalone.js docs-site/static/scalar/standalone.js
cp public/openapi/v1.json docs-site/static/openapi/v1.json
node scripts/docs/code-samples.mjs
mkdir -p docs-site/reference
(cd docs-site && npx --no-install docusaurus clean-api-docs all > /dev/null && npx --no-install docusaurus gen-api-docs all > /dev/null)
(cd docs-site && npx --no-install docusaurus build)
node scripts/docs/llms.mjs
