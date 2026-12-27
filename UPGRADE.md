# Upgrade Guide

## From 2.x to 3.0.0

3.0.0 requires **PHP 8.5** and runs on 8.6, with Symfony 7.4 or 8. On PHP 8.2 to 8.4, stay on the 2.1 line
(`^2.1`): it still gets fixes.

### The locale of the process

`load()` no longer calls `setlocale()`. If your application reads the locale (`setlocale(LC_ALL, '0')`) to
format dates, or counts on a decimal comma, call `applyLocale()` after `load()`:

```php
$language->load('fr');
$language->applyLocale(); // setlocale(LC_ALL, ...) with the locales of the metadata
```

It returns `false` when the system has none of these locales. Without the call, dates formatted from the
process locale come out in the server's language.

### Removed

| 2.x | 3.0.0 |
|---|---|
| `loadYmlFile()` (deprecated since 2.0.0) | `loadYamlFile()`: same arguments |
| `has($key, $parameters, $domain, $locale)` | `has($key, $domain, $locale)`: drop the `[]`. `LanguageInterface::has()` too |

### If you extend `Language`

- `load()`, `loadYamlFiles()`, `loadYamlFile()`, `loadArray()` and `set()` declare `: static`. An override must
  declare it too, else PHP refuses the class.
- `loadLangMetadata()` returns an array and throws a `LanguageException` when the file is missing, empty or
  not valid YAML. It returned `false`.

### Metadata

- The properties of `LanguageMetas` can be read, not set: use `load()`.
- A value of the wrong type (`code: 1`, `firstDay: "1"`) is a `LanguageException`; it was converted. The files
  of the package are right; check one of your own.
- A code that is not a string (`[1, 'fr']`) given to the constructor is a `TypeError`.

### Also in 3.0.0

- `declare(strict_types=1)` in every file. It applies to the package's own code: how your code calls it
  does not change.
- PHPUnit 13 for the package's own tests.
