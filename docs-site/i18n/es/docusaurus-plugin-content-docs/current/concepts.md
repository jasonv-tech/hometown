---
id: concepts
title: Conceptos
description: Estimaciones, regiones, créditos, entornos e id de petición.
sidebar_position: 3
---

## Estimación

Una estimación es una respuesta a la descripción de un trabajo. Tiene un `id` que empieza con `est_` y un `status`:

| Estado | Significado |
| --- | --- |
| `priced` | Hometown reconoció el trabajo y lo cotizó. |
| `needs_detail` | El trabajo se reconoció pero falta una medida. `question` dice qué preguntar. |
| `unsupported` | Hometown no cotiza este tipo de trabajo. |
| `unclear` | La descripción no basta para saber de qué trabajo se trata. |

## Región

La región fija la moneda y las tarifas. `GET /v1/regions` las enumera. Cada cuenta tiene una región predeterminada, y una petición puede pedir otra con `region`.

## Crédito

Las llaves live gastan créditos. Una estimación desde texto cuesta 10 créditos, una con fotos cuesta 25 y un seguimiento cuesta 5. Una llave de prueba no gasta nada.

## Prueba y live

Cada llave es de prueba o live. Las llaves de prueba empiezan con `hw_test_` y las live con `hw_live_`. Cada llave lee solo las estimaciones de su propio entorno.

## Id de petición

Cada respuesta trae `X-Request-Id`, y cada error trae `request_id` en el cuerpo. Inclúyelo cuando escribas a soporte.
