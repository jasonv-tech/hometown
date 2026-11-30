# Hometown Workforce Estimate API: quickstart

The Estimate API prices home-service jobs. Send what a customer wrote, the
conversation so far, or photos, and get back the hours, the rate, a
step-by-step breakdown and a price range, priced by the same engine that quotes
customers on Hometown Workforce.

- Base URL: `https://api.wfskills.com/v1`
- Contract: `https://wfskills.com/openapi/v1.json` (OpenAPI 3.1)
- Keys: in your account, at `https://wfskills.com/portal/developer`

## 1. Your first estimate, free

A test key (`hw_test_…`) never spends credits. Inputs that start with
`sandbox:` answer from fixed examples without calling the model:

```sh
curl https://api.wfskills.com/v1/estimates \
  -H "Authorization: Bearer hw_test_…" \
  -H "Idempotency-Key: $(uuidgen)" \
  -H "Content-Type: application/json" \
  -d '{"input": {"text": "sandbox:priced"}}'
```

The sandbox inputs are `sandbox:priced`, `sandbox:needs_detail`,
`sandbox:unsupported`, `sandbox:unclear`, and the errors
`sandbox:rate_limited` (429), `sandbox:insufficient_credits` (402),
`sandbox:content_rejected` (422) and `sandbox:timeout` (503). Each answers the
same body every time; only `id` and `created_at` change.

Any other text with a test key is estimated for real, up to 200 a day, and
still costs nothing.

## 2. A real estimate

With a live key (`hw_live_…`), calling from an address on its allowlist:

```sh
curl https://api.wfskills.com/v1/estimates \
  -H "Authorization: Bearer hw_live_…" \
  -H "Idempotency-Key: 5b1f0c62-6a0e-4c1e-9e57-2f1a0f4d3b8e" \
  -H "Content-Type: application/json" \
  -d '{"input": {"text": "Install 100 linear feet of wood privacy fence, 6 ft tall"}, "metadata": {"order_ref": "A-1042"}}'
```

The answer's `status` is one of:

| status | what to do |
|---|---|
| `priced` | Show `price.min_cents` to `price.max_cents` and the `steps`. |
| `needs_detail` | Ask the customer `question`, then `POST /v1/estimates/{id}/follow-up` with their answer. |
| `unsupported` | This is not work that is priced here. |
| `unclear` | The text describes no job. Ask the customer `question`. |

Money is in cents of `currency`. `extras` holds the other jobs the customer
mentioned, priced the same way.

## 3. Photos

Up to 4 JPEG, PNG or WebP photos of up to 5 MB each, as base64:

```json
{"input": {"text": "The fence by the driveway", "images": [{"data": "<base64>", "mime": "image/jpeg"}]}}
```

## 4. Credits

| operation | credits |
|---|---|
| Estimate from text or a conversation | 10 |
| Estimate with photos | 25 |
| Follow-up | 5 |

An answer (`priced`, `needs_detail`, `unsupported`, `unclear`) spends its
credits; any 4xx or 5xx does not. Each answer says what it spent in
`X-Credits-Used`, and `GET /v1/balance` shows what is left.

## 5. Retries and idempotency

Every `POST /v1/estimates` carries an `Idempotency-Key` (a UUID works). Sending
the same key with the same body again returns the first answer, with
`Idempotent-Replayed: true`, and is charged once. The same key with a different
body answers 422 `idempotency_key_reused`. Keys are remembered for 24 hours.

## 6. Errors

Errors are `application/problem+json`:

```json
{"type": "https://developers.wfskills.com/docs/errors/insufficient-credits", "title": "Insufficient credits",
 "status": 402, "detail": "This request needs 10 credits; the balance is 5.", "code": "insufficient_credits",
 "param": null, "request_id": "req_01J8…"}
```

Switch on `code`; codes are added and never renamed. Quote the `request_id` if
you write to us. The full list is in the contract, under `ErrorCode`.

## 7. Limits

60 requests a minute per key and 5,000 a day per account, stated on every answer
in `RateLimit` and `X-RateLimit-*`. Over them: 429 with `Retry-After`.

## 8. Other endpoints

`GET /v1/estimates` (newest first, by cursor), `GET /v1/estimates/{id}`,
`DELETE /v1/estimates/{id}` (erased at once), `GET /v1/tasks`,
`GET /v1/regions`, `GET /v1/usage`, `GET /v1/balance` and `GET /v1/me`.
