---
id: index
title: Código fuente
description: "El código de la app web y de la app del teléfono de Hometown: qué trae, qué se queda fuera y la licencia."
sidebar_position: 1
---

El código de Hometown Workforce es público: la app web (el portal de los profesionales, el panel del equipo, la tienda
de plugins y la API con la que habla la app del teléfono) y la app del teléfono. Léelo, cámbialo y úsalo, también para
tu propio negocio.

| Repositorio | Qué es |
| --- | --- |
| [jasonv-tech/hometown](https://github.com/jasonv-tech/hometown) | La app web: Laravel, React, MariaDB |
| [jasonv-tech/hometown-app](https://github.com/jasonv-tech/hometown-app) | La app del teléfono: Flutter, para Android y iPhone |

## La licencia

Código disponible bajo la Functional Source License (FSL-1.1-MIT); cada versión pasa a MIT dos años después de su
publicación.

En palabras simples: puedes usar, cambiar y compartir el código para todo, menos para un producto que compita con
Hometown. Dos años después de que sale una versión, esa versión es tuya bajo MIT, sin límites. Los términos completos
están en el archivo `LICENSE` de cada repositorio.

## Qué se queda fuera

Hometown Workforce usa el mismo código con algunas partes privadas encima:

- **El motor de precios.** La edición abierta cotiza con las tarifas de mano de obra de tu propia base de datos, y su
  API de estimaciones puede responder a través de la Estimate API de Hometown con tu llave. Ver
  [Cotizar con la Estimate API](use-hometown-estimator.md).
- **El mercado de reservas de clientes.** El chat público para reservar, las páginas por ciudad que listan
  profesionales y la búsqueda entre todos los profesionales solo corren en myhomet.com.
- **El asistente con IA.** De entrada, cada conversación se queda con el profesional. Ver
  [Conecta tu propio modelo](bring-your-own-llm.md).

## Por dónde empezar

1. [Instala la edición abierta](install.md)
2. [Cotizar con la Estimate API](use-hometown-estimator.md)
3. [Conecta tu propio modelo](bring-your-own-llm.md)
4. [Contribuir, reportar un problema y usar el nombre](contributing.md)

Para hacer un plugin que corra en myhomet.com no necesitas el código: ver [Crea un plugin](../build-a-plugin/index.md).
