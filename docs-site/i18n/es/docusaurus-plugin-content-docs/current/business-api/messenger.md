---
id: messenger
title: Mensajero
description: Las conversaciones y mensajes del profesional, sin las acciones del asistente.
sidebar_position: 4
---

`GET /v1/threads` lista las conversaciones del profesional, y `updated_since` mantiene al día una copia. `GET /v1/threads/{thr_id}/messages` devuelve los mensajes que ve el cliente; las notas privadas del profesional al asistente nunca salen.

`POST /v1/threads/{thr_id}/messages` escribe como el profesional:

```json
{ "text": "Puedo ir el jueves a las 9." }
```

En una conversación por texto el mensaje sale por SMS, como desde la app. Las acciones del asistente, como reservar o cotizar, no son parte de esta API. Los mensajes directos entre profesionales también van por `/v1/threads`. El foro no se expone.
