---
id: review
title: Review
description: How a version is reviewed, what is checked, and when it is listed.
sidebar_position: 4
---

Send a version with `POST /v1/plugins/{plg_id}/submissions` and its manifest, using your developer account's key with the `plugins:write` scope. The team answers within ten business days. The answer and its notes show under Submissions.

## What is checked

- The manifest is valid, and its addresses are public.
- Every scope in the manifest was used by your app in the sandbox. A scope never used becomes `changes_requested`, with a note naming it.
- The plugin does what its card says, in English and Spanish.
- It asks for nothing a pro would not expect, and it handles `app.uninstalled`.

## Listing

An approved plugin can be installed by link right away. It shows in the store once three pros installed it.
