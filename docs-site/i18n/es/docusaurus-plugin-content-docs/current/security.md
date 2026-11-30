---
id: security
title: Seguridad de las llaves
description: Llaves en pausa, la confirmación de contraseña del panel y el inicio de sesión en dos pasos.
sidebar_position: 10
---

## Actividad poco habitual

Hometown compara el tráfico de cada llave con su propia semana anterior. Marca una llave en tres casos:

- Gasta muchos más créditos de lo habitual en una hora.
- Hace muchas más llamadas de madrugada que de costumbre.
- La mitad o más de sus llamadas de los últimos 15 minutos son rechazadas.

Cada marca envía `api_key.suspicious_activity` a tus webhooks y un correo con el motivo al dueño de la cuenta. En la página **Llaves** del panel eliges, por entorno, si la llave además se pausa:

- Una llave de prueba marcada se pausa de forma predeterminada.
- Una llave live marcada sigue funcionando de forma predeterminada.

Una llave en pausa responde 403 con el código `api_key_paused`.

## Reanuda una llave

Si la actividad fue tuya, abre el [panel](https://myhomet.com/portal/developer) y elige **Reanudar**. Si no fue tuya, revoca la llave y crea una nueva.

## Confirmación de contraseña en el panel

Crear, rotar, revocar o reanudar una llave pide tu contraseña si no la confirmaste en los últimos 10 minutos. Una cuenta creada con Google o Apple primero debe crear una contraseña, con **Forgot your password** en la página de inicio de sesión.

## Inicio de sesión en dos pasos

Activa el inicio de sesión en dos pasos en la configuración de tu cuenta. Después de tu contraseña, escribes un código de una app de autenticación. Guarda los ocho códigos de recuperación que muestra el panel al activarlo. Cada uno sirve para entrar una vez.
