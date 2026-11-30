---
slug: '2026-10-09'
title: Pasos más claros, en inglés y en español
date: 2026-10-09
---

Cambios que no rompen la versión 2026-10-05. Ningún campo cambia.

- `steps[].text` llega en el idioma de `locale` cuando hay traducción: español para `es`, `es-MX` y `es-ES`, con números en el formato del país.
- `locale_fallback` vale `en` solo cuando al menos una línea llegó en inglés.
- En inglés, `steps[].text` usa el plural de la unidad y dice "labor hours", como en "Rate: $72.00/hr, going rate for fence work". Las cifras no cambian.
- Las cuatro respuestas `sandbox:` con estado 200 son ahora copias de lo que devolvió el estimador para descripciones reales de estos trabajos.
- `tenant_suspended` responde con el título "Account suspended" y `model_unavailable` con "Estimator unavailable". Lee `code`, no `title`.
- El contrato declara las cabeceras de respuesta y asigna una etiqueta a cada operación.
- `GET /v1` responde sin llave, con la versión actual y los enlaces a la documentación y al contrato.
- Cada `detail` de error dice ahora qué hacer después.
