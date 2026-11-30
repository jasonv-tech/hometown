---
slug: '2026-10-10'
title: Estimaciones asíncronas y webhooks
date: 2026-10-10
---

Cambios que no rompen la versión 2026-10-05. Nada cambia para una petición que no usa las funciones nuevas.

- `POST /v1/estimates` y los seguimientos aceptan `mode: async`. La respuesta es 202 con `status: processing`, y la estimación termina en segundo plano. Consulta [Estimaciones asíncronas](/docs/async-estimates).
- Una estimación puede tener ahora el estado `processing` o `failed`, y una fallida trae `error`. Los dos ocurren solo con `mode: async`.
- Los endpoints de webhook reciben eventos firmados: `estimate.completed`, `estimate.failed`, `credits.low`, `credits.exhausted`, `api_key.rotated`, `api_key.expiring`, `api_key.suspicious_activity` y `webhook.test`. Consulta [Webhooks](/docs/webhooks).
- Operaciones nuevas: `/v1/webhook_endpoints` con prueba y rotación del secreto, y `/v1/events` con reenvío. Necesitan el permiso `webhooks:manage`, que ahora traen todas las llaves creadas en el panel, también las que ya existían.
- Entradas nuevas del sandbox: `sandbox:async` y `sandbox:failed`.
- Códigos de error nuevos: `webhook_url_rejected`, `webhook_endpoint_limit` y `event_not_redeliverable`.
- Pueden aparecer códigos de error y estados de estimación nuevos. Maneja un código de error desconocido según su estado HTTP, y trata un estado desconocido como no terminado.
