# Contributing

Thanks for your interest in contributing! :tada:

## Issues

Found a bug or have a feature request? [Create an issue](https://github.com/Open-WP-Club/taxonomy-showcase-WooCommerce/issues/new).

### Bug Reports
Please include:
- WordPress version
- PHP version
- Plugin version
- Steps to reproduce
- Expected vs actual behavior
- Any error messages or logs

### Feature Requests
Describe the problem you want to solve and why the feature would be useful.

## Pull Requests

1. **Fork** the repository
2. **Create a branch** for your changes: `git checkout -b feature-name`
3. **Make your changes** following our coding standards
4. **Test** your changes on a WordPress installation
5. **Commit** with clear messages describing your changes
6. **Push** to your fork and submit a pull request

### Code Standards

- Follow the [Open WP Club plugin standards](https://github.com/Open-WP-Club/.github/blob/main/STANDARDS.md) and the [WordPress Coding Standards](https://developer.wordpress.org/coding-standards/)
- Sanitize every input and escape every output
- Wrap user-facing strings in gettext calls with the plugin's text domain
- Support PHP 8.2+ and the current WordPress version with the 2–3 major versions before it; no code for older versions

## Project layout

```
taxonomy-showcase-woocommerce.php  header, constants, requires and every hook
includes/blocks.php                block registration and the render functions
includes/rest-api.php              REST routes for the editors (taxonomies, terms)
includes/term-image-fields.php     the Image field on term screens
includes/class-tswc-term-image.php the image fallback chain
includes/admin.php                 translations, setting, Plugins screen links
src/<block>/                       block.json, editor (edit.js), styles, render.php
src/shared/                        editor controls and helpers both blocks use
assets/                            admin script and styles of the Image field
languages/                         the .pot and translations (Bulgarian)
bin/make-translations.py           rebuilds the translation files
tests/Unit/                        PHPUnit tests (Brain Monkey)
tests/js/                          node --test tests (jsdom)
```

`build/` is made by `pnpm run build` and is not committed; the release zip contains it.

## Tests

```bash
composer test   # PHPUnit
pnpm test       # node --test tests/js
```

One test fails when `build/` is older than `src/`: run `pnpm run build`.

## Translations

The text domain is `taxonomy-showcase-woocommerce`. After changing strings, build the blocks and run

```bash
pnpm run build
python3 bin/make-translations.py
```

It regenerates `languages/taxonomy-showcase-woocommerce.pot`, updates every `.po` from it, and builds the `.mo`, the `.l10n.php` and the JSON files the editor scripts load. Translate the new empty strings in the `.po` files, then run it again. It needs GNU gettext; with WP-CLI, `wp i18n make-pot`, `make-mo`, `make-php` and `make-json` do the same.

A new language: copy the `.pot` to `languages/taxonomy-showcase-woocommerce-<locale>.po`, fill in its header and translations, and run the script.

## Quality checks

`composer install` also installs git hooks from
[openwpclub/dev-tools](https://github.com/Open-WP-Club/dev-tools): the
pre-commit hook checks the staged files (coding standard and security sniffs,
secrets, `ABSPATH` guards), the pre-push hook runs every check, PHPStan and the
tests included. Run them yourself with `composer check`, and let PHPCS fix the
formatting with `vendor/bin/owc-check --fix`. CI runs the same checks.

The code passes every check with no baseline: keep it that way.

## Questions?

Feel free to open an issue for any questions about contributing.
