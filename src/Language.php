<?php

declare(strict_types=1);

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

namespace JDZ\Language;

use JDZ\Language\Contract\LanguageInterface;
use Symfony\Component\Translation\Translator;
use Symfony\Component\Translation\Loader\ArrayLoader;
use Symfony\Component\Translation\Loader\YamlFileLoader;
use Symfony\Component\String\Inflector\InflectorInterface;
use Symfony\Component\Yaml\Yaml;
use Symfony\Component\Yaml\Exception\ParseException;

/**
 * The strings of one language, on top of the Symfony translator.
 *
 * Build it with the languages the site offers, call load() with the active one,
 * then add the strings (loadYamlFile(), loadArray(), set()) and read them back
 * (get(), getIf(), has(), plural()). Every other method throws a LanguageException
 * until load() has run.
 */
class Language implements LanguageInterface
{
    /**
     * The languages offered, default first: a list of the valid codes given.
     *
     * @var string[]
     */
    public array $languages;

    /** The default language: the code given if valid, else the first valid one given, else fr. */
    public string $defaultLang;

    /** The metadata of the loaded language (set by load()). */
    public LanguageMetas $metadata;

    /** The inflector of the loaded language (set by load()). */
    public ?InflectorInterface $inflector = null;

    /** The translator holding the strings (set by load()). */
    public Translator $translator;

    /**
     * @param string[]     $languages    The language codes offered; invalid codes are dropped.
     * @param string|null  $defaultLang  The default code; fr when null. An invalid code is replaced
     *                                   by the first valid one of $languages, else by fr.
     */
    public function __construct(array $languages = [], ?string $defaultLang = null)
    {
        $this->defaultLang = $defaultLang ?? LanguageCode::FRENCH->value;
        $this->languages = $this->determineLanguages($languages);
    }

    /**
     * Load a language: its metadata, a new translator and its inflector.
     *
     * The locale of the process is left alone: see applyLocale().
     *
     * @param string  $lang  A two-letter code (fr, en, es).
     *
     * @throws LanguageException  When the code is not supported or its metadata cannot be read.
     */
    public function load(string $lang): static
    {
        if (!LanguageCode::isValid($lang)) {
            throw new LanguageException('Requested language ' . $this->printableCode($lang) . ' is not available. '
              . 'Choose one of ' . implode(', ', array_map(fn(LanguageCode $case) => $case->value, LanguageCode::cases())));
        }

        $this->metadata = $this->determineMetadata($lang);

        $this->translator = new Translator($this->metadata->iso);
        $this->translator->addLoader('array', new ArrayLoader());
        $this->translator->addLoader('yaml', new YamlFileLoader());

        $this->inflector = $this->determineInflector($this->metadata->inflector);

        return $this;
    }

    /**
     * Set the locale of the whole process to the loaded language: setlocale(LC_ALL, ...) with
     * the locales of the metadata. LC_NUMERIC changes too, so sprintf('%f') then writes a
     * decimal comma in French, for every library.
     *
     * @return bool  False when the system has none of these locales: nothing changed.
     *
     * @throws LanguageException  When load() has not run.
     */
    public function applyLocale(): bool
    {
        $this->requireLoaded();

        return false !== \setlocale(\LC_ALL, $this->metadata->locale);
    }

    /**
     * The valid codes of $languages, default first, without duplicates, as a list.
     * Replaces an invalid default with the first valid code, else with fr.
     *
     * @param string[]  $languages
     * @return string[]
     */
    protected function determineLanguages(array $languages = []): array
    {
        \array_unshift($languages, $this->defaultLang);

        foreach ($languages as $i => $language) {
            if (!LanguageCode::isValid($language)) {
                unset($languages[$i]);
            }
        }

        $languages = \array_values(\array_unique($languages));

        if ([] === $languages) {
            $languages = [LanguageCode::FRENCH->value];
        }

        $this->defaultLang = $languages[0];

        return $languages;
    }

