<?php

declare(strict_types=1);

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

namespace JDZ\Language;

/**
 * An unsupported language, unreadable metadata, or a call made before load().
 */
class LanguageException extends \Exception {}
