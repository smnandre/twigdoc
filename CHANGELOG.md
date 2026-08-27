# CHANGELOG

## [Unreleased]

### Added

- Read the native documentation comments Twig 3.29 attaches to parsed nodes: `{## ... ##}` before blocks, macros and
  output expressions, and inline `##` lines inside `{% types %}`. They are merged with `@var` annotations field by
  field, native documentation winning.
- `TemplateDefinition::$blocks` and `TemplateDefinition::$macros` carry block and macro documentation. The `show`
  command, the Markdown generator and the HTML portal render them.
- `RuntimeValidator` accepts the Twig type names `number` and `iterable`.

### Changed

- `twig/twig` now requires 3.29 or later. The constraint is `^3.29@dev` until 3.29.0 is released.
