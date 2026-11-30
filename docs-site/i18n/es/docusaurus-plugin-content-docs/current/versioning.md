---
id: versioning
title: Versiones de la API
description: La versión fijada en tu cuenta y cómo la nombra una petición.
sidebar_position: 12
---

Cada versión de la API se nombra por su fecha de salida. La versión actual es `2026-10-05`, y cada cuenta tiene una versión fijada.

## Nombra la versión en una petición

Envía `Hometown-Version` con la versión para la que escribiste tu integración:

```bash
curl https://api.wfskills.com/v1/me \
  -H "Authorization: Bearer $HOMETOWN_API_KEY" \
  -H "Hometown-Version: 2026-10-05"
```

Cada respuesta trae `Hometown-Version` con la versión que respondió. Cualquier versión distinta de la fijada en tu cuenta responde 400 con el código `invalid_request`.

## Qué cambia dentro de una versión

Una versión solo recibe cambios que no pueden romper una integración: campos nuevos, parámetros opcionales nuevos y textos más claros. El [registro de cambios](/changelog) enumera cada uno.

## Cuando salga una versión nueva

El registro de cambios dirá qué cambia y cómo pasar tu cuenta a ella.
