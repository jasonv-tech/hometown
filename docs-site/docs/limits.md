---
id: limits
title: Limits
description: Requests per minute and per day, body sizes, and the headers that report them.
sidebar_position: 11
---

| Limit | Value | Error |
| --- | --- | --- |
| Requests per minute | 60 per key, unless your account has another limit | 429 `rate_limited` |
| Short bursts | About 5 per second per key | 429 `rate_limited` |
| Requests per day | 5,000 per account, unless your account has another | 429 `daily_quota_reached` |
| Test key estimates per day | 200 for all the test keys of an account, sandbox inputs included | 429 `sandbox_daily_cap_reached` |
| Request body | 30 MB for `POST /v1/estimates`, 1 MB for the rest | 413 `payload_too_large` |
| Photos | 4 per estimate, 5 MB each | 422 or 413 |
| Text | 4,000 characters | 422 `validation_failed` |

The daily counts restart at midnight.

## Headers

Every answer reports the per-minute limit:

- `RateLimit-Policy`: the limit and its window, such as `60;w=60`.
- `RateLimit`: `limit`, `remaining` and `reset` in seconds.

A 429 or 503 answer carries `Retry-After` with the seconds to wait, except `sandbox_daily_cap_reached`, which lasts until midnight. A burst refused by the server answers with `Retry-After: 1` and no `RateLimit` headers.
