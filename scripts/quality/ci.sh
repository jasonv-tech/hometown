#!/usr/bin/env bash
# The local CI (ADR-E1-12) on a block's branch; <base> defaults to refs/deploy/production. Modes:
# php-full [base], php-foss, leaks, docs, sdks; with none it runs them all and the front end.
set -euo pipefail
cd "$(dirname "$0")/../.."
root=$PWD

mode=all
case "${1:-}" in
    php-full | php-foss | leaks | docs | sdks) mode=$1 && shift ;;
esac
base="${1:-refs/deploy/production}"

step() { printf '\n== %s\n' "$1"; }

open_tree=""
cleanup() { if [[ -n $open_tree ]]; then rm -rf "$open_tree"; fi; }
trap cleanup EXIT

# The open edition, built once per run.
materialized() {
    if [[ -z $open_tree ]]; then
        open_tree=$(mktemp -d)/open-edition
        scripts/community/materialize.sh "$open_tree" > /dev/null
    fi
}

php_full() {
    step "quality gates (gate.sh --diff $base)"
    scripts/quality/gate.sh --diff "$base"

    step "PHPUnit (SQLite, with the private package)"
    php -d memory_limit=2G vendor/bin/phpunit

    step "PHPUnit (MariaDB: concurrency, pages, migrations, queries)"
    php -d memory_limit=2G vendor/bin/phpunit -c phpunit.mariadb.xml
}

php_foss() {
    step "open edition (materialize.sh, FOSS_ONLY=1)"
    materialized
    cp .env "$open_tree/.env"
    [[ -d public/build ]] && cp -R public/build "$open_tree/public/build"
    (cd "$open_tree" && ! composer show hometown/intelligence > /dev/null 2>&1)
    (cd "$open_tree" && FOSS_ONLY=1 php -d memory_limit=2G vendor/bin/phpunit)
}

leaks() {
    step "secrets in the open edition (gitleaks, trufflehog)"
    materialized
    "$root/scripts/quality/tools/bin/gitleaks" dir "$open_tree" --config "$root/.gitleaks.toml" --no-banner --redact --exit-code 1
    "$root/scripts/quality/tools/bin/trufflehog" filesystem "$open_tree" --no-update --fail --results=verified,unknown
}

