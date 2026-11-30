---
id: limits
title: Límites
description: Peticiones por minuto y por día, tamaños de cuerpo y las cabeceras que los reportan.
sidebar_position: 11
---

| Límite | Valor | Error |
| --- | --- | --- |
| Peticiones por minuto | 60 por llave, salvo que tu cuenta tenga otro límite | 429 `rate_limited` |
| Ráfagas cortas | Unas 5 por segundo por llave | 429 `rate_limited` |
| Peticiones por día | 5,000 por cuenta, salvo que tu cuenta tenga otro | 429 `daily_quota_reached` |
| Estimaciones de llaves de prueba por día | 200 entre todas las llaves de prueba de una cuenta, incluidas las entradas del sandbox | 429 `sandbox_daily_cap_reached` |
| Cuerpo de la petición | 30 MB en `POST /v1/estimates`, 1 MB en el resto | 413 `payload_too_large` |
| Fotos | 4 por estimación, 5 MB cada una | 422 o 413 |
| Texto | 4,000 caracteres | 422 `validation_failed` |

Los conteos diarios se reinician a medianoche.

## Cabeceras

Cada respuesta indica el límite por minuto:

- `RateLimit-Policy`: el límite y su ventana, como `60;w=60`.
- `RateLimit`: `limit`, `remaining` y `reset` en segundos.

Una respuesta 429 o 503 trae `Retry-After` con los segundos que hay que esperar, salvo `sandbox_daily_cap_reached`, que dura hasta medianoche. Si el servidor rechaza una ráfaga, responde con `Retry-After: 1` y sin cabeceras `RateLimit`.
