---
id: authentication
title: Llaves y autenticación
description: Envía la llave, elige prueba o live, y rota, revoca o restringe la llave.
sidebar_position: 4
---

Cada petición lleva una llave de API en la cabecera `Authorization`:

```bash
curl https://api.wfskills.com/v1/me -H "Authorization: Bearer hw_test_<your_key>"
```

Guarda las llaves en tu servidor. Una llave en un navegador o en una app móvil se puede copiar.

## Llaves de prueba y live

- Una llave de prueba empieza con `hw_test_`. Responde las entradas del sandbox y no gasta créditos.
- Una llave live empieza con `hw_live_`. Gasta créditos en cada estimación.

## Permisos

| Permiso | Permite |
| --- | --- |
| `estimates:write` | Crear, responder y borrar estimaciones. |
| `estimates:read` | Leer y listar estimaciones. |
| `tasks:read` | Listar trabajos y regiones. |
| `usage:read` | Leer el uso y el saldo. |
| `webhooks:manage` | Administrar los endpoints de webhook y leer los eventos. |
| `billing:manage` | Comprar paquetes de créditos, el plan Business y el complemento Registros con [Checkout](./credits-and-billing.md#comprar-créditos). |
| `customers:write` | Administrar clientes, con el complemento [Registros](./records.md). |
| `records:read` | Leer registros, con el complemento Registros. |
| `records:write` | Escribir y borrar registros, con el complemento Registros. |

Cada llave creada en el panel trae los seis primeros permisos, y los tres del complemento Registros cuando la cuenta lo tiene. A las llaves creadas antes del 11 de octubre de 2026 les falta `billing:manage`: crea una llave nueva para comprar créditos desde tu código. Una petición sin el permiso que necesita responde 403 con el código `scope_missing`.

## Administra las llaves

Administra las llaves en el [panel](https://myhomet.com/portal/developer). Cada cambio pide tu contraseña si no la confirmaste en los últimos 10 minutos.

- **Crear**: el panel muestra el secreto una sola vez. Guárdalo de inmediato.
- **Rotar**: recibes una llave nueva con el mismo nombre, permisos y direcciones. La anterior sigue funcionando hasta 7 días.
- **Revocar**: la llave deja de funcionar al instante. No se puede deshacer.

## Restringe una llave a tus servidores

Al crear la llave, indica las direcciones desde las que llaman tus servidores, hasta 10, como IP individuales o rangos CIDR. Una llamada desde otra dirección responde 403 con el código `ip_not_allowed`. Para cambiar las direcciones, crea una llave nueva. Durante la beta, una llave live necesita al menos una dirección.
