---
id: index
title: SDKs y Postman
description: Llama a la API desde TypeScript, Python o PHP con un cliente tipado, o prueba cada endpoint desde Postman.
sidebar_position: 1
---

Hometown mantiene tres SDKs y una colección de Postman. Los cuatro salen del mismo contrato que muestra la [referencia](/docs/reference/hometown-workforce-estimate-api), así que un campo nuevo de la API les llega al mismo tiempo.

| Lenguaje | Paquete | Requiere |
| --- | --- | --- |
| [TypeScript](./typescript.md) | `@hometown-workforce/estimator` en npm | Node.js 20.19 o más reciente |
| [Python](./python.md) | `hometown-estimator` en PyPI | Python 3.11 o más reciente |
| [PHP](./php.md) | `hometown/estimator` en Packagist | PHP 8.2 o más reciente, ext-curl y ext-json |

Ninguno instala otro paquete.

## Lo que cada SDK hace por ti

- **Tipos.** Cada objeto y cada cuerpo de petición están tipados con las claves de la API. Tu editor las completa, y un error de escritura falla antes de ejecutarse.
- **Idempotencia.** Crear una estimación, un seguimiento o un cliente manda su propio `Idempotency-Key`, o el tuyo. Un reintento lo reutiliza, así que la llamada se cobra una sola vez.
- **Reintentos.** Un `429` o un `503` que trae `Retry-After` se reintenta hasta dos veces, esperando lo que diga. Si la espera pasa de 60 segundos, no se reintenta. Ningún otro error se reintenta.
- **Errores.** Cada [código de error](../errors/index.mdx) tiene su propia clase de excepción, y cada error que responde la API trae el `request_id` para dárselo a soporte.
- **Webhooks.** Una llamada revisa `Hometown-Signature` y devuelve el evento, como lo explica la [guía de webhooks](../webhooks.md).
- **Una versión fija.** Cada publicación manda el `Hometown-Version` para el que se construyó. Las respuestas conservan la forma que describen sus tipos hasta que actualices.

## Versiones

Las versiones de los SDKs siguen el formato `AÑO.MES.PARCHE`, como `2026.10.0`. Una publicación posterior a un cambio incompatible de la API pasa a un mes nuevo. Un parche nunca cambia lo que devuelve una llamada.

## Postman

Importa [postman.json](https://api.wfskills.com/openapi/postman.json) en Postman. Trae una carpeta por cada parte de la API y un cuerpo de ejemplo en cada petición. Pon una llave de prueba en la variable `apiKey` para probar el sandbox. Cada petición de creación manda un `Idempotency-Key` nuevo.

## Licencia

Los SDKs tienen código fuente disponible bajo la Functional Source License (FSL-1.1-MIT); cada versión pasa a MIT dos años después de su publicación.
