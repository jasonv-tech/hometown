---
id: versioning
title: API versions
description: The version your account is pinned to, and how a request names it.
sidebar_position: 12
---

Each version of the API is named by its release date. The current version is `2026-10-05`, and every account is pinned to a version.

## Name the version in a request

Send `Hometown-Version` with the version your integration was written for:

```bash
curl https://api.wfskills.com/v1/me \
  -H "Authorization: Bearer $HOMETOWN_API_KEY" \
  -H "Hometown-Version: 2026-10-05"
```

Every answer carries `Hometown-Version` with the version that answered. Any version other than the one your account is pinned to answers 400 with the code `invalid_request`.

## What changes inside a version

A version only gains changes that cannot break an integration: new fields, new optional parameters and clearer text. The [changelog](/changelog) lists each one.

## When a new version ships

The changelog will say what changes and how to move your account to it.
