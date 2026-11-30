---
id: manifest
title: Manifest
description: "Lo que declara un plugin: identificador, versión, tipo, funciones, precio, permisos y direcciones."
sidebar_position: 2
---

El manifest sigue el JSON Schema de `https://myhomet.com/schemas/plugin-manifest.json`. Una clave que el esquema no lista se rechaza.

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

- `category` es una de Estimates & Pricing, AI & Automation, Reviews & Reputation, y Materials & Equipment.
- `activation_kind` es `feature`, `config`, `bundle` o `integration`.
- `install_url` y `webhooks.url` deben ser direcciones https públicas.
- Cada permiso que listes debe usarse en la empresa de prueba antes de la aprobación.
