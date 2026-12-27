<?php

declare(strict_types=1);

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

namespace JDZ\Language\Inflector;

use Symfony\Component\String\Inflector\InflectorInterface;

/**
 * The inflector of a language with none: every word is its own singular and plural.
 */
class DefaultInflector implements InflectorInterface
{
    public function singularize(string $plural): array
    {
        return [$plural];
    }

    public function pluralize(string $singular): array
    {
        return [$singular];
    }
}
