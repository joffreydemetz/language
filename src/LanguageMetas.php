<?php

declare(strict_types=1);

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

namespace JDZ\Language;

/**
 * The metadata of a language, read from resources/metadata-<code>.yml. Only load() sets it.
 */
class LanguageMetas
{
    /** The language and region code, as the translator locale (fr_FR). */
    public protected(set) string $iso;

    /** The IETF tag (fr-FR). */
    public protected(set) string $tag;

    /** The name in the language itself (Français). */
    public protected(set) string $label;

    /** The two-letter code (fr). */
    public protected(set) string $code;

    /** The English name with the tag (French (fr-FR)). */
    public protected(set) string $name;

    /** The inflector name (french, english, spanish); null for the default one. */
    public protected(set) ?string $inflector = null;

    /** Whether the language is written right to left. */
    public protected(set) bool $rtl = false;

    /** The first day of the week, 0 = Sunday, 1 = Monday. */
    public protected(set) int $firstDay = 1;

    /**
     * The locales applyLocale() gives to setlocale(), first match wins.
     *
     * @var string[]
     */
    public protected(set) array $locale;

    /**
     * Set the properties from an array; unknown keys are ignored.
     *
     * @param array<mixed>  $data
     *
     * @throws LanguageException  When $data is empty, a value has the wrong type or a required value is missing.
     */
    public function load(array $data): void
    {
        if (empty($data)) {
            throw new LanguageException('No metadata for the Metas object');
        }

        foreach ($data as $property => $value) {
            if (!property_exists($this, (string) $property)) {
                continue;
            }

            try {
                $this->{$property} = $value;
            } catch (\TypeError $e) {
                throw new LanguageException('Invalid language metadata: ' . $property, 0, $e);
            }
        }

        if (false === $this->isValid()) {
            throw new LanguageException('Invalid language metadata');
        }
    }

    /**
     * Whether iso, tag, label, code, name and locale are set.
     */
    public function isValid(): bool
    {
        return isset($this->iso) && isset($this->tag) && isset($this->label)
          && isset($this->code) && isset($this->name) && isset($this->locale);
    }
}
