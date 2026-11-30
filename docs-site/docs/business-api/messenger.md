---
id: messenger
title: Messenger
description: The pro's conversations and messages, without the assistant's actions.
sidebar_position: 4
---

`GET /v1/threads` lists the pro's conversations, and `updated_since` keeps a mirror in step. `GET /v1/threads/{thr_id}/messages` returns the messages the customer sees; the pro's private notes to the assistant never leave.

`POST /v1/threads/{thr_id}/messages` writes as the pro:

```json
{ "text": "I can be there Thursday at 9." }
```

On a text conversation the message goes out by SMS, as it does from the app. The assistant's actions, such as booking or quoting, are not part of this API. Direct messages between pros travel through `/v1/threads` too. The forum is not exposed.
