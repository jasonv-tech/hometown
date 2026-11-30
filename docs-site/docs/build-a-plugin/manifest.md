---
id: manifest
title: Manifest
description: "What a plugin declares: its handle, version, kind, features, pricing, scopes and addresses."
sidebar_position: 2
---

The manifest follows the JSON Schema at `https://myhomet.com/schemas/plugin-manifest.json`. A key the schema does not list is refused.

```json
{
  "handle": "crew-timesheets",
  "version": "1.0.0",
  "platform": "pro_app",
  "category": "AI & Automation",
  "activation_kind": "integration",
  "feature_keys": ["timesheets.sync"],
  "pricing": { "model": "monthly", "monthly_price_cents": 900, "currency": "USD" },
  "scopes": ["jobs:read", "schedule:read"],
  "optional_scopes": ["messages:write"],
  "publisher": "Example Co.",
  "install_url": "https://example.com/hometown/install",
  "oauth": { "redirect_uris": ["https://example.com/oauth/callback"] },
  "webhooks": { "url": "https://example.com/hooks", "events": ["app.uninstalled"] }
}
```

- `category` is one of Estimates & Pricing, AI & Automation, Reviews & Reputation, and Materials & Equipment.
- `activation_kind` is `feature`, `config`, `bundle` or `integration`.
- `install_url` and `webhooks.url` must be public https addresses.
- Every scope you list must be used in the sandbox before approval.
