---
slug: 2026-10-25-business-api
title: La Business API, OAuth 2.0 y el programa de desarrolladores
date: 2026-10-25
---

Cambios compatibles con la versión 2026-10-05.

- La [Business API](/docs/business-api) llega al negocio propio de un profesional: clientes, trabajos, presupuestos, facturas, calendario, conversaciones, reseñas de Google y red social. Ninguna llamada gasta créditos.
- Un profesional crea una llave en el portal del contratista, en Desarrollador. Una app actúa por un profesional con [OAuth 2.0](/docs/business-api/oauth), con el flujo de código de autorización y PKCE.
- `/v1/customers` responde según el tipo de llave: una llave de negocio llega a los clientes del profesional, y una de la Estimate API al complemento Registros, como antes.
- El [programa de desarrolladores](/docs/build-a-plugin) abre a desarrolladores invitados: empresa de prueba, manifest, revisión en diez días hábiles y el 85 % de cada venta.
- Códigos de error nuevos: `business_key_required`, `business_key_not_allowed`, `sandbox_only`, `slot_unavailable`, `customer_has_jobs`, `referral_not_open`, `oauth_token_invalid`, `oauth_token_expired` y `oauth_token_revoked`.
- Evento de webhook nuevo: `app.uninstalled`.
