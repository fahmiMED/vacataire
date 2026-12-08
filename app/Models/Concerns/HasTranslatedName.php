<?php

namespace App\Models\Concerns;

/**
 * Renvoie le nom dans la langue courante (name_ar / name_fr / name_en),
 * avec repli sur le français.
 */
trait HasTranslatedName
{
    public function getNameAttribute(): string
    {
        $locale = app()->getLocale();
        return $this->{"name_{$locale}"} ?: ($this->name_fr ?: (string) $this->name_en);
    }
}
