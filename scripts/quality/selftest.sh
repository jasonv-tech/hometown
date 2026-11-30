#!/usr/bin/env bash
# Plants each fault of standard 06, section 8, in a throwaway copy of the tree; its gate must fail
# and name that fault. Exit 0 when every fault is caught, 1 when one slips through, and 2 when a gate
# fails on the clean copy, before anything is planted.
set -uo pipefail

source_root="$(cd "$(dirname "$0")/../.." && pwd)"
copy="$(mktemp -d)"
work="$(mktemp -d)"
trap 'rm -rf "$copy" "$work"' EXIT

(cd "$source_root" && git ls-files -co --exclude-standard -z) | (cd "$source_root" && tar --null -T - -cf -) | tar -xf - -C "$copy"
# vendor/ is cloned (APFS clonefile, no space used): Composer's autoloader resolves symlinks, so a
# linked vendor/ would load the source tree instead of the copy.
cp -Rc "$source_root/vendor" "$copy/vendor"
for shared in node_modules scripts/quality/tools/bin scripts/quality/tools/class-leak/vendor; do
    ln -s "$source_root/$shared" "$copy/$shared"
done
cp "$source_root/.env" "$copy/.env"
cd "$copy" || exit 2
git init -q && git add -A && git -c user.email=selftest@local -c user.name=selftest commit -q -m base
base=$(git rev-parse HEAD)
git update-ref refs/deploy/production "$base"

root="$copy"
mode=diff
touched="$work/touched.txt"
# shellcheck source=scripts/quality/gates.sh
source "$copy/scripts/quality/gates.sh"

reset_copy() { git reset -q --hard "$base" && git clean -qfd; }

prepare() {
    failed=0
    broken=0
    : > "$work/report.txt"
    git add -A > /dev/null
    git diff --name-only --cached "$base" | sort -u > "$touched"
}

echo "clean copy: every gate must pass before anything is planted"
prepare
for check in "${ALL_GATES[@]}"; do
    "$check" > /dev/null
done
if [[ $failed != 0 ]]; then
    cat "$work/report.txt" >&2
    echo "selftest: a gate fails on the clean copy" >&2
    exit 2
fi
architecture_tests='RootFilesAllowedTest|InertiaPagesAreRenderedTest|TranslationKeysAreUsedTest'
if ! php -d memory_limit=2G vendor/bin/phpunit --filter "$architecture_tests" > "$work/phpunit.txt" 2>&1; then
    cat "$work/phpunit.txt" >&2
    echo "selftest: $architecture_tests fail on the clean copy" >&2
    exit 2
fi

missed=0
verdict() {
    local name=$1 owner=$2 caught=$3
    if [[ $caught == 1 ]]; then
        printf '%-46s caught by %s\n' "$name" "$owner"
    else
        printf '%-46s NOT CAUGHT by %s\n' "$name" "$owner"
        missed=1
    fi
    reset_copy
}

# The gate must fail (or, with "error", report a tool error) and its report must name <needle>.
expect_fail() {
    local name=$1 check=$2 needle=$3 want=${4:-fail} caught=0
    prepare
    "$check" > /dev/null 2>&1
    if [[ $failed == 1 ]] && grep -qF -- "$needle" "$work/report.txt"; then
        caught=1
        [[ $want == error && $broken != 1 ]] && caught=0
    fi
    verdict "$name" "$check" "$caught"
}

expect_test_fails() {
    local name=$1 filter=$2 needle=$3 caught=0
    if ! php -d memory_limit=2G vendor/bin/phpunit --filter "$filter" > "$work/phpunit.txt" 2>&1 && grep -qF -- "$needle" "$work/phpunit.txt"; then
        caught=1
    fi
    verdict "$name" "$filter" "$caught"
}

plant_class() {
    printf '<?php\n\ndeclare(strict_types=1);\n\nnamespace App\\Support;\n\nfinal class %s\n{\n%s\n}\n' "$1" "$2" > "app/Support/$1.php"
}

plant_class SelftestDeadMethod '    public function used(): int
    {
        return 1;
    }

    private function neverCalled(): int
    {
        return 2;
    }'
expect_fail "unused private method" q_phpstan "neverCalled"

plant_class SelftestUnusedVariable '    public function run(): int
    {
        $unused = 3;

        return 1;
    }'
expect_fail "unused variable" q_phpcs "SelftestUnusedVariable.php|SlevomatCodingStandard.Variables.UnusedVariable"

printf '<?php\n\nnamespace App\\Support;\n\nfinal class SelftestNoStrictTypes\n{\n}\n' > app/Support/SelftestNoStrictTypes.php
expect_fail "file without declare(strict_types=1)" q_pint "SelftestNoStrictTypes.php|declare_strict_types|pint"

plant_class SelftestTodo '    // TODO: finish this
    public const VALUE = 1;'
expect_fail "TODO comment" q_comments "SelftestTodo.php|comments|todo marker"

plant_class SelftestLongComment '    // One line of prose.
    // Two lines of prose.
    // Three lines of prose.
    // Four lines of prose.
    public const VALUE = 1;'
expect_fail "comment of four lines" q_comments "SelftestLongComment.php|comments|longer than 3 lines"

printf '# Selftest\n\nLa puerta \xe2\x80\x94 casi lista.\n' > docs/selftest-dash.md
expect_fail "em dash in a doc" q_writing "docs/selftest-dash.md|HometownEs.Dashes"

printf "\n## What's left\n\nOne short sentence.\n" >> docs/architecture.md
expect_fail "\"What's left\" heading in an English doc" q_writing "docs/architecture.md|Hometown.Headings|What's left"

