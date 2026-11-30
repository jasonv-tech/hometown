---
id: social
title: Reputación y red social
description: Reseñas de Google, el perfil del profesional, el muro, reacciones, conexiones y referidos.
sidebar_position: 5
---

## Reseñas de Google

`GET /v1/reviews/google` devuelve las reseñas del perfil de empresa de Google conectado tal como Google las da, con su autor. La calificación es la de Google y nunca se mezcla con la de Hometown. La lista viene vacía si no hay un perfil conectado. Ninguna reseña es patrocinada ni se filtra por sus estrellas.

## Perfil y muro

`GET` y `PATCH /v1/profile` leen y cambian el titular, la biografía y la ubicación. `GET /v1/feed?tab=following|discover` lista las publicaciones aprobadas.

`POST /v1/feed/posts` responde 202 con `moderation_status: pending`. Toda publicación hecha por la API pasa por moderación antes de mostrarse. Las reacciones son `POST /v1/feed/posts/{post_id}/reactions` con `{kind}` y `DELETE /v1/feed/posts/{post_id}/reactions/{kind}`.

Un profesional hace como máximo diez escrituras sociales por minuto. La undécima responde 429 `rate_limited` con `Retry-After`.

## Conexiones y referidos

`GET /v1/connections` lista a los profesionales con los que está conectado. `POST /v1/referrals` le pasa un trabajo a uno de ellos:

```json
{ "appointment": "apt_01J...", "to": "con_01J...", "commission_bps": 1000, "reason": "Fuera de mi zona" }
```

La comisión es de 2,000 puntos base (20 %) como máximo. `POST /v1/referrals/{ref_id}/accept` toma el trabajo y acepta la comisión. Un referido ya respondido o vencido responde 409 `referral_not_open`.
