<?php

declare(strict_types=1);

namespace App\Enums;

enum ThemePreference: string
{
    case Light = 'light';
    case Dark = 'dark';
    case System = 'system';

    public function label(): string
    {
        return __('themes.'.$this->value);
    }

    /**
     * The value rendered into the document's `data-theme` attribute. System mode
     * emits nothing so the stylesheet's `prefers-color-scheme` rules decide,
     * which keeps the first paint correct without any JavaScript.
     */
    public function documentAttribute(): ?string
    {
        return $this === self::System ? null : $this->value;
    }
}
