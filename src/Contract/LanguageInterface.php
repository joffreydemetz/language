<?php

declare(strict_types=1);

namespace JDZ\Language\Contract;

/**
 * What a consumer needs to read strings: get(), getIf() and has().
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
interface LanguageInterface
{
    /** @param array<string, mixed> $parameters */
    public function get(string $key, array $parameters = [], ?string $default = null): string;

    /** @param array<string, mixed> $parameters */
    public function getIf(string $key, array $parameters = [], ?string $default = null): string;

    /** @param array<string, mixed> $parameters Not used: dropped in 3.0.0. */
    public function has(string $key, array $parameters = [], ?string $domain = null, ?string $locale = null): bool;
}