    /**
     * @throws LanguageException  When the metadata file is missing, empty, unreadable or invalid.
     */
    protected function determineMetadata(string $lang): LanguageMetas
    {
        $metadata = new LanguageMetas();
        $metadata->load($this->loadLangMetadata($lang));

        return $metadata;
    }

    /**
     * The inflector named by the metadata: JDZ\Language\Inflector\<Name>Inflector,
     * else Symfony\Component\String\Inflector\<Name>Inflector, else the default one.
     * A class that does not implement InflectorInterface is skipped.
     *
     * @param string|null  $inflector  The name (french, english, ...); null for the default one.
     */
    protected function determineInflector(?string $inflector): InflectorInterface
    {
        $name = \ucfirst($inflector ?? 'default');

        foreach (['JDZ\\Language\\Inflector\\', 'Symfony\\Component\\String\\Inflector\\'] as $namespace) {
            $use = $namespace . $name . 'Inflector';

            if (\class_exists($use) && \is_subclass_of($use, InflectorInterface::class)) {
                return new $use();
            }
        }

        return new Inflector\DefaultInflector();
    }

    /**
     * The metadata of a language, from resources/metadata-<lang>.yml.
     *
     * @return array<mixed>
     *
     * @throws LanguageException  When the file is missing, empty or not valid YAML.
     */
    protected function loadLangMetadata(string $lang): array
    {
        $file = __DIR__ . '/../resources/metadata-' . $lang . '.yml';

        $message = 'Unable to load language metas for ' . $this->printableCode($lang);

        if (!\is_file($file)) {
            throw new LanguageException($message);
        }

        try {
            $data = Yaml::parseFile($file);
        } catch (ParseException $e) {
            throw new LanguageException($message, 0, $e);
        }

        if (empty($data) || !\is_array($data)) {
            throw new LanguageException($message);
        }

        return $data;
    }

    /**
     * Add the strings of several YAML files.
     *
     * @param string[]     $resources  The file paths.
     * @param string|null  $locale     The locale they belong to; the loaded language when null.
     */
    public function loadYamlFiles(array $resources, ?string $locale = null, string $domain = 'messages'): static
    {
        foreach ($resources as $resource) {
            $this->loadYamlFile($resource, $locale, $domain);
        }
        return $this;
    }

    /**
     * Add the strings of a YAML file (key: value pairs). The file is read when
     * the first string is asked for.
     *
     * @param string       $resource  The file path.
     * @param string|null  $locale    The locale it belongs to; the loaded language when null.
     */
    public function loadYamlFile(string $resource, ?string $locale = null, string $domain = 'messages'): static
    {
        $this->requireLoaded();

        if (null === $locale) {
            $locale = $this->metadata->iso;
        }

        $this->translator->addResource('yaml', $resource, $locale, $domain);

        return $this;
    }

    /**
     * Add strings from an array (key => value pairs); a nested array gives dotted
     * keys (['a' => ['b' => 'x']] is a.b).
     *
     * @param array<string, mixed>  $strings
     * @param string|null           $locale   The locale they belong to; the loaded language when null.
     */
    public function loadArray(array $strings, ?string $locale = null, string $domain = 'messages'): static
    {
        $this->requireLoaded();

        if (null === $locale) {
            $locale = $this->metadata->iso;
        }

        $this->translator->addResource('array', $strings, $locale, $domain);

        return $this;
    }

    /**
     * Add one string.
     *
     * @param string|null  $locale  The locale it belongs to; the loaded language when null.
     */
    public function set(string $key, mixed $value, ?string $locale = null, string $domain = 'messages'): static
    {
        $this->loadArray([$key => $value], $locale, $domain);
        return $this;
    }

    /**
     * The string of a key, its parameters replaced, its nested keys resolved
     * (***OTHER_KEY***, see trans()) and \t, \n and \\ unescaped.
     *
     * @param array<string, mixed>  $parameters  Replacements, as given to the Symfony translator.
     * @param string|null           $default     Returned when the key is missing; when null, the key itself is.
     */
    public function get(string $key, array $parameters = [], ?string $default = null): string
    {
        if ('' === $key) {
            return '';
        }

        if (false === $this->has($key) && null !== $default) {
            return $default;
        }

        return $this->unescape($this->trans($key, $parameters));
    }

