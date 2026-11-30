# Contributing

Thanks for helping. Bug fixes, translations and plugins are the most useful things to send.

## Before you start

- For a bug, open an issue with the steps that show it, what you expected and what happened.
- For a new feature, open an issue first and say what it is for. Some parts of Hometown stay private (see the
  README), so a change that needs them may not fit here.
- A plugin usually does not need a change here at all: see <https://developers.wfskills.com/docs/build-a-plugin>.

## Making the change

1. Fork the repository and branch from `main`.
2. Install it as the README says.
3. Write a test that fails without your change, then the change.
4. Run `php artisan test` and `vendor/bin/pint` before you push.
5. Open a pull request that says what changed and why, in plain words.

Keep each pull request to one change. Never commit a key, a password or a `.env` file.

## License of what you send

By opening a pull request you agree that your contribution is licensed under the same terms as the project
([LICENSE](LICENSE)), and that you have the right to license it.

## Behavior

Be kind and stay on the work. Harassment of any kind gets a person removed from the project.
