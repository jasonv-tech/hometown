# The gates of standard 06, one function each, sourced by gate.sh and selftest.sh. Each reads $mode
# (full, diff or lower), $base, $touched, $work and $root, and records PASS, FAIL or ERROR via gate().
# shellcheck shell=bash

bin="$root/scripts/quality/tools/bin"
fp=(php "$root/scripts/quality/fingerprints.php")
ratchet=(php "$root/scripts/quality/baseline.php")
failed=0
broken=0
code=0

# A FAIL or an ERROR prints why: the last lines of the file that holds the reason.
gate() {
    local label=$1 status=$2 why=${3:-}
    printf '%-38s %s\n' "$label" "$status" | tee -a "$work/report.txt"
    [[ $status == PASS ]] && return
    failed=1
    [[ $status == ERROR ]] && broken=1
    if [[ -n $why && -s $why ]]; then
        tail -n 40 "$why" | sed 's/^/    /' | tee -a "$work/report.txt"
    fi
}

passed() { [[ $1 == 0 ]] && echo PASS || echo FAIL; }

touched_matching() { grep -E "$1" "$touched" 2> /dev/null || true; }

# Runs a tool with its stdout in <raw>, its stderr in <raw>.err and its exit code in $code.
run() {
    local raw=$1
    shift
    code=0
    "$@" > "$raw" 2> "$raw.err" || code=$?
}

# A tool that exits outside <codes> ("*" for any) or prints nothing readable is an ERROR, never a
# clean pass. Full mode compares with the baseline; --diff also holds the touched files at zero.
ratchet_gate() {
    local label=$1 key=$2 tool=$3 raw=$4 codes=$5 status=0
    if [[ $codes != '*' && " $codes " != *" $code "* ]]; then
        { echo "exit $code"; cat "$raw.err" "$raw"; } > "$work/$key.why" 2> /dev/null
        gate "$label" ERROR "$work/$key.why"
        return
    fi
    if ! "${fp[@]}" "$tool" < "$raw" > "$work/$key.fp" 2> "$work/$key.why"; then
        cat "$raw.err" >> "$work/$key.why" 2> /dev/null
        gate "$label" ERROR "$work/$key.why"
        return
    fi
    if [[ $code != 0 && $codes != '*' && ! -s $work/$key.fp ]]; then
        { echo "exit $code and no finding could be read"; cat "$raw.err" "$raw"; } > "$work/$key.why" 2> /dev/null
        gate "$label" ERROR "$work/$key.why"
        return
    fi
    case $mode in
        full | lower) "${ratchet[@]}" check "$key" < "$work/$key.fp" 2> "$work/$key.why" || status=$? ;;
        diff) "${ratchet[@]}" touched "$key" "$touched" < "$work/$key.fp" 2> "$work/$key.why" || status=$? ;;
        init) "${ratchet[@]}" init "$key" < "$work/$key.fp" 2> "$work/$key.why" || status=$? ;;
    esac
    [[ $mode == lower ]] && echo "$key" >> "$work/lower.keys"
    if [[ $status -ge 2 ]]; then
        gate "$label" ERROR "$work/$key.why"
    else
        gate "$label" "$(passed $status)" "$work/$key.why"
    fi
}

# A gate without a baseline: the tool's exit code decides, and its output is the reason.
plain_gate() {
    local label=$1 out=$2 status=0
    shift 2
    "$@" > "$out" 2>&1 || status=$?
    gate "$label" "$(passed $status)" "$out"
}

q_phpstan() {
    local status=0
    # Paying debt leaves baseline entries unmatched, which PHPStan reports; --lower-baselines therefore
    # builds a candidate baseline beside the real one (paths stay relative) and accepts it if no entry grew.
    if [[ $mode == lower ]]; then
        vendor/bin/phpstan analyse -c phpstan.neon.dist --memory-limit=4G --no-progress --generate-baseline=phpstan-baseline.candidate.php --allow-empty-baseline > "$work/phpstan.txt" 2>&1 || status=$?
        if [[ $status == 0 ]]; then
            php scripts/quality/phpstan-baseline.php normalize phpstan-baseline.candidate.php
            php scripts/quality/phpstan-baseline.php compare phpstan-baseline.php phpstan-baseline.candidate.php >> "$work/phpstan.txt" 2>&1 || status=$?
        fi
        gate "Q1-Q3 PHPStan (candidate baseline)" "$(passed $status)" "$work/phpstan.txt"
        return
    fi
    # A result cache from an earlier tree can hide errors in files this change did not touch.
    vendor/bin/phpstan clear-result-cache > /dev/null 2>&1 || true
    vendor/bin/phpstan analyse --memory-limit=4G --no-progress --error-format=raw > "$work/phpstan.txt" 2>&1 || status=$?
    gate "Q1-Q3 PHPStan" "$(passed $status)" "$work/phpstan.txt"
}

