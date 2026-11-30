---
slug: '2026-10-09'
title: Clearer steps, in English and Spanish
date: 2026-10-09
---

Non-breaking changes to version 2026-10-05. No field changes.

- `steps[].text` comes in the language of `locale` when a translation exists. Spanish covers `es`, `es-MX` and `es-ES`, with numbers in the format of the country.
- `locale_fallback` is `en` only when at least one line came back in English.
- In English, `steps[].text` uses the plural of the unit and says "labor hours", as in "Rate: $72.00/hr, going rate for fence work". The figures do not change.
- The four `sandbox:` answers with status 200 are now copies of what the estimator returned for real descriptions of these jobs.
- `tenant_suspended` answers with the title "Account suspended", and `model_unavailable` with "Estimator unavailable". Read `code`, not `title`.
- The contract declares the response headers and gives each operation a tag.
- `GET /v1` answers without a key, with the current version and links to the documentation and the contract.
- Every error `detail` now says what to do next.
