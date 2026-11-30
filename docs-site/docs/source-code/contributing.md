---
id: contributing
title: Contribute, report a problem and use the name
description: "How to send a change, report a security problem privately, and what the license does not give you: the name and the brand."
sidebar_position: 5
---

## Send a change

Bug fixes, translations and plugins are the most useful things to send.

1. For a bug, open an issue with the steps that show it. For a new feature, open an issue first and say what it is for.
2. Fork the repository and branch from `main`.
3. Write a test that fails without your change, then the change.
4. In the web app, run `php artisan test` and `vendor/bin/pint`. In the smartphone app, run `flutter analyze` and
   `flutter test`.
5. Open a pull request that says what changed and why.

By opening a pull request you agree that your contribution is licensed under the same terms as the project, and that
you have the right to license it. Never commit a key, a password or a `.env` file.

## Report a security problem

Use **Report a vulnerability** on the repository's Security tab on GitHub, not a public issue. Say what you found, how to
reproduce it and what someone could do with it. Don't test against other people's accounts or data. We answer within
three business days.

## The name and the brand

The license covers the code, not the brand. "Hometown Workforce", "Hometown", "Homie", the logo and the gold-and-black
design belong to Hometown Workforce, LLC.

You may say that your product is built on Hometown Workforce's code, or works with Hometown Workforce. You may not run
a fork under the Hometown or Homie name or the logo, or make people think your fork is made, checked or supported by
Hometown Workforce. Before you run a fork for others, change the name, the logo and the brand colors.
