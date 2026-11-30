---
id: idempotency
title: Idempotencia y reintentos
description: Reintenta una petición sin pagar dos veces.
sidebar_position: 9
---

`POST /v1/estimates` y `POST /v1/estimates/{id}/follow-up` exigen la cabecera `Idempotency-Key`. Usa un valor aleatorio nuevo de 1 a 64 caracteres, como un UUID, para cada petición nueva.

## Cómo trata Hometown cada `Idempotency-Key`

| Caso | Respuesta |
| --- | --- |
| Un valor nuevo | Hometown ejecuta la petición y guarda su respuesta 24 horas. Una respuesta 400, 402, 413, 415, `validation_failed`, 429 o 5xx no se guarda, así que el mismo valor sirve de nuevo. |
| El mismo valor y el mismo cuerpo | La respuesta guardada, con `Idempotent-Replayed: true`. No se gastan créditos otra vez. |
| El mismo valor mientras corre la primera petición | 409 `idempotency_conflict`. Espera y reintenta. |
| El mismo valor con otro cuerpo | 422 `idempotency_key_reused`. |

## Cuándo reintentar

- Después de un error de red o de un tiempo de espera agotado, envía la misma petición con el mismo valor.
- Después de un 429 o un 503, espera los segundos de `Retry-After` y envíala de nuevo con el mismo valor.
- Después de una respuesta que no se guarda, corrige la petición si hace falta y reutiliza el valor. Después de cualquier otro 4xx, usa un valor nuevo.