# The documentation site, held to zero findings with no baseline (standard 06, Q10).
docs() {
    step "docs: build (both languages, error pages, reference, llms.txt)"
    scripts/docs/build.sh > /dev/null

    step "docs: every English page has its Spanish page"
    local missing=0 page
    while IFS= read -r page; do
        if [[ ! -e "docs-site/i18n/es/docusaurus-plugin-content-docs/current/${page}" ]]; then
            echo "no Spanish page for docs/${page}" && missing=1
        fi
    done < <(cd docs-site/docs && find . -name '*.md*' -not -path './reference/*' | sed 's|^\./||')
    [[ $missing == 0 ]]

    step "docs: Vale, markdownlint and CSpell at zero"
    local pages=(docs-site/docs docs-site/i18n/es/docusaurus-plugin-content-docs docs-site/blog docs-site/i18n/es/docusaurus-plugin-content-blog)
    "$root/scripts/quality/tools/bin/vale" --config .vale.ini --minAlertLevel=error --glob='!**/reference/**' "${pages[@]}"
    (cd docs-site && npx --prefix .. --no-install markdownlint-cli2)
    npx --no-install cspell --no-progress --no-summary "docs-site/docs/**/*.{md,mdx}" "docs-site/blog/*.md" "docs-site/i18n/es/**/*.{md,mdx}" "!docs-site/reference/**"

    step "docs: links and Lighthouse"
    node scripts/docs/serve.mjs 3333 &
    server=$!
    trap 'kill "${server:-}" 2> /dev/null || true; cleanup' EXIT
    until curl -sf http://127.0.0.1:3333/ > /dev/null; do sleep 1; done
    (cd docs-site && npx --no-install linkinator http://127.0.0.1:3333 --recurse --skip '^(?!http://127\.0\.0\.1:3333)')
    local chromium
    chromium="$(ls -d "$HOME"/Library/Caches/ms-playwright/chromium-*/chrome-mac*/*.app/Contents/MacOS/* 2> /dev/null | tail -1)"
    DOCS_URL=http://127.0.0.1:3333 CHROMIUM_PATH="${CHROMIUM_PATH:-$chromium}" npx --no-install playwright test tests/Playwright/developers-site.spec.ts --project=desktop-chromium --reporter=list
    (cd docs-site && CHROME_PATH="${CHROME_PATH:-$(ls -d "$HOME"/Library/Caches/ms-playwright/chromium-*/chrome-mac*/*.app/Contents/MacOS/* 2> /dev/null | tail -1)}" npx --no-install lhci autorun)
    kill $server 2> /dev/null || true
}

# The three SDKs and the Postman collection (ADR-E3-09; standard 06, situation C): each package's own
# gates with no baseline, drift from the contract, the text, secrets, and the contract suites.
sdks() {
    step "sdks: generated files, README tables and Postman match the contract"
    scripts/sdks/generate.sh --check
    node scripts/sdks/postman.mjs --check 2> /dev/null

    step "sdks: no runtime dependencies"
    [[ $(jq '.dependencies // {} | length' sdks/typescript/package.json) == 0 ]]
    grep -q '^dependencies = \[\]$' sdks/python/pyproject.toml
    [[ $(jq -r '.require | keys | join(" ")' sdks/php/composer.json) == "ext-curl ext-json php" ]]

    step "sdks: TypeScript (tsc, ESLint, Prettier, Knip, dependency-cruiser, tests, build, Node 20.19)"
    (cd sdks/typescript && { [[ -d node_modules ]] || npm ci --no-audit --no-fund; } &&
        npx --no-install tsc --noEmit && npm run --silent lint && npm test --silent && npm run --silent build &&
        ! grep -rn "from '\.\{1,2\}/[^']*\.ts'" dist --include='*.d.ts' && npx --yes node@20.19.0 scripts/smoke.mjs)

    step "sdks: Python (ruff ALL, ruff format, mypy --strict, pytest, build)"
    (cd sdks/python && { [[ -d .venv ]] || { python3.12 -m venv .venv && .venv/bin/pip install -q -r requirements-dev.txt -e .; }; } &&
        .venv/bin/ruff check . && .venv/bin/ruff format --check . && .venv/bin/mypy &&
        .venv/bin/pytest -q -m 'not contract' && .venv/bin/python -m build -q -o "$(mktemp -d)" > /dev/null)

    step "sdks: PHP (composer validate, PHPStan max, Pint, PHPCS, Rector, dependency analyser, PHPUnit)"
    (cd sdks/php && { [[ -d vendor ]] || composer install --no-interaction --quiet; } && composer lint && composer audit &&
        vendor/bin/phpunit --testsuite unit)

    step "sdks: the oldest runtimes they promise (PHP 8.2)"
    local php82
    php82=$(command -v php8.2 || echo /opt/homebrew/opt/php@8.2/bin/php)
    (cd sdks/php && "$php82" vendor/bin/phpunit --testsuite unit)

    step "sdks: README text (Vale, markdownlint, CSpell) and duplication (jscpd)"
    "$root/scripts/quality/tools/bin/vale" --config .vale.ini --minAlertLevel=error sdks/*/README.md
    npx --no-install markdownlint-cli2 --no-globs "sdks/*/README.md"
    npx --no-install cspell --no-progress --no-summary "sdks/*/README.md"
    npx --no-install jscpd --config .jscpd.json sdks/typescript/src sdks/python/src sdks/php/src

    step "sdks: secrets (gitleaks, trufflehog)"
    "$root/scripts/quality/tools/bin/gitleaks" dir sdks --config "$root/.gitleaks.toml" --no-banner --redact --exit-code 1
    "$root/scripts/quality/tools/bin/trufflehog" filesystem sdks --exclude-paths=<(printf 'node_modules\n\.venv\nvendor\n') --no-update --fail --results=verified,unknown

    step "sdks: contract suites against the sandbox"
    if [[ -n ${HOMETOWN_BASE_URL:-} ]]; then scripts/sdks/contract-test.sh; else scripts/sdks/contract-test.sh --local; fi
}

front() {
    step "Vitest"
    npx --no-install vitest run

    step "front-end build"
    npm run --silent build
}

case $mode in
    php-full) php_full ;;
    php-foss) php_foss ;;
    leaks) leaks ;;
    docs) docs ;;
    sdks) sdks ;;
    all) php_full && front && php_foss && leaks && docs && sdks ;;
esac

printf '\nci: every step passed (%s)\n' "$mode"
