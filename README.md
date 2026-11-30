# Hometown Workforce

The web app behind [Hometown Workforce](https://myhomet.com): the portal where people who do home-service work run
their business (customers, calendar, jobs, estimates and invoices, texts), the back office, the plugin store and the
API the mobile app talks to.

This is the open edition. Hometown Workforce runs the same code with a few private parts added; everything else is here.

Source available under the Functional Source License (FSL-1.1-MIT); each version becomes MIT two years after release.
The terms are in [LICENSE](LICENSE).

## What stays out

- **The pricing engine.** The open edition ships `packages/hometown/intelligence-stub` in its place. The portal's
  calculator prices from labor rates in your own database, and your install's estimate API can answer through the
  Hometown Estimate API with your own key. See
  [docs/community/use-hometown-estimator.md](docs/community/use-hometown-estimator.md).
- **The customer booking marketplace.** The public booking chat, the city pages that list pros and the search across
  every pro run only on myhomet.com.
- **The AI assistant.** Out of the box no model answers customers: each conversation stays with the pro. To plug in a
  model of your own, see [docs/community/bring-your-own-llm.md](docs/community/bring-your-own-llm.md).

The smartphone app is in its own repository,
[jasonv-tech/hometown-app](https://github.com/jasonv-tech/hometown-app).

## Run it

You need PHP 8.4 (with `pdo_mysql`, `intl`, `gd`, `zip`, `bcmath`, `exif` and `pcntl`), Composer 2, Node 26 with npm,
and MariaDB 11.4 or newer. Redis is optional.

```sh
composer install
cp .env.example .env
php artisan key:generate
# Create an empty database and put its name, user and password in .env (DB_*).
php artisan migrate --seed
npm ci && npm run build
php artisan serve
```

Open <http://127.0.0.1:8000/register> and sign up as a pro. Emails go to `storage/logs/laravel.log` until you set a
mailer in `.env`.

Two more processes keep it running: `php artisan queue:work` sends emails and runs background work, and
`php artisan schedule:work` runs the reminders and daily tasks.

`php artisan community:doctor` checks the install: key, database, tables, Redis, demo rates and the estimator.

The full guide, with the back-office account and Docker, is [docs/community/install.md](docs/community/install.md).

## Settings

Everything that talks to an outside service is off until you give it a key, and the app works without them.

| What | Settings |
| --- | --- |
| Email | `MAIL_*` |
| The assistant | `HOMETOWN_ASSISTANT`: `community` or `none`, or your own model |
| Prices | `HOMETOWN_ESTIMATOR`: `off` or `remote`, with `HOMETOWN_API_KEY` |
| Texts and calls | `TELNYX_*` |
| Payments | `STRIPE_*` |
| Sign in with Google | `GOOGLE_*` |
| Push to the mobile app | `FIREBASE_CREDENTIALS` |
| File storage | `FILESYSTEM_DISK`, `AWS_*` |

## Tests

```sh
php artisan test
```

The suite runs on SQLite in memory and needs no outside service.

## More

- [Contributing](CONTRIBUTING.md)
- [Security](SECURITY.md)
- [Trademarks](TRADEMARKS.md)
- [What changed](CHANGELOG-COMMUNITY.md)
- Guides for developers: <https://developers.wfskills.com/docs/source-code>
