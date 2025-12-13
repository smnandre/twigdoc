# Contributing to TwigDoc

Thank you for your interest in improving TwigDoc! This guide explains how to propose changes, report issues, and build confidence before opening a pull request.

---

## Code of Conduct

By participating you agree to be respectful, constructive, and inclusive. If you encounter behaviour that violates those principles, please contact the maintainers via the issue tracker.

---

## Getting Started

1. **Fork + clone** the repository.
2. **Install dependencies**:
   ```bash
   composer install
   ```
3. **Read** [`README.md`](../README.md) for an overview of architecture, CLI usage, and validation workflow.
4. **Skim** [`TESTING.md`](TESTING.md) to understand the checks expected in CI.

---

## Branch & Commit Guidelines

* Use feature branches (`feature/html-refactor`, `fix/parser-nullable`) rather than pushing to `main`.
* Keep commits focused and meaningful. Squash trivial “fix typo” commits when possible.
* Reference issues in commit messages (e.g., `Fixes #123`) when applicable.

---

## Pull Request Checklist

Before marking a PR ready for review:

- [ ] Tests pass locally (`vendor/bin/phpunit`).
- [ ] Static analysis passes (`vendor/bin/phpstan analyse`).
- [ ] Documentation reflects the change (README/TESTING/CHANGELOG/etc.).
- [ ] Added or updated tests cover the behaviour change.
- [ ] No stray debug artifacts (`docs/`, `build/coverage/`, temporary files).

Include a concise summary of the change, why it’s needed, and any follow-up work. Screenshots or terminal output are welcome for CLI/HTML improvements.

---

## Reporting Issues

If you hit a bug or have a feature request:

1. Search existing issues to avoid duplicates.
2. Provide reproduction steps (template snippets, CLI commands, stack traces).
3. Mention your PHP version, Twig version, and operating system if relevant.

---

## Coding Standards

* PHP 8.4+ strict typing (`declare(strict_types=1);`).
* Follow the existing code style; run `phpcbf` or your editor formatter if configured.
* Prefer small, well-named methods and early returns.
* Tests live under `tests/` mirroring the `src/` structure.

---

## Release Process

Maintainers will:
* Update `CHANGELOG.md`.
* Tag releases on GitHub.
* Publish new versions to Packagist.

Community members are encouraged to help by verifying RC branches and reporting regressions quickly.

---

Thank you for helping make TwigDoc a reliable companion for Twig developers!
