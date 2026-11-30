#!/usr/bin/env bash
# Regenerates the half of each SDK that comes from public/openapi/v1.json (files marked "Generated from
# the Hometown API contract"), its test fixtures and its README table of errors. ADR-E3-09.
# Usage: generate.sh [--check] [typescript|python|php]...; --check fails on drift; KEEP_WORK=1 keeps the output.
set -euo pipefail

root=$(cd "$(dirname "$0")/../.." && pwd)
work=$(mktemp -d)
if [ "${KEEP_WORK:-0}" = 1 ]; then echo "work: $work" >&2; else trap 'rm -rf "$work"' EXIT; fi
marker='Generated from the Hometown API contract'

check=0
langs=()
for arg in "$@"; do
  case $arg in
    --check) check=1 ;;
    typescript | python | php) langs+=("$arg") ;;
    *) echo "unknown argument: $arg" >&2 && exit 2 ;;
  esac
done
[ ${#langs[@]} -eq 0 ] && langs=(typescript python php)

node "$root/scripts/sdks/prepare-spec.mjs" "$work/spec.json"
# The names sdks/operations.json gives the schemas the contract writes inline.
inline_names=$(node -e 'const m = require(process.argv[1]).models; console.log(Object.entries(m).map(([a, b]) => `${a}=${b}`).join(","))' "$root/sdks/operations.json")

mkdir -p "$work/fixtures"
cp "$root"/sdks/fixtures/*.json "$work/fixtures/"
node "$root/scripts/sdks/fixtures.mjs" "$work/spec.json" "$work/fixtures"

template_of() { [ "$1" = typescript ] && echo typescript-fetch || echo "$1"; }
target_of() {
  case $1 in
    typescript) echo src/generated ;;
    python) echo src/hometown_estimator/_generated ;;
    php) echo src ;;
  esac
}
fixtures_of() { [ "$1" = typescript ] && echo test/fixtures || echo tests/fixtures; }
suffix_of() { [ "$1" = php ] && echo Exception || echo Error; }

format() {
  local dir=$2
  case $1 in
    typescript) (cd "$root/sdks/typescript" && npx --no-install prettier --config .prettierrc.json --log-level warn --write "$dir") ;;
    python) (cd "$root/sdks/python" && .venv/bin/ruff format --config pyproject.toml --quiet "$dir" &&
      .venv/bin/ruff check --config pyproject.toml --quiet --fix-only "$dir") ;;
    php) (cd "$root/sdks/php" && vendor/bin/rector process "$dir" --config rector.php --no-progress-bar > /dev/null &&
      vendor/bin/pint --quiet --config pint.json "$dir") ;;
  esac
}

# Copies the files the generator wrote that belong to the SDK into $3, laid out as in the SDK.
collect() {
  local lang=$1 out=$2 into=$3 template
  template=$(template_of "$lang")
  while IFS= read -r file; do
    mkdir -p "$into/$(dirname "$file")"
    cp "$out/$file" "$into/$file"
  done < <(sed -n 's/^ *destinationFilename: //p' "$root/sdks/templates/$template/config.yaml")
  if [ "$lang" = php ]; then
    mkdir -p "$into/Resources" "$into/Exception"
    cp "$out"/lib/Api/*Resource.php "$into/Resources/"
    for file in "$out"/lib/Model/*Exception.php; do
      if [ -s "$file" ]; then cp "$file" "$into/Exception/"; fi
    done
  fi
}

# The generated files already in an SDK, relative to its target folder.
committed() {
  if [ -d "$1" ]; then
    (cd "$1" && grep -rl --include='*.ts' --include='*.py' --include='*.php' "$marker" . | sed 's#^\./##' | sort) || true
  fi
}

status=0
for lang in "${langs[@]}"; do
  template=$(template_of "$lang")
  out="$work/$lang"
  (cd "$root" && npx --no-install openapi-generator-cli generate \
    -i "$work/spec.json" \
    -c "sdks/templates/$template/config.yaml" \
    -t "sdks/templates/$template" \
    -o "$out" \
    --inline-schema-name-mappings "$inline_names" \
    --global-property models,apis,supportingFiles,modelDocs=false,apiDocs=false,modelTests=false,apiTests=false \
    > "$work/$lang.log" 2>&1) || {
    cat "$work/$lang.log" >&2
    exit 1
  }

  generated="$work/$lang-generated"
  mkdir -p "$generated"
  collect "$lang" "$out" "$generated"
  format "$lang" "$generated"

  dest="$root/sdks/$lang/$(target_of "$lang")"
  fixtures="$root/sdks/$lang/$(fixtures_of "$lang")"
  if [ $check -eq 1 ]; then
    drift=0
    diff <(cd "$generated" && find . -type f | sed 's#^\./##' | sort) <(committed "$dest") > "$work/$lang.diff" || drift=1
    while IFS= read -r file; do
      cmp -s "$generated/$file" "$dest/$file" || { echo "differs: $file" >> "$work/$lang.diff" && drift=1; }
    done < <(cd "$generated" && find . -type f | sed 's#^\./##')
    diff -r "$work/fixtures" "$fixtures" >> "$work/$lang.diff" || drift=1
    node "$root/scripts/sdks/readme-errors.mjs" "$root/sdks/$lang/README.md" "$work/fixtures/error-catalog.json" "$(suffix_of "$lang")" --check 2>> "$work/$lang.diff" || drift=1
    if [ $drift -eq 1 ]; then
      echo "sdks/$lang: the generated files differ from the contract; run scripts/sdks/generate.sh $lang" >&2
      head -40 "$work/$lang.diff" >&2
      status=1
    fi
  else
    committed "$dest" | while IFS= read -r file; do rm "$dest/$file"; done
    mkdir -p "$dest"
    cp -R "$generated/." "$dest/"
    rm -rf "$fixtures"
    mkdir -p "$fixtures"
    cp "$work"/fixtures/*.json "$fixtures/"
    node "$root/scripts/sdks/readme-errors.mjs" "$root/sdks/$lang/README.md" "$work/fixtures/error-catalog.json" "$(suffix_of "$lang")"
    echo "sdks/$lang: $(find "$generated" -type f | wc -l | tr -d ' ') generated file(s)"
  fi
done
exit $status
