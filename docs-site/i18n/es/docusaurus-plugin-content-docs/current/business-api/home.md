---
id: home
title: Inicio
description: Los clientes, trabajos, presupuestos, facturas, recibos y kilometraje del profesional.
sidebar_position: 2
---

Inicio es lo que el profesional guarda en la app. Todo lo que se escribe aquí aparece en la app en la siguiente sincronización.

## Clientes

`GET /v1/customers`, `POST /v1/customers`, y `GET`, `PATCH` y `DELETE /v1/customers/{cus_id}`. Un cliente con trabajos no se borra: la respuesta es 409 `customer_has_jobs`.

## Trabajos

```bash
curl https://api.wfskills.com/v1/jobs \
  -H "Authorization: Bearer $HOMETOWN_BUSINESS_KEY" \
  -H "Idempotency-Key: $(uuidgen)" \
  -H "Content-Type: application/json" \
  -d '{"customer": "cus_01J...", "service_title": "Reparación de cerca", "scheduled_at": "2027-02-03T09:00:00", "duration_minutes": 120, "price_min_cents": 45000, "price_max_cents": 60000}'
```

`status` toma uno de estos valores: `scheduled`, `in_progress`, `completed`, `cancelled` y `pending`. `GET /v1/jobs?updated_since=` devuelve lo que cambió desde una hora. `GET /v1/jobs/{job_id}/photos` da enlaces firmados que duran 15 minutos.

## Presupuestos, facturas, recibos y kilometraje

`GET /v1/contractor-estimates` y `POST /v1/contractor-estimates`, que crea un borrador que el profesional revisa antes de enviarlo. `GET /v1/invoices`, `/v1/receipts` y `/v1/mileage` son solo de lectura.
