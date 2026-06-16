# Contributing

Thanks for considering a contribution to `laravel-guardrails`. Bug reports, ideas, and pull requests are all welcome.

## Getting started

1. Fork the repository and clone your fork.
2. Install dependencies:

   ```bash
   composer install
   ```

3. Create a branch for your change:

   ```bash
   git checkout -b feature/short-description
   ```

## Before you open a pull request

Please make sure the full quality gate passes locally:

```bash
composer test      # Pest test suite
composer analyse   # PHPStan (level 6)
composer format    # Laravel Pint (code style)
```

- Add or update tests for any behavior you change. New features should ship with coverage.
- Keep changes focused; one logical change per pull request is easier to review.
- Update the `README.md` and `CHANGELOG.md` when your change affects usage or behavior.

## Coding standards

- Code style is enforced by [Laravel Pint](https://laravel.com/docs/pint). Run `composer format` before committing.
- Static analysis is enforced by [PHPStan](https://phpstan.org) at level 6 (`composer analyse`).
- Target PHP 8.3+ and Laravel 12/13, matching `composer.json`.

## Commit messages

We follow [Conventional Commits](https://www.conventionalcommits.org/):

```
feat: add tokenize redaction strategy
fix: avoid false positive on IBAN detection
docs: clarify policy configuration
test: cover the retry strategy path
```

## Reporting bugs

Open an issue with:

- The package, PHP, and Laravel versions.
- A minimal reproduction (a small pipeline and the input that triggers it).
- What you expected to happen and what actually happened.

## Security

If you discover a security vulnerability, please do not open a public issue. Email the maintainers privately so it can be addressed before disclosure.

## Pull request process

1. Push your branch and open a pull request against `main`.
2. Make sure CI (tests, PHPStan, Pint) is green.
3. A maintainer will review and merge. Releases are tagged following [SemVer](https://semver.org).

By contributing, you agree that your contributions will be licensed under the MIT License.