    /**
     * Like get(), but a missing key returns $default, or the key when $default is
     * empty.
     *
     * @param array<string, mixed>  $parameters
     */
    public function getIf(string $key, array $parameters = [], ?string $default = null): string
    {
        if ('' === $key || false === $this->has($key)) {
            return $default ?: $key;
        }
        return $this->get($key, $parameters);
    }

    /**
     * Whether the catalogue holds the key (fallback locales included).
     *
     * @param string|null  $domain  messages when null.
     * @param string|null  $locale  The translator locale when null.
     */
    public function has(string $key, ?string $domain = null, ?string $locale = null): bool
    {
        $this->requireLoaded();

        return $this->translator->getCatalogue($locale ?? $this->translator->getLocale())->has($key, $domain ?? 'messages');
    }

    /**
     * Turn the escapes \\, \t and \n of a string into a backslash, a tab and a new line.
     */
    protected function unescape(string $string): string
    {
        return str_replace(['\\\\', '\t', '\n'], ["\\", "\t", "\n"], $string);
    }

    /**
     * Translate a key and resolve its nested keys: ***OTHER_KEY*** (three or more
     * stars each side, a key of capital letters and underscores) is replaced by the
     * translation of OTHER_KEY, with the same parameters, up to five levels deep.
     *
     * @param array<string, mixed>  $parameters
     * @param int                   $pass        The nesting level (internal).
     */
    protected function trans(string $key, array $parameters = [], ?string $domain = null, ?string $locale = null, int $pass = 1): string
    {
        $this->requireLoaded();

        $string = $this->translator->trans($key, $parameters, $domain, $locale);

        /**
         * replace nested translations
         */
        if (preg_match("/[\*]{3,}([A-Z_]+)[\*]{3,}/", $string)) {
            if ($pass > 5) {
                return $string;
            }

            $string = preg_replace_callback(
                "/[\*]{3,}([A-Z_]+)[\*]{3,}/",
                fn($m) => $this->trans($m[1], $parameters, $domain, $locale, $pass + 1),
                $string,
            ) ?? $string;
        }

        return $string;
    }

    /**
     * The string of a key for a count: %count% is set to $count, so an ICU or
     * pipe-separated plural string picks its form.
     *
     * @param array<string, mixed>  $parameters
     */
    public function plural(string $key, int $count = 0, array $parameters = [], ?string $domain = null, ?string $locale = null): string
    {
        $parameters['%count%'] = $count;
        return $this->unescape($this->trans($key, $parameters, $domain, $locale));
    }

    /**
     * The plural of a word, by the inflector of the loaded language (its first proposal).
     */
    public function pluralize(string $string): string
    {
        $words = $this->requireInflector()->pluralize($string);
        return $words[0];
    }

    /**
     * The singular of a word, by the inflector of the loaded language (its first proposal).
     */
    public function singularize(string $string): string
    {
        $words = $this->requireInflector()->singularize($string);
        return $words[0];
    }

    /**
     * @throws LanguageException  When load() has not run.
     */
    private function requireLoaded(): void
    {
        if (!isset($this->translator)) {
            throw new LanguageException('Call load() first: no language is loaded');
        }
    }

    /**
     * @throws LanguageException  When load() has not run.
     */
    private function requireInflector(): InflectorInterface
    {
        if (null === $this->inflector) {
            throw new LanguageException('Call load() first: no language is loaded');
        }

        return $this->inflector;
    }

    /**
     * A code as it can be shown in a message: letters, digits, - and _ kept,
     * anything else as ?, cut at 16 characters.
     */
    private function printableCode(string $code): string
    {
        return (string) \preg_replace('/[^A-Za-z0-9_-]/', '?', \substr($code, 0, 16));
    }
}