# SiteNav is read only from Blade layouts, which class-leak does not scan.
q_classleak() {
    run "$work/classleak.json" scripts/quality/tools/class-leak/vendor/bin/class-leak check app tests config routes bootstrap database packages/hometown/intelligence/src packages/hometown/intelligence/tests packages/hometown/intelligence-stub/src \
        --skip-suffix=Controller --skip-suffix=Command --skip-suffix=Seeder --skip-suffix=Migration --skip-suffix=Test \
        --skip-path=app/Console/Commands --skip-path=app/Listeners --skip-path=app/Providers --skip-path=tests/PHPStan --skip-path=packages/hometown/intelligence/src/Console/Commands --skip-path=packages/hometown/intelligence/src/IntelligenceServiceProvider.php --skip-path=packages/hometown/intelligence-stub/src/StubServiceProvider.php --skip-path=app/Http/Support/SiteNav.php --json
    ratchet_gate "Q2 class-leak" class-leak classleak "$work/classleak.json" "0 1"
}

q_dependencies() {
    run "$work/cda.txt" vendor/bin/composer-dependency-analyser
    ratchet_gate "Q2 composer-dependency-analyser" composer-dependency-analyser cda "$work/cda.txt" "0 1"
    plain_gate "Q2 composer validate --strict" "$work/validate.txt" composer validate --strict
}

q_pint() {
    run "$work/pint.json" php -d memory_limit=2G vendor/bin/pint --test --format=json
    ratchet_gate "Q4 Pint" pint pint "$work/pint.json" "0 1"
}

q_phpcs() {
    run "$work/phpcs.json" php -d memory_limit=2G vendor/bin/phpcs -q --report=json
    ratchet_gate "Q4 PHPCS and Slevomat" phpcs phpcs "$work/phpcs.json" "0 1 2 3"
}

q_rector() {
    run "$work/rector.json" vendor/bin/rector process --dry-run --no-progress-bar --output-format=json
    ratchet_gate "Q4 Rector" rector rector "$work/rector.json" "0 1"
}

q_deptrac() {
    run "$work/deptrac.log" vendor/bin/deptrac analyse --fail-on-uncovered --report-uncovered --no-progress --formatter=json --output="$work/deptrac.json"
    [[ -f $work/deptrac.json ]] || : > "$work/deptrac.json"
    cat "$work/deptrac.log" "$work/deptrac.log.err" > "$work/deptrac.json.err"
    ratchet_gate "Q4 deptrac" deptrac deptrac "$work/deptrac.json" "0 1"
}

# Mutation testing runs when the change touches a directory that infection.json5 mutates (standard 06,
# section 3.7).
q_infection() {
    [[ $mode == diff ]] || return 0
    local sources
    if ! sources=$(php -r '$c = json_decode((string) file_get_contents("infection.json5"), true, 512, JSON_THROW_ON_ERROR); $d = $c["source"]["directories"] ?? []; if ($d === []) { exit(1); } echo implode("|", array_map("preg_quote", $d));' 2> "$work/infection-config.txt"); then
        echo "infection.json5 must be strict JSON with a non-empty source.directories" >> "$work/infection-config.txt"
        gate "Q5 Infection" ERROR "$work/infection-config.txt"
        return
    fi
    [[ -n $(touched_matching "^($sources)/") ]] || return 0
    plain_gate "Q5 Infection" "$work/infection.txt" vendor/bin/infection --threads=max --git-diff-lines --git-diff-base="$base" --min-msi=80 --min-covered-msi=90 --no-progress
}

q_typescript() {
    run "$work/tsc.txt" npx --no-install tsc -p tsconfig.json --noEmit
    ratchet_gate "Q6 tsc" tsc tsc "$work/tsc.txt" "0 1 2"
}

q_eslint() {
    run "$work/eslint.json" env NODE_OPTIONS=--max-old-space-size=8192 npx --no-install eslint . --format json
    ratchet_gate "Q6 ESLint" eslint eslint "$work/eslint.json" "0 1"
}

