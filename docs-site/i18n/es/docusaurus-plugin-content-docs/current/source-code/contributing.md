---
id: contributing
title: Contribuir, reportar un problema y usar el nombre
description: "Cómo mandar un cambio, reportar un problema de seguridad en privado, y lo que la licencia no te da: el nombre y la marca."
sidebar_position: 5
---

## Manda un cambio

Arreglos de errores, traducciones y plugins son lo más útil.

1. Para un error, abre un issue con los pasos que lo muestran. Para algo nuevo, abre un issue primero y di para qué es.
2. Haz un fork del repositorio y una rama desde `main`.
3. Escribe una prueba que falle sin tu cambio, y luego el cambio.
4. En la app web, corre `php artisan test` y `vendor/bin/pint`. En la app del teléfono, corre `flutter analyze` y
   `flutter test`.
5. Abre un pull request que diga qué cambió y por qué.

Al abrir un pull request aceptas que tu contribución queda bajo los mismos términos que el proyecto, y que tienes
derecho a darla así. Nunca subas una llave, una contraseña ni un archivo `.env`.

## Reporta un problema de seguridad

Usa **Report a vulnerability** en la pestaña Security del repositorio en GitHub, no un issue público. Di qué encontraste,
cómo repetirlo y qué podría hacer alguien con eso. No pruebes contra cuentas ni datos de otras personas. Contestamos en
tres días hábiles.

## El nombre y la marca

La licencia cubre el código, no la marca. "Hometown Workforce", "Hometown", "Homie", el logo y el diseño dorado y negro
son de Hometown Workforce, LLC.

Puedes decir que tu producto está hecho con el código de Hometown Workforce, o que funciona con Hometown Workforce. No
puedes correr un fork con el nombre Hometown o Homie ni con el logo, ni hacer creer que tu fork lo hace, lo revisa o lo
respalda Hometown Workforce. Antes de correr un fork para otros, cambia el nombre, el logo y los colores de la marca.
