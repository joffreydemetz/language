<?php

declare(strict_types=1);

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

namespace JDZ\Language;

/**
 * The supported languages; each has a resources/metadata-<code>.yml.
 */
enum LanguageCode: string
{
    case FRENCH = 'fr';
    case ENGLISH = 'en';
    case SPANISH = 'es';

    /**
     * Whether a string is a supported language code (case-sensitive).
     */
    public static function isValid(string $value): bool
    {
        return self::tryFrom($value) !== null;
    }
}
