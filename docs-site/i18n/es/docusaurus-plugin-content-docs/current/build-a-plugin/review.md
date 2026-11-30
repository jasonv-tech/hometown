---
id: review
title: Revisión
description: Cómo se revisa una versión, qué se comprueba y cuándo aparece en la tienda.
sidebar_position: 4
---

Envía una versión con `POST /v1/plugins/{plg_id}/submissions` y su manifest, con la llave de tu cuenta de desarrollador que tenga el permiso `plugins:write`. El equipo responde en diez días hábiles. La respuesta y sus notas aparecen en Envíos.

## Qué se comprueba

- El manifest es válido y sus direcciones son públicas.
- Tu app usó en la empresa de prueba cada permiso del manifest. Un permiso que nunca se usó pasa a `changes_requested`, con una nota que lo nombra.
- El plugin hace lo que dice su ficha, en inglés y en español.
- No pide nada que un profesional no esperaría, y atiende `app.uninstalled`.

## Publicación

Un plugin aprobado se puede instalar con su enlace desde ese momento. Aparece en la tienda cuando tres profesionales lo instalan.
