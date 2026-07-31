<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * How a collection of records is laid out. Every index page in the application
 * offers the same two choices, so the toggle, the persisted preference and the
 * query-string value all speak this enum.
 */
enum CollectionViewMode: string
{
    case Card = 'card';
    case List = 'list';

    public function label(): string
    {
        return __('common.view.'.$this->value);
    }

    public function isCard(): bool
    {
        return $this === self::Card;
    }

    public function isList(): bool
    {
        return $this === self::List;
    }

    public static function default(): self
    {
        return self::Card;
    }
}
