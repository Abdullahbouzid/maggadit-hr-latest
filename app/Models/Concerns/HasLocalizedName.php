<?php

namespace App\Models\Concerns;

use App\Support\Locale;

/**
 * Picks the English column when the request runs in English and a translation
 * exists, otherwise falls back to the Arabic source value.
 */
trait HasLocalizedName
{
    public function getDisplayNameAttribute(): string
    {
        return Locale::pick(
            (string) ($this->name_en ?? ''),
            (string) ($this->name_ar ?? ''),
        );
    }

    public function getLocalizedNameAttribute(): string
    {
        return $this->getDisplayNameAttribute();
    }
}
