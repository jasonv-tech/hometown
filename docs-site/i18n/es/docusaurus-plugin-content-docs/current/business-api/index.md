---
id: index
title: Business API
description: Llega al negocio de un profesional desde tus herramientas, con su llave o con el token OAuth de una app.
sidebar_position: 1
---

La Business API lee y cambia el negocio propio de un profesional: clientes, trabajos, calendario, conversaciones, reseñas y red social. Vive en el mismo host que la Estimate API, `https://api.wfskills.com/v1`. Ninguna llamada gasta créditos, y `X-Credits-Used` siempre vale 0.

## Dos formas de entrar

- **La llave del profesional.** El profesional la crea en el portal del contratista, en Desarrollador, y elige los módulos a los que llega. Empieza con `hw_live_`.
- **El token OAuth de una app.** La app de un desarrollador pide el consentimiento del profesional y actúa por él con los permisos que este le dio. Consulta [OAuth 2.0](oauth.md).

La credencial decide por quién actúa la llamada. El cuerpo nunca nombra al profesional ni a la empresa.

## Permisos

| Permiso | Permite |
| --- | --- |
| `customers:read`, `customers:write` | Los clientes del profesional. |
| `jobs:read`, `jobs:write` | Los trabajos del profesional y sus fotos. |
| `estimates:read`, `estimates:write` | Presupuestos, facturas, recibos y kilometraje. Al escribir, solo borradores. |
| `schedule:read`, `schedule:write` | Horario, citas y bloqueos. |
| `messages:read`, `messages:write` | Conversaciones y mensajes. |
| `reviews:read` | Las reseñas de Google conectadas. |
| `social:read`, `social:write` | Perfil, muro, reacciones, conexiones y referidos. |

## Convenciones

- Las listas llegan de la más nueva a la más vieja como `{object: "list", data, has_more}`. Manda `starting_after` con el último id para leer la siguiente página.
- Las horas van en ISO 8601 con el desfase de la zona horaria de la empresa. Una hora sin desfase se lee en esa zona.
- El dinero va en centavos, con su moneda.
- Los ids llevan prefijo: `cus_`, `job_`, `cest_`, `inv_`, `rcp_`, `mil_`, `apt_`, `blk_`, `thr_`, `msg_`, `post_`, `con_` y `ref_`.
- Todo `POST` acepta un `Idempotency-Key` opcional. Con él, una petición repetida devuelve la primera respuesta.
- Los errores siguen el RFC 9457, como el resto de la API. Consulta [Errores](../errors/index.mdx).

## Una primera llamada

```bash
curl https://api.wfskills.com/v1/jobs \
  -H "Authorization: Bearer $HOMETOWN_BUSINESS_KEY"
```

`/v1/customers` sirve a las dos API. Con una llave de negocio responde con los clientes del profesional; con una llave de la Estimate API sirve al complemento Registros.
