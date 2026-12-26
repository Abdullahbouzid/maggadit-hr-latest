<?php

namespace App\Support;

class Locale
{
    /**
     * Return the English variant for English requests, the Arabic one otherwise.
     */
    public static function pick(?string $english, ?string $arabic): string
    {
        $english = trim((string) $english);

        return app()->getLocale() === 'en' && $english !== ''
            ? $english
            : trim((string) $arabic);
    }
}
