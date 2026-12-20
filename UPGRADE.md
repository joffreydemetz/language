# Upgrade Guide

## From 2.x to 3.0.0

3.0.0 requires **PHP 8.5**. Until you move, stay on `^2.1`: 2.1.0 runs on PHP 8.2 to 8.6 without a deprecation and keeps receiving fixes on the `2.1` branch.

### Requirements

- PHP 8.5 or higher.
- `symfony/translation`, `symfony/string` and `symfony/yaml` `^7.4 || ^8.0`.
- PHPUnit 13 for the test suite.

### Strict types

Every file declares `strict_types=1`. This changes the package's own calls only: a call from your code keeps the rules of your file, so an int given for a `string` parameter is still converted unless your file declares `strict_types` too.

Two values the package used to convert are refused:

- a code in the constructor's `$languages` that is not a string (`[1, 'fr']`) throws a `TypeError`;
- a metadata value of the wrong scalar type (`code: 1`, `firstDay: "1"`) throws a `LanguageException`. The shipped files are right; check an application metadata file loaded through `LanguageMetas::load()`.

### Removed

- `loadYmlFile()`: use `loadYamlFile()`, same arguments.
- The `$parameters` argument of `has()`, which was never used: `has(string $key, ?string $domain = null, ?string $locale = null)`. A call that passes `$domain` or `$locale` by position must drop the `[]` before them. `LanguageInterface::has()` changes the same way.

### Changed

- `load()` no longer calls `setlocale()`. An application that relied on the process locale (dates by `strftime()`, `IntlDateFormatter` without a locale, number formatting) calls `applyLocale()` after `load()`:

  ```php
  $language->load('fr');
  $language->applyLocale(); // setlocale(LC_ALL, ...) with the locales of the metadata
  ```

- `load()`, `loadYamlFiles()`, `loadYamlFile()`, `loadArray()` and `set()` declare `: static`. A subclass that overrides one of them must declare `: static` too, else PHP refuses the class.
- `loadLangMetadata()` returns `array` and throws a `LanguageException` when the file is missing, empty or not valid YAML. A subclass that called it and tested `false` catches the exception instead.
- The properties of `LanguageMetas` are `readonly`: set them through `load()` only.
- Every method declares its parameter and return types.