q_prettier() {
    run "$work/prettier.txt" npx --no-install prettier --list-different "resources/**/*.{ts,tsx,css}" "scripts/quality/*.ts" "*.config.ts"
    ratchet_gate "Q6 Prettier" prettier files "$work/prettier.txt" "0 1"
}

q_knip() {
    run "$work/knip.json" npx --no-install knip --reporter json
    ratchet_gate "Q6 Knip" knip knip "$work/knip.json" "0 1"
    run "$work/knip-production.json" npx --no-install knip --production --strict --reporter json
    ratchet_gate "Q6 Knip (production, strict)" knip-production knip "$work/knip-production.json" "0 1"
}

# dependency-cruiser exits with the number of violations, so only its JSON proves that it ran.
q_depcruise() {
    run "$work/depcruise.json" npx --no-install depcruise resources/js --config .dependency-cruiser.cjs --output-type json
    ratchet_gate "Q6 dependency-cruiser" depcruise depcruise "$work/depcruise.json" '*'
}

q_jscpd() {
    mkdir -p "$work/jscpd"
    run "$work/jscpd.log" npx --no-install jscpd app packages/hometown/intelligence/src resources/js --reporters json --output "$work/jscpd"
    [[ -f $work/jscpd/jscpd-report.json ]] || : > "$work/jscpd/jscpd-report.json"
    cat "$work/jscpd.log" "$work/jscpd.log.err" > "$work/jscpd/jscpd-report.json.err"
    ratchet_gate "Q8 jscpd" jscpd jscpd "$work/jscpd/jscpd-report.json" "0 1"
}

q_comments() {
    run "$work/comments.txt" scripts/quality/comments.sh app bootstrap config database routes tests packages/hometown resources/js scripts
    ratchet_gate "Q9 comments" comments lines "$work/comments.txt" "0"
}

# Turns "file:line:col - Unknown word (x)" into fingerprints; exported copy maps back to its source.
cspell_fingerprints() {
    sed -nE 's/^([^:]+):[0-9:]+ - Unknown word \((.*)\).*/\1|cspell|\2/p' |
        sed -E '/^copy\//{s#^copy/([^|]+)\.(en|es)\.md\|#\1|#;s#__#/#g;}'
}

q_writing() {
    rm -rf "$work/copy"
    if ! scripts/quality/export-copy.sh "$work/copy" > "$work/export-copy.txt" 2>&1; then
        gate "Q10 export of the public copy" ERROR "$work/export-copy.txt"
        return
    fi
    run "$work/vale-public.json" bash -c 'cd "$1" && "$2/vale" --config "$3/.vale.ini" --minAlertLevel=error --output JSON copy' _ "$work" "$bin" "$root"
    ratchet_gate "Q10 Vale (public copy)" vale-public vale "$work/vale-public.json" "0 1"
    run "$work/vale-internal.json" "$bin/vale" --config .vale.ini --minAlertLevel=error --output JSON --glob='!docs/{community,internal/audit}/**' docs
    ratchet_gate "Q10 Vale (internal docs)" vale-internal vale "$work/vale-internal.json" "0 1"
    run "$work/markdownlint.txt" npx --no-install markdownlint-cli2
    cat "$work/markdownlint.txt" "$work/markdownlint.txt.err" |
        sed -nE 's/^([^:]+):[0-9:]+ (error |warning )?([A-Za-z0-9/-]+) .*/\1|\3|markdownlint/p' > "$work/markdownlint.fp.raw"
    cp "$work/markdownlint.txt.err" "$work/markdownlint.fp.raw.err"
    ratchet_gate "Q10 markdownlint" markdownlint lines "$work/markdownlint.fp.raw" "0 1"
    local docs_code
    run "$work/cspell.txt" npx --no-install cspell --no-progress --no-summary "docs/**/*.md" "*.md"
    docs_code=$code
    run "$work/cspell-copy.txt" bash -c 'cd "$1" && npx --prefix "$2" --no-install cspell --config "$2/cspell.json" --no-progress --no-summary "copy/**/*.md"' _ "$work" "$root"
    [[ $docs_code -gt $code ]] && code=$docs_code
    cat "$work/cspell.txt" "$work/cspell-copy.txt" | cspell_fingerprints > "$work/cspell.fp.raw"
    cat "$work/cspell.txt.err" "$work/cspell-copy.txt.err" > "$work/cspell.fp.raw.err"
    ratchet_gate "Q10 CSpell" cspell lines "$work/cspell.fp.raw" "0 1"
}

