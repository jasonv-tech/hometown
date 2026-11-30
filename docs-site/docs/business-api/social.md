---
id: social
title: Reputation and social
description: Google reviews, the pro's profile, the feed, reactions, connections and referrals.
sidebar_position: 5
---

## Google reviews

`GET /v1/reviews/google` returns the connected Google Business Profile's reviews as Google gives them, with their author. The rating is Google's own, never mixed with Hometown's. The list is empty when no profile is connected. No review is sponsored or filtered by its stars.

## Profile and feed

`GET` and `PATCH /v1/profile` read and change the headline, bio and location. `GET /v1/feed?tab=following|discover` lists published posts.

`POST /v1/feed/posts` answers 202 with `moderation_status: pending`. Every post made through the API is moderated before it shows. Reactions are `POST /v1/feed/posts/{post_id}/reactions` with `{kind}` and `DELETE /v1/feed/posts/{post_id}/reactions/{kind}`.

A pro makes at most ten social writes a minute. The eleventh answers 429 `rate_limited` with `Retry-After`.

## Connections and referrals

`GET /v1/connections` lists the pros the pro is connected to. `POST /v1/referrals` hands a job to one of them:

```json
{ "appointment": "apt_01J...", "to": "con_01J...", "commission_bps": 1000, "reason": "Out of my area" }
```

The commission is at most 2,000 basis points (20 %). `POST /v1/referrals/{ref_id}/accept` takes the job and agrees to the commission. A referral already answered or expired answers 409 `referral_not_open`.