printf '# Selftest\n\n## Lo que queda\n\nUna frase corta.\n' > docs/selftest-heading.md
expect_fail "\"Lo que queda\" heading in a Spanish doc" q_writing "docs/selftest-heading.md|HometownEs.Headings"

printf '# Selftest\n\nNo setup. No fees. No waiting.\n' > docs/selftest-fragments.md
expect_fail "fragment burst in a doc" q_writing "docs/selftest-fragments.md|HometownEs.Fragments"

printf '\nexport const selftestUnusedExport = 1;\n' >> resources/js/data/reviewsData.ts
expect_fail "unused TypeScript export" q_knip "resources/js/data/reviewsData.ts|knip:exports|selftestUnusedExport"

php -r '$f = "public/openapi/v1.json"; $c = json_decode(file_get_contents($f), true); unset($c["components"]["schemas"]["Estimate"]["properties"]["status"]); file_put_contents($f, json_encode($c, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");'
expect_fail "contract field removed" q_documentation "breaking changes; E3 allows none"

php -r '$f = "phpstan-baseline.php"; $c = file_get_contents($f); file_put_contents($f, str_replace("\$ignoreErrors = [];\n", "\$ignoreErrors = [];\n\$ignoreErrors[] = [\n\t\x27message\x27 => \x27#^Selftest planted entry\\\\.\$#\x27,\n\t\x27identifier\x27 => \x27selftest.planted\x27,\n\t\x27count\x27 => 1,\n\t\x27path\x27 => __DIR__ . \x27/app/Models/User.php\x27,\n];\n", $c));'
expect_fail "new entry in the PHPStan baseline" q_baselines "phpstan baseline grew: selftest.planted"

plant_class SelftestUnusedClass '    public const VALUE = 1;'
expect_fail "unused class" q_classleak "SelftestUnusedClass"

php -r '$f = "composer.json"; $c = json_decode(file_get_contents($f), true); $c["require"]["psr/clock"] = "^1.0"; file_put_contents($f, json_encode($c, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");'
expect_fail "unused Composer dependency" q_dependencies "composer.json|composer-dependency-analyser|unused dependency: psr/clock"

body=$(for i in $(seq 1 41); do printf '        $total += %s;\n' "$i"; done)
plant_class SelftestLongMethod "    public function sum(): int
    {
        \$total = 0;
$body

        return \$total;
    }"
expect_fail "method of 41 lines" q_phpcs "SelftestLongMethod.php|SlevomatCodingStandard.Functions.FunctionLength"

clone_body='    public function shape(array $rows): array
    {
        $out = [];
        foreach ($rows as $key => $row) {
            $name = trim((string) ($row["name"] ?? ""));
            $price = (int) round(((float) ($row["price"] ?? 0)) * 100);
            $hours = max(0.5, (float) ($row["hours"] ?? 1));
            $out[$key] = ["name" => $name, "price" => $price, "hours" => $hours, "rate" => intdiv($price, (int) ceil($hours))];
        }

        return $out;
    }'
plant_class SelftestCloneA "$clone_body"
plant_class SelftestCloneB "$clone_body"
expect_fail "clone of 70 tokens" q_jscpd "app/Support/SelftestCloneA.php|jscpd|app/Support/SelftestCloneB.php"

printf '# Selftest\n\nVer `app/Services/SelftestDoesNotExist.php`.\n' > docs/selftest-symbol.md
expect_fail "missing symbol cited in docs" q_documentation "SelftestDoesNotExist"

printf '<?php\n\nreturn "hw_live_%s";\n' "$(printf 'A%.0s' $(seq 1 38))" > config/selftest-key.php
expect_fail "key shaped like hw_live_ in a tracked file" q_secrets "selftest-key.php"

printf 'export default [{ files: ["**/*.ts"], rules: { "no-such-plugin/rule": "error" } }, ;\n' > eslint.config.ts
expect_fail "ESLint config that does not load" q_eslint "Q6 ESLint" error

printf '{ "compilerOptions": { "strict": true, }, "include": ["resources/js"], "extends": "./missing-base.json" }\n' > tsconfig.json
expect_fail "tsconfig that does not load" q_typescript "tsconfig.json|TS"

printf 'stray\n' > stray-notes.txt && git add stray-notes.txt
expect_test_fails "stray file in the root" RootFilesAllowedTest "stray-notes.txt"

mkdir -p resources/js/admin/pages/selftest && printf 'export default function Orphan(): null {\n    return null;\n}\n' > resources/js/admin/pages/selftest/orphan.tsx
expect_test_fails "page without a render" InertiaPagesAreRenderedTest "selftest/orphan"

printf '<?php\n\nreturn ["selftest_dead_key" => "Never shown"];\n' > lang/en/selftest.php
expect_test_fails "translation key nothing uses" TranslationKeysAreUsedTest "selftest_dead_key"

# Lowering a clean tree must leave both baselines exactly as they are: no debt was paid.
cp .github/quality-baseline.json "$work/quality-baseline.json"
cp phpstan-baseline.php "$work/phpstan-baseline.php"
scripts/quality/gate.sh --lower-baselines > "$work/lower.txt" 2>&1
if cmp -s .github/quality-baseline.json "$work/quality-baseline.json" && cmp -s phpstan-baseline.php "$work/phpstan-baseline.php"; then
    printf '%-46s %s\n' "lowering a clean tree" "leaves both baselines as they are"
else
    printf '%-46s %s\n' "lowering a clean tree" "CHANGED a baseline"
    missed=1
fi
reset_copy

echo
[[ $missed == 0 ]] && echo "selftest: every planted fault was caught" || echo "selftest: a planted fault slipped through"
exit "$missed"
