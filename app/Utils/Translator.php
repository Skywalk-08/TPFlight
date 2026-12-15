<?php

declare(strict_types=1);

namespace App\Utils;

/**
 * Loads translation dictionaries from app/lang/{locale}.php.
 * Only the texts change between languages — views and logic are not duplicated.
 */
final class Translator
{
    public const SUPPORTED = ['fr', 'en'];
    public const DEFAULT_LOCALE = 'fr';

    /**
     * @return array<string, string>
     */
    public static function load(string $locale, string $langDir): array
    {
        if (!in_array($locale, self::SUPPORTED, true)) {
            $locale = self::DEFAULT_LOCALE;
        }

        $path = rtrim($langDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $locale . '.php';
        if (!is_file($path)) {
            $path = rtrim($langDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . self::DEFAULT_LOCALE . '.php';
        }

        $data = is_file($path) ? require $path : [];

        return is_array($data) ? $data : [];
    }

    public static function normalize(string $locale): string
    {
        return in_array($locale, self::SUPPORTED, true) ? $locale : self::DEFAULT_LOCALE;
    }
}
