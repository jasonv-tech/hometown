---
id: photo-estimates
title: Estimación desde fotos
description: Envía hasta cuatro fotos, con o sin texto, por 25 créditos cada estimación.
sidebar_position: 6
---

Con una llave live, una estimación con fotos cuesta 25 créditos. Hometown revisa las fotos, describe el trabajo y lo cotiza igual que una estimación desde texto.

## Envía las fotos

Envía cada foto en base64 dentro de `input.images`. `mime` es opcional: Hometown detecta el tipo a partir de la imagen.

```bash
curl https://api.wfskills.com/v1/estimates \
  -H "Authorization: Bearer $HOMETOWN_API_KEY" \
  -H "Idempotency-Key: $(uuidgen)" \
  -H "Content-Type: application/json" \
  -d '{"input": {"text": "The fence in the back yard", "images": [{"data": "<base64>", "mime": "image/jpeg"}]}}'
```

## Límites

- Hasta 4 fotos por estimación.
- Hasta 5 MB por foto y 30 MB para toda la petición.
- JPEG, PNG o WebP. Otros tipos responden 415 con el código `unsupported_media_type`.

## Revisión del contenido

Cada foto y cada texto pasan por una revisión de contenido. Una petición que no la pasa responde 422 con el código `content_rejected`, y Hometown no cobra nada.

## Lee la respuesta

La respuesta tiene los mismos campos que una estimación desde texto. Si las fotos no muestran lo suficiente del trabajo, el estado es `unclear` y `question` dice qué falta.
