---
id: use-hometown-estimator
title: Cotizar con la Estimate API
description: "Qué cotiza la edición abierta sin el motor, y cómo su API de estimaciones responde a través de la de Hometown."
sidebar_position: 3
---

El motor que cotiza en myhomet.com no viene en la edición abierta. Lo que trae tu instalación en su lugar:

- **La calculadora del portal** cotiza con las tarifas de mano de obra de tu propia base de datos. Los datos de prueba
  traen diez tarifas marcadas como no calibradas; cámbialas por las tuyas.
- **La API de estimaciones de tu instalación** (`POST /v1/estimates`, el mismo contrato que la de Hometown) puede
  responder a través de la Estimate API de Hometown con tu llave. Sin llave, responde que no hay motor configurado.

Todo lo demás del portal funciona igual, y los profesionales escriben sus precios a mano.

## 1. Una cuenta de la API

La Estimate API está en beta privada. Pide acceso desde [myhomet.com/developers](https://myhomet.com/developers). Cuando tu cuenta esté abierta,
crea una llave de prueba (`hw_test_…`) en el portal de desarrolladores. Una llave de prueba nunca gasta créditos.

## 2. Ajustes

En `.env`:

```sh
HOMETOWN_ESTIMATOR=remote
HOMETOWN_API_KEY=hw_test_tu_llave
# Solo si te dieron otra dirección:
# HOMETOWN_API_URL=https://api.wfskills.com
```

Luego corre `php artisan config:clear` y `php artisan community:doctor`: la línea `Estimator ready` debe decir `ok`.

## 3. Pruébala sin gastar

Con una llave de prueba, un texto que empieza con `sandbox:` responde con un ejemplo fijo y nunca llama al modelo:
`sandbox:priced` regresa con precio y `sandbox:needs_detail` pide más datos. La lista completa está en
[Entradas del sandbox](../sandbox.md).

## 4. En vivo

Una llave en vivo (`hw_live_…`) cotiza trabajos reales y gasta créditos de tu cuenta. El portal de desarrolladores dice
qué necesita antes: un método de pago y, mientras la API esté en beta, las direcciones de los servidores desde donde
llamas.

## Qué le llega a Hometown

Solo lo que la estimación necesita: el texto del trabajo, la conversación o las fotos que mandes a `/v1/estimates`, y la
región. Nada más de tu base de datos sale de tu instalación.
