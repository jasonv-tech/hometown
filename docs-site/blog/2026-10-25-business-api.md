---
slug: 2026-10-25-business-api
title: The Business API, OAuth 2.0 and the developer program
date: 2026-10-25
---

Non-breaking changes to version 2026-10-05.

- The [Business API](/docs/business-api) reaches a pro's own business: customers, jobs, estimates, invoices, the calendar, conversations, Google reviews and the social network. No call spends credits.
- A pro makes a key in the contractor portal under Developer. An app acts for a pro with [OAuth 2.0](/docs/business-api/oauth), using the authorization code flow with PKCE.
- `/v1/customers` answers by the key's kind: a business key reaches the pro's customers, and an Estimate API key the Records add-on, as before.
- The [developer program](/docs/build-a-plugin) opens to invited developers: a sandbox, a manifest, review within ten business days, and 85 % of each sale.
- New error codes: `business_key_required`, `business_key_not_allowed`, `sandbox_only`, `slot_unavailable`, `customer_has_jobs`, `referral_not_open`, `oauth_token_invalid`, `oauth_token_expired` and `oauth_token_revoked`.
- New webhook event: `app.uninstalled`.
