# Changelog

## 3.0.0 — 2026-12-27

PHP >= 8.5, tested on 8.5 and 8.6, with Symfony 7.4 and 8. The strings come out the same. The 2.1 line stays
open for fixes on PHP 8.2 to 8.4. How to move: [UPGRADE.md](UPGRADE.md).

### Changed

- `load()` leaves the locale of the process alone. It set `LC_ALL`, so `sprintf('%f')` wrote a decimal comma
  in every library after `load('fr')`. `applyLocale()` does it for an application that wants it.
- The properties of `LanguageMetas` are set by `load()` only. A value of the wrong type is refused, not
  converted.
- `loadLangMetadata()` throws a `LanguageException`; it returned `false`.
- The fluent methods declare `: static`, `LanguageMetas::load()` `: void`.
- Symfony 8 is accepted.
- `declare(strict_types=1)` in every file.

### Removed

- `loadYmlFile()`: use `loadYamlFile()`.
- The `$parameters` argument of `has()`, which was never used.

### Tests

- PHPUnit 13.

## 2.1.0 — 2026-12-20

PHP 8.2 to 8.6 compatibility; still `php >=8.2`. Read [UPGRADE.md](UPGRADE.md) for what 3.0.0 changes.

- An invalid default language is replaced by the first valid code given, else by `fr`. It was kept, and `load()` of it threw.
- `$languages` is a list (`[0 => 'fr', 1 => 'en']`): dropping an invalid code left a gap in the keys.
- The loaders, `set()`, `get()`, `getIf()`, `has()`, `plural()`, `pluralize()` and `singularize()` throw a `LanguageException` ("Call load() first") when `load()` has not run. They threw an `Error` on an uninitialised property.
- An inflector class that does not implement `InflectorInterface` is skipped for the default one. It was instantiated, and the typed property threw a `TypeError`.
- `LanguageMetas::load()` throws a `LanguageException` naming the property for a value of the wrong type. It threw a `TypeError`.
- The code shown in the "not available" and "Unable to load" messages keeps only letters, digits, `-` and `_` (anything else is `?`), cut at 16 characters.
- `load()` passes the locales to `setlocale()` as an array (same result).
- The metadata file is checked with `is_file()` instead of `realpath()`.
- Docblocks on every class and method; the `setlocale(LC_ALL)` side effect of `load()` is documented; `loadYmlFile()` is marked "removed in 3.0.0".
- `symfony/yaml` `^7.4.23` (CVE-2026-123792). Keywords: `translation`, `pluralize`, `symfony` added, `core` dropped.
- PHPUnit fails on a deprecation.
- Example: the `am_in_bathroom` key, no `exit()`.

## 2.0.5 — 2026-10-11

- `has()` asks the translator's catalogue (fallback locales included) instead of comparing the translation with the key: a translation equal to its key (`PDF: PDF`) is found, so `get()` returns it instead of the default and `getIf()` returns it instead of echoing the key.

## 2.0.4 — 2026-10-10

- The Spanish metadata `iso` is `es_ES` (it was `es-ES`).
- Tests for placeholders, `getIf()`, `has()` and every language; `composer test-coverage`.

## 2.0.3 — 2026-10-03

- `plural()` passes its domain and locale to the translator (they were given to `get()` as its default).
- The unescaping of `get()` moved to `unescape()`, used by `plural()` too.

## 2.0.2 — 2026-04-09

- PHPUnit 11.

## 2.0.1 — 2026-03-28

- `LanguageInterface` (`get()`, `getIf()`, `has()`), implemented by `Language`.
- `getIf()`: the translation, or `$default` (or the key) when it is missing.

## 2.0.0 — 2025-12-10

- PHP 8.2 and Symfony 7.4.
- `LanguageCode` enum (`fr`, `en`, `es`) and `LanguageException`.
- `Metas` renamed `LanguageMetas`.
- `loadYmlFile()` renamed `loadYamlFile()`; `loadYmlFile()` stays as a deprecated alias.
- Test suite.

## 1.0.1 — 2025-03-06

- Symfony 7.2 (French, English and Spanish inflectors).

## 1.0.0 — 2024-12-20

- First release.
