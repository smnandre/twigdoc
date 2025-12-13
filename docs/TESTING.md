# Testing TwigDoc

> Last updated: 2025-12-13

This document walks through the checks that keep TwigDoc healthy. Running all of them locally before opening a pull request is strongly recommended.

---

## 1. Install Dependencies

```bash
composer install
```

This pulls the locked PHPUnit, PHPStan, Symfony Console, and other vendor packages required for both running the CLI and executing the test suite.

---

## 2. Run PHPUnit

```bash
vendor/bin/phpunit
```

* Uses `phpunit.dist.xml` (PHPUnit 12 config).
* Discovers every test in `tests/` (unit, functional, CLI integration).
* Exits non-zero on failure or risky tests; CI treats that as a blocker.

### Focused Runs

```bash
# Only command tests
vendor/bin/phpunit tests/Command

# With TestDox output for readability
vendor/bin/phpunit --testdox
```

---

## 3. Generate Coverage (Optional but Encouraged)

```bash
XDEBUG_MODE=coverage vendor/bin/phpunit --coverage-html build/coverage
```

* Requires Xdebug or PCOV (already configured on CI).
* Outputs an HTML dashboard under `build/coverage/index.html` (~95% line coverage currently).
* Clean up the `build/coverage` folder before committing.

---

## 4. Static Analysis with PHPStan

```bash
vendor/bin/phpstan analyse
```

* Runs at the maximum level defined in `phpstan.dist.neon`.
* Ensures strict typing for the parser, validator, and CLI commands.

---

## 5. Manual Smoke Tests (Optional)

Useful when working on the HTML/Markdown generators or documentation flow:

```bash
# Generate HTML docs from fixtures
vendor/bin/twigdoc generate tests/fixtures/templates --format=html --include-empty -vv
open docs/index.html

# Generate Markdown docs
vendor/bin/twigdoc generate tests/fixtures/templates --format=markdown --include-empty
```

Double-check the sidebar, search, and placeholder entries in the HTML SPA, and skim the Markdown files for formatting regressions.

---

## 6. Pre-PR Checklist

- [ ] `composer install`
- [ ] `vendor/bin/phpunit`
- [ ] `vendor/bin/phpstan analyse`
- [ ] (Optional) Coverage report or manual doc generation
- [ ] README / docs updated if behaviour changed

Keeping this checklist green makes reviews faster and shields the main branch from regressions.
