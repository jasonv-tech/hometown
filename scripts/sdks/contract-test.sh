#!/usr/bin/env bash
# The three SDKs' contract suites against a real API and a test key (sandbox only, so it costs nothing).
# Usage: HOMETOWN_BASE_URL=... HOMETOWN_API_KEY=hw_test_... contract-test.sh, or contract-test.sh --local,
# which serves this checkout on 127.0.0.1:8139 with a local tenant of its own (sdk-contract).
set -euo pipefail
cd "$(dirname "$0")/../.."
root=$PWD

if [[ ${1:-} == --local ]]; then
    port=8139
    (cd public && PHP_CLI_SERVER_WORKERS=4 PLATFORM_HOST=127.0.0.1 PLATFORM_BETA_ALLOWLIST=false QUEUE_CONNECTION=sync \
        php -S "127.0.0.1:$port" "$root/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php" > /dev/null 2>&1) &
    server=$!
    trap 'kill $server 2> /dev/null || true' EXIT

    php artisan tinker --execute '$u = App\Models\User::query()->where("email", "sdk-contract@example.test")->first() ?? new App\Models\User();
        $u->forceFill(["email" => "sdk-contract@example.test", "first_name" => "SDK", "last_name" => "Contract", "password" => bcrypt(Illuminate\Support\Str::password(40))])->save();' > /dev/null
    php artisan platform:tenant show sdk-contract > /dev/null 2>&1 ||
        php artisan platform:tenant create sdk-contract --name="SDK contract" --owner=sdk-contract@example.test --activate > /dev/null
    # Three suites back to back pass 60 requests a minute and, over a day, 200 sandbox estimates;
    # the local contract tenant alone gets room for both.
    php artisan tinker --execute '$t = App\Models\Platform\ApiTenant::query()->where("slug", "sdk-contract")->firstOrFail();
        $t->forceFill(["rate_limit_per_minute" => 600])->save();
        Illuminate\Support\Facades\Cache::forget("platform:sandbox:".$t->id.":".now()->format("Y-m-d"));' > /dev/null
    HOMETOWN_BASE_URL="http://127.0.0.1:$port/v1"
    until curl -sf "$HOMETOWN_BASE_URL/" > /dev/null; do sleep 0.2; done
    # The key is kept between runs, outside git, and made again only when it stops working.
    cache=storage/app/sdk-contract.key
    HOMETOWN_API_KEY=$(cat "$cache" 2> /dev/null || true)
    if ! curl -sf -o /dev/null -H "Authorization: Bearer $HOMETOWN_API_KEY" "$HOMETOWN_BASE_URL/balance"; then
        HOMETOWN_API_KEY=$(php artisan platform:tenant key sdk-contract --key-name="SDK contract" | tail -1)
        (umask 077 && printf '%s' "$HOMETOWN_API_KEY" > "$cache")
    fi
    export HOMETOWN_API_KEY HOMETOWN_BASE_URL
fi

: "${HOMETOWN_BASE_URL:?set HOMETOWN_BASE_URL and HOMETOWN_API_KEY, or pass --local}"
[[ ${HOMETOWN_API_KEY:-} == hw_test_* ]] || { echo "HOMETOWN_API_KEY must be a test key (hw_test_...)" >&2; exit 2; }

printf '\n== TypeScript\n'
(cd sdks/typescript && npm run --silent test:contract)
printf '\n== Python\n'
(cd sdks/python && .venv/bin/pytest -q tests/contract)
printf '\n== PHP\n'
(cd sdks/php && vendor/bin/phpunit --testsuite contract)
printf '\ncontract: the three SDKs agree with %s\n' "$HOMETOWN_BASE_URL"
