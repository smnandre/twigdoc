# TwigDoc

> Document Twig templates, validate their inputs early, and ship confident UI changes.

&nbsp; ![PHP Version](https://img.shields.io/badge/PHP-8.3+-a5d6a7?logoColor=6AB76E&labelColor=010)
&nbsp; ![CI](https://img.shields.io/github/actions/workflow/status/smnandre/twigdoc/CI.yaml?branch=main&label=Tests&logoColor=white&logoSize=auto&labelColor=010&color=388e3c)
&nbsp; ![Release](https://img.shields.io/github/v/release/smnandre/twigdoc?label=Stable&logoColor=white&logoSize=auto&labelColor=010&color=43a047)
&nbsp; [![GitHub Sponsors](https://img.shields.io/github/sponsors/smnandre?logo=github-sponsors&logoColor=66bb6a&logoSize=auto&label=%20Sponsor&labelColor=010&color=a5d6a7)](https://github.com/sponsors/smnandre)
&nbsp; ![License](https://img.shields.io/github/license/smnandre/twigdoc?label=License&logoColor=white&logoSize=auto&labelColor=010&color=2e7d32)

TwigDoc is a zero-config companion for Twig projects. It extracts `@var` annotations, turns them into documentation, and
lets you fail fast by validating template contexts during development, CI, or custom tooling.

---

## Table of Contents

1. [Why TwigDoc](#why-twigdoc)
2. [Features at a Glance](#features-at-a-glance)
3. [Installation](#installation)
4. [Quick Start](#quick-start)
5. [CLI Cheat Sheet](#cli-cheat-sheet)
6. [Validation Workflow](#validation-workflow)
7. [Annotation Reference](#annotation-reference)
8. [Documentation Outputs](#documentation-outputs)
9. [Project Anatomy](#project-anatomy)
10. [Development & QA](#development--qa)
11. [Contributing](#contributing)
12. [License](#license)

---

## Why TwigDoc

* Capture template contracts where developers already look: inside the template.
* Share trustworthy docs with designers, QA, and backend partners.
* Catch missing variables, wrong types, or stale assumptions before a PR ships.
* Keep everything framework-agnostic—works anywhere Twig runs.

## Features at a Glance

| Capability           | Description                                                                           |
|----------------------|---------------------------------------------------------------------------------------|
| Annotation parser    | Reads `@var`, `@block`, nullable hints, and array shapes directly from Twig comments. |
| Validation API       | `TwigDoc::validate()` compares runtime context data against documented expectations.  |
| CLI tooling          | `generate`, `validate`, and `show` commands for docs and CI enforcement.              |
| HTML docs            | Rich SPA with search, dark-mode friendly palette, and nested tree navigation.         |
| Markdown docs        | Per-template Markdown plus an index for static sites, wikis, or Git browsing.         |
| Zero-config defaults | Works out-of-the-box with the standard `templates/` + `docs/` layout.                 |
| Verbose insights     | `-v/-vv` modes list documented, placeholder, and skipped templates while generating.  |

## Installation

```bash
composer require smnandre/twigdoc
```

No service configuration is required. The CLI lives in `vendor/bin/twigdoc`; the PHP API is namespaced under `TwigDoc\`.

## Quick Start

1. **Annotate a template**
   ```twig
   {#
    # @block User profile
    # @var string $username Display name
    # @var ?string $bio Optional bio
    # @var Product[] $products Purchased products
    #}
   <h1>{{ username }}</h1>
   ```
2. **Validate before rendering**
   ```php
   use TwigDoc\TwigDoc;

   $template = __DIR__.'/templates/user/profile.twig';
   TwigDoc::validate($template, [
       'username' => 'Ada Lovelace',
       'bio' => null,
       'products' => [],
   ]);
   ```
3. **Generate docs**
   ```bash
   vendor/bin/twigdoc generate templates/ --output=docs --format=html
   open docs/index.html
   ```

## CLI Cheat Sheet

| Command                        | Purpose                                     | Highlights                                       |
|--------------------------------|---------------------------------------------|--------------------------------------------------|
| `twigdoc generate <templates>` | Build HTML or Markdown docs.                | `--format=html                                   |markdown`, `--include-empty` to create placeholders for undocumented files, `-vv` for per-template logs. |
| `twigdoc validate <templates>` | Ensure every template contains annotations. | Fails CI when required documentation is missing. |
| `twigdoc show <template>`      | Print documentation for a single file.      | Perfect for PR reviews or pairing sessions.      |

Examples:

```bash
# HTML docs with placeholders and verbose logging
vendor/bin/twigdoc generate templates/ --format=html --include-empty -vv

# Enforce docs in CI
vendor/bin/twigdoc validate templates/

# Inspect one template
vendor/bin/twigdoc show templates/user/profile.twig
```

## Annotation Reference

| Directive                         | Example                                                                      | Meaning                                                                                           |
|-----------------------------------|------------------------------------------------------------------------------|---------------------------------------------------------------------------------------------------|
| `@var <type> $name [description]` | `@var string $title Page title`                                              | Declares a documented variable. Types follow PHP syntax (`int`, `bool`, `My\Class`, `Product[]`). |
| Nullable types                    | `@var ?string $bio`                                                          | Allows `null` or omission. Non-nullable vars must be present.                                     |
| Arrays                            | `@var Item[] $items`                                                         | Expects an array where every entry is an `Item`.                                                  |
| Scalars                           | `string`, `int`, `float`, `bool` (+ aliases `integer`, `double`, `boolean`). |
| `@block ...`                      | `@block Product detail page`                                                 | Adds a human-friendly description for docs and search.                                            |
| Descriptions                      | `@var int $age User age in years`                                            | Optional free text, shown in HTML/Markdown and search.                                            |

Anything without annotations is ignored unless you pass `--include-empty`, which creates placeholder docs so teams can
track coverage and fill gaps later.

## Documentation Outputs

### HTML

Running `twigdoc generate --format=html` produces:

- `docs/index.html` – a single-page app with a folder tree, search (Cmd/Ctrl + K), and responsive layout.
- `docs/twigdoc_data.js` – the structured dataset (`window.TWIGDOC_DATA`) used by the SPA.

### Markdown

Running `twigdoc generate --format=markdown` produces:

- `docs/index.md` – master index with descriptions and variable counts.
- One Markdown file per template (`docs/user/profile.md`, etc.). Directory structure mirrors the template tree, so you
  can commit docs next to your source.

## Development & QA

```bash
# Install dependencies
composer install

# Run PHPUnit (all suites)
vendor/bin/phpunit

# Static analysis (max level)
vendor/bin/phpstan analyse
```

Tips:

- Use `vendor/bin/phpunit --testsuite default --testdox` for a narrative test breakdown.
- `XDEBUG_MODE=coverage vendor/bin/phpunit --coverage-html build/coverage` generates detailed coverage reports (~96%
  lines covered today).
- Lint TwigDoc itself with `phpstan` before submitting PRs; CI will do the same.

## Contributing

Contributions, bug reports, and RFCs are welcome! Please:

* [RFC / Issues](https://github.com/smnandre/twigdoc/issues)
* [Pull Requests](https://github.com/smnandre/twigdoc/pulls)

## License

[Twig Metrics](https://github.com/smnandre/twigdoc) is licensed under the MIT
License. See the [LICENSE](./LICENSE) file for details.
