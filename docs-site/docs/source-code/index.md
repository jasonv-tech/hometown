---
id: index
title: Source code
description: "The code of the Hometown web app and the smartphone app: what is in it, what stays out, and the license."
sidebar_position: 1
---

The code of Hometown Workforce is public: the web app (the pros' portal, the back office, the plugin store and the API
the mobile app talks to) and the smartphone app. Read it, change it and run it, including for your own business.

| Repository | What it is |
| --- | --- |
| [jasonv-tech/hometown](https://github.com/jasonv-tech/hometown) | The web app: Laravel, React, MariaDB |
| [jasonv-tech/hometown-app](https://github.com/jasonv-tech/hometown-app) | The smartphone app: Flutter, for Android and iPhone |

## The license

Source available under the Functional Source License (FSL-1.1-MIT); each version becomes MIT two years after release.

In plain words: you may use, change and share the code for anything except a product that competes with Hometown.
Two years after a version comes out, that version is yours under MIT, with no limits. The full terms are in each
repository's `LICENSE` file.

## What stays out

Hometown Workforce runs the same code with a few private parts added:

- **The pricing engine.** The open edition prices from labor rates in your own database, and its estimate API can
  answer through the Hometown Estimate API with your key. See [Price jobs with the Estimate API](use-hometown-estimator.md).
- **The customer booking marketplace.** The public booking chat, the city pages that list pros and the search across
  every pro run only on myhomet.com.
- **The AI assistant.** Out of the box, conversations stay with the pro. See [Bring your own model](bring-your-own-llm.md).

## Start here

1. [Install the open edition](install.md)
2. [Price jobs with the Estimate API](use-hometown-estimator.md)
3. [Bring your own model](bring-your-own-llm.md)
4. [Contribute, report a problem and use the name](contributing.md)

To build a plugin that runs on myhomet.com itself, you don't need the code: see [Build a plugin](../build-a-plugin/index.md).
