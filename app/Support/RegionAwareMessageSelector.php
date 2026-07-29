<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Translation\MessageSelector;

/**
 * Laravel's plural rules are keyed by underscored locales such as `pt_PT`, while
 * Democratia uses the BCP 47 form `pt-PT` for its locale and lang directory.
 * Without this, every Portuguese plural silently fell back to the singular.
 */
final class RegionAwareMessageSelector extends MessageSelector
{
    public function getPluralIndex($locale, $number)
    {
        return parent::getPluralIndex(str_replace('-', '_', (string) $locale), $number);
    }
}
