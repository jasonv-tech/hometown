---
id: oauth
title: OAuth 2.0
description: Actúa por un profesional con su consentimiento, con el flujo de código de autorización y PKCE.
sidebar_position: 6
---

Una app actúa por un profesional después de que este la aprueba. Hometown admite el flujo de código de autorización con PKCE (S256) y tokens de actualización. No hay ningún otro flujo.

## Registra la app

Crea la app en el portal de desarrolladores, en Apps. Indica sus URI de redirección exactas (https; solo `localhost` puede usar http, en cualquier puerto), los permisos que necesita y los que un profesional puede rechazar. El secreto del cliente se muestra una sola vez.

## Pide el consentimiento

Manda al profesional a:

```text
https://myhomet.com/oauth/authorize?response_type=code&client_id=<client_id>&redirect_uri=<uri>&scope=jobs:read%20schedule:write&state=<state>&code_challenge=<challenge>&code_challenge_method=S256
```

El profesional inicia sesión, ve lo que pide la app y puede desmarcar los permisos opcionales. Una petición sin `code_challenge` S256 se rechaza antes de la pantalla de consentimiento.

## Obtén los tokens

```bash
curl https://api.wfskills.com/oauth/token \
  -d grant_type=authorization_code -d client_id=<client_id> -d client_secret=<secret> \
  -d redirect_uri=<uri> -d code=<code> -d code_verifier=<verifier>
```

El token de acceso dura 60 minutos; el de actualización dura 30 días y se reemplaza en cada uso. Manda el token de acceso como `Authorization: Bearer <token>` a cualquier ruta de la Business API.

## Reconsentimiento

Cuando la app necesita un permiso que el profesional no le dio, la respuesta es 403 `scope_missing` con `reconsent_url`. Manda ahí al profesional para que apruebe el permiso nuevo.

## Desconexión

`POST /v1/app/disconnect` termina el acceso de la app al profesional. El profesional también puede desconectarla desde su cuenta. En los dos casos el webhook del desarrollador recibe `app.uninstalled` con el id de la instalación.