q_documentation() {
    run "$work/doc-symbols.txt" scripts/quality/doc-symbols.sh
    ratchet_gate "Q11 doc-symbols" doc-symbols lines "$work/doc-symbols.txt" "0"
    plain_gate "Q11 oasdiff and changelog" "$work/oasdiff.txt" scripts/openapi/changelog-gate.sh "${base:-docs/openapi/v1-2026-10-05.json}"
    plain_gate "Q11 OpenAPI validate" "$work/openapi.txt" npx --no-install openapi-generator-cli validate -i public/openapi/v1.json
}

# New commits are those after production (refs/deploy/production, moved by the deploy runbook), or
# after <base> in --diff.
q_secrets() {
    local tracked="$work/tracked" since
    git checkout-index --all --force --prefix="$tracked/"
    plain_gate "Q12 gitleaks (tracked files)" "$work/gitleaks.txt" "$bin/gitleaks" dir "$tracked" --config .gitleaks.toml --redact --verbose --no-banner --exit-code 1
    since="${base:-$(git rev-parse --verify -q refs/deploy/production || true)}"
    if [[ -z $since ]]; then
        echo "refs/deploy/production is missing: git update-ref refs/deploy/production <production HEAD>" > "$work/since.txt"
        gate "Q12 secrets in new commits" ERROR "$work/since.txt"
        return
    fi
    plain_gate "Q12 gitleaks (new commits)" "$work/gitleaks-git.txt" "$bin/gitleaks" git --log-opts="$since..HEAD" --config .gitleaks.toml --redact --verbose --no-banner --exit-code 1 .
    plain_gate "Q12 TruffleHog (new commits)" "$work/trufflehog.txt" "$bin/trufflehog" git "file://$root" --since-commit "$since" --results=verified,unknown --fail --no-update
}

q_supply_chain() {
    plain_gate "Q12 OSV-Scanner" "$work/osv.txt" "$bin/osv-scanner" scan source --config osv-scanner.toml --lockfile composer.lock --lockfile package-lock.json
    plain_gate "Q12 composer audit" "$work/audit.txt" composer audit --locked --no-dev
    plain_gate "Q12 licenses" "$work/licenses.txt" scripts/quality/licenses.sh
}

# The baselines themselves only shrink: no fingerprint, PHPStan entry or known exception may occur
# more often than at <base> (HEAD in full mode).
q_baselines() {
    local against="${base:-HEAD}" status=0 old="$work/baseline-old" fixture added born=()
    mkdir -p "$old"
    : > "$work/baselines.txt"
    for fixture in .github/quality-baseline.json phpstan-baseline.php tests/Architecture/fixtures/*.txt; do
        git cat-file -e "$against:$fixture" 2> /dev/null || born+=("$fixture")
    done
    if git cat-file -e "$against:.github/quality-baseline.json" 2> /dev/null; then
        git show "$against:.github/quality-baseline.json" > "$old/quality-baseline.json"
        php scripts/quality/baseline.php grown "$old/quality-baseline.json" >> "$work/baselines.txt" 2>&1 || status=1
    fi
    if git cat-file -e "$against:phpstan-baseline.php" 2> /dev/null; then
        git show "$against:phpstan-baseline.php" > "$old/phpstan-baseline.php"
        php scripts/quality/phpstan-baseline.php compare "$old/phpstan-baseline.php" phpstan-baseline.php >> "$work/baselines.txt" 2>&1 || status=1
    fi
    for fixture in tests/Architecture/fixtures/*.txt; do
        git cat-file -e "$against:$fixture" 2> /dev/null || continue
        added=$(comm -13 <(git show "$against:$fixture" | sort -u) <(sort -u "$fixture"))
        if [[ -n $added ]]; then
            { echo "$fixture gained exceptions:"; sed 's/^/  /' <<< "$added"; } >> "$work/baselines.txt"
            status=1
        fi
    done
    if [[ ${#born[@]} -gt 0 ]]; then
        gate "Baselines only shrink (${#born[@]} new here)" "$(passed $status)" "$work/baselines.txt"
        printf '    new at %s, nothing to compare: %s\n' "$against" "${born[*]}" | tee -a "$work/report.txt"
    else
        gate "Baselines only shrink" "$(passed $status)" "$work/baselines.txt"
    fi
}

ALL_GATES=(q_baselines q_phpstan q_classleak q_dependencies q_pint q_phpcs q_rector q_deptrac q_infection q_typescript q_eslint q_prettier q_knip q_depcruise q_jscpd q_comments q_writing q_documentation q_secrets q_supply_chain)
