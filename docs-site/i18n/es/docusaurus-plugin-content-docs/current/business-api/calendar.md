---
id: calendar
title: Calendario
description: El horario de la empresa, sus citas y bloqueos, en su propia zona horaria.
sidebar_position: 3
---

## Disponibilidad

`GET /v1/availability?from&to` devuelve el horario semanal y lo que está reservado o bloqueado en ese rango. `PUT /v1/availability` reemplaza el horario semanal:

```json
{ "days": [1, 2, 3, 4, 5], "windows": [{ "start": "08:00", "end": "17:00" }] }
```

Los días van de 1 (lunes) a 7 (domingo).

## Citas

`POST /v1/appointments` reserva una hora. Debe caer dentro del horario y no cruzarse con ninguna otra reserva ni bloqueo. Si no, la respuesta es 409 `slot_unavailable`.

```json
{ "scheduled_at": "2027-02-03T09:00:00-06:00", "duration_minutes": 90, "details": "Reparación de cerca" }
```

`DELETE /v1/appointments/{apt_id}` la cancela como el profesional.

## Bloqueos

`POST /v1/block-offs` con `start`, `end` y un `reason` opcional crea un horario que nadie puede reservar. `DELETE /v1/block-offs/{blk_id}` lo libera.
