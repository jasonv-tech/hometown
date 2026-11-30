---
id: text-estimates
title: Estimación desde texto
description: Envía una descripción o una conversación, lee cada estado y responde una pregunta.
sidebar_position: 5
---

Con una llave live, una estimación desde texto cuesta 10 créditos. Un seguimiento que responde su pregunta cuesta 5.

## Envía una descripción

```bash
curl https://api.wfskills.com/v1/estimates \
  -H "Authorization: Bearer $HOMETOWN_API_KEY" \
  -H "Idempotency-Key: $(uuidgen)" \
  -H "Content-Type: application/json" \
  -d '{"input": {"text": "Install 100 feet of wood privacy fence"}}'
```

`input.text` admite hasta 4,000 caracteres. Para incluir la conversación hasta ahora, envía `input.messages`, con hasta 10 mensajes de 1,000 caracteres cada uno. Cada mensaje lleva un `role`, `customer` o `assistant`, y su `content`.

## Campos opcionales

| Campo | Uso |
| --- | --- |
| `region` | Un código de región de `GET /v1/regions`, cuando el trabajo no está en la región predeterminada. |
| `locale` | El idioma de `steps`, como `es-MX`. |
| `currency` | El código de moneda de la región. Otra moneda responde 422. |
| `hourly_rate` | Tu tarifa por hora en unidades enteras de la moneda, de 1 a 2,000 (72 significa USD 72.00). Reemplaza la tarifa del mercado. |
| `crew_size` | Personas en el trabajo, de 1 a 10. Las horas no cambian y el tiempo en sitio baja. |
| `include_extras` | `false` para omitir los trabajos relacionados que también menciona la descripción. |
| `metadata` | Hasta 20 claves propias con valores de texto de hasta 500 caracteres, que vuelven con la estimación. |

## Lee el estado

| Estado | Qué hacer |
| --- | --- |
| `priced` | Muestra `price` y `steps`. |
| `needs_detail` | Hazle al cliente la pregunta de `question` y envía un seguimiento. |
| `unsupported` | Hometown no cotiza este trabajo. No hay nada que reintentar. |
| `unclear` | Hazle al cliente la pregunta de `question` o envía una descripción nueva. |

## Responde la pregunta

Si el estado es `needs_detail`, envía la respuesta del cliente a la misma estimación:

```bash
curl https://api.wfskills.com/v1/estimates/est_<id>/follow-up \
  -H "Authorization: Bearer $HOMETOWN_API_KEY" \
  -H "Idempotency-Key: $(uuidgen)" \
  -H "Content-Type: application/json" \
  -d '{"input": {"messages": [{"role": "customer", "content": "About 100 feet"}]}}'
```

La respuesta es una estimación nueva con su propio `id`.

## Lee, lista y borra

- `GET /v1/estimates/{id}` devuelve una estimación.
- `GET /v1/estimates` las lista, de la más reciente a la más antigua.
- `DELETE /v1/estimates/{id}` borra una estimación y sus seguimientos. No se puede recuperar.

Hometown borra cada estimación al terminar el periodo de retención de la cuenta, de 30 días como máximo.
