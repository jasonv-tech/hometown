---
id: home
title: Home
description: The pro's customers, jobs, estimates, invoices, receipts and mileage.
sidebar_position: 2
---

Home is what the pro keeps in the app. Everything written here shows in the app at the next sync.

## Customers

`GET /v1/customers`, `POST /v1/customers`, and `GET`, `PATCH` and `DELETE /v1/customers/{cus_id}`. A customer with jobs is not deleted: the answer is 409 `customer_has_jobs`.

## Jobs

```bash
curl https://api.wfskills.com/v1/jobs \
  -H "Authorization: Bearer $HOMETOWN_BUSINESS_KEY" \
  -H "Idempotency-Key: $(uuidgen)" \
  -H "Content-Type: application/json" \
  -d '{"customer": "cus_01J...", "service_title": "Fence repair", "scheduled_at": "2027-02-03T09:00:00", "duration_minutes": 120, "price_min_cents": 45000, "price_max_cents": 60000}'
```

`status` is one of `scheduled`, `in_progress`, `completed`, `cancelled` and `pending`. `GET /v1/jobs?updated_since=` returns what changed since a time. `GET /v1/jobs/{job_id}/photos` gives signed links valid for 15 minutes.

## Estimates, invoices, receipts and mileage

`GET /v1/contractor-estimates` and `POST /v1/contractor-estimates`, which makes a draft the pro reviews before sending. `GET /v1/invoices`, `/v1/receipts` and `/v1/mileage` are read only.
