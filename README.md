# TwigDoc

> Document Twig templates, validate their inputs early, and ship confident UI changes.

&nbsp; ![PHP Version](https://img.shields.io/badge/PHP-8.3+-a5d6a7?logoColor=6AB76E&labelColor=010)
&nbsp; ![CI](https://img.shields.io/github/actions/workflow/status/smnandre/twigdoc/CI.yaml?branch=main&label=Tests&logoColor=white&logoSize=auto&labelColor=010&color=388e3c)
&nbsp; ![Release](https://img.shields.io/github/v/release/smnandre/twigdoc?label=Stable&logoColor=white&logoSize=auto&labelColor=010&color=43a047)
&nbsp; [![GitHub Sponsors](https://img.shields.io/github/sponsors/smnandre?logo=github-sponsors&logoColor=66bb6a&logoSize=auto&label=%20Sponsor&labelColor=010&color=a5d6a7)](https://github.com/sponsors/smnandre)
&nbsp; ![License](https://img.shields.io/github/license/smnandre/twigdoc?label=License&logoColor=white&logoSize=auto&labelColor=010&color=2e7d32)

[TwigDoc](https://github.com/smnandre/twigdoc) is a zero-config companion for Twig projects. It extracts `@var`
annotations and Twig 3.29 native documentation comments, turns them into documentation, and lets you fail fast by
validating template contexts during development, CI, or custom tooling.

---

## Features

*Write documentation where it matters*

: Keep `@block`, `@var`, nullable hints, and array shapes beside the Twig markup they describe, or use the native
`{## ... ##}` comments and `{% types %}` declarations Twig 3.29 understands on its own.

*Generate shareable documentation*

: Build HTML or Markdown portals from annotations with `twigdoc generate`, complete with search, folder trees, and
placeholder coverage tracking.

*Validate template inputs early*

: `TwigDoc::validate()` and the `twigdoc validate` command compare runtime data to the declared contract so CI or local
dev trips on missing fields before reviewers do.

---

## Install

```bash
composer require smnandre/twigdoc
```

The CLI lives in `vendor/bin/twigdoc`; the PHP API is namespaced under `TwigDoc\`.

TwigDoc requires PHP 8.3 and Twig 3.29, the release that attaches documentation comments to parsed nodes.

## Usage

### Generate Reports: `twigdoc generate`

Turn annotations into HTML or Markdown docs for your team:

```bash
vendor/bin/twigdoc generate templates/ --output=docs --format=html --include-empty -vv
open docs/index.html
```

#### HTML output

- `docs/index.html` – a single-page app with a folder tree, responsive layout, and Cmd/Ctrl + K search.
- `docs/twigdoc_data.js` – the structured dataset (`window.TWIGDOC_DATA`) powering the SPA.

#### Markdown output

- `docs/index.md` – a master index with descriptions, variable counts, and links.
- Per-template Markdown files mirroring the template tree (`docs/user/profile.md`, etc.) so you can commit documentation
  next to source.

### Validate Templates: `twigdoc validate`

Fail fast when runtime context deviates from the documented contract:

```php
use TwigDoc\TwigDoc;

TwigDoc::validate(__DIR__.'/templates/user/profile.twig', [
    'username' => 'Ada Lovelace',
    'bio' => null,
    'products' => [],
]);
```

```bash
vendor/bin/twigdoc validate templates/
```

### Show Template Docs: `twigdoc show`

Inspect the parsed documentation for a single template during reviews or pairing:

```bash
vendor/bin/twigdoc show templates/user/profile.twig
```

## Documentation

### Doc blocks

```twig
{#
 # @block User profile
 # @var string $username Display name
 # @var ?string $bio Optional bio
 # @var Product[] $products Purchased products
 #}
<h1>{{ username }}</h1>
```

### Reference

| Directive                         | Example                                                                    | Meaning                                                                 |
|-----------------------------------|----------------------------------------------------------------------------|-------------------------------------------------------------------------|
| `@var <type> $name [description]` | `@var string $title Page title`                                            | Declares a documented variable using PHP-style types.                   |
| Nullable types                    | `@var ?string $bio`                                                        | Allows `null` or omission; non-nullables must exist in runtime context. |
| Arrays                            | `@var Item[] $items`                                                       | Expects an array where every entry matches the inner type.              |
| Scalars                           | `string`, `int`, `float`, `bool` (aliases `integer`, `double`, `boolean`). | Primitives follow PHP naming.                                           |
| `@block ...`                      | `@block Product detail page`                                               | Adds human-friendly copy for docs and search indices.                   |
| Descriptions                      | `@var int $age User age in years`                                          | Optional free text surfaced in HTML/Markdown outputs.                   |

Anything without annotations is ignored unless you pass `--include-empty`, which creates placeholder docs for coverage
tracking.

### Twig 3.29 native doc comments

Twig 3.29 attaches documentation comments to the nodes it parses. TwigDoc reads them and merges them with `@var`
annotations: native documentation wins field by field, annotations fill in what it does not carry.

```twig
{% types {
    ## Display name.
    username: 'string',
    ## Optional biography.
    bio?: 'string',
} %}

{## Renders the profile header. ##}
{% block header %}
    <h1>{{ username }}</h1>
{% endblock %}
```

| Source                                     | Feeds                                                          |
|--------------------------------------------|----------------------------------------------------------------|
| `{% types %}` with inline `##` lines        | Variable name, type, required flag, and description.           |
| `{## ... ##}` before an output expression   | Description of the printed variable.                           |
| `{## ... ##}` before `{% block %}`          | Block documentation, listed by `show` and both generators.     |
| `{## ... ##}` before `{% macro %}`          | Macro documentation, listed by `show` and both generators.     |

Consecutive `{## ... ##}` comments are merged by Twig itself and separated by newlines. Type names come from Twig, so
`number` and `iterable` validate next to the PHP names.

The feature is experimental in Twig and can change. A template TwigDoc cannot parse, because of a syntax error or a
custom tag it does not know, still yields its `@var` annotations.

## Contributing

Contributions, bug reports, and RFCs are welcome! Please open [issues](https://github.com/smnandre/twigdoc/issues)
or [pull requests](https://github.com/smnandre/twigdoc/pulls).

## Licence

[TwigDoc](https://github.com/smnandre/twigdoc) is released under the MIT Licence. See [LICENSE](./LICENSE) for details.
