<?php

declare(strict_types=1);

namespace App\Enums;

enum PollVisibility: string
{
    case Public = 'public';
    case Private = 'private';

    public function label(): string
    {
        return __('enums.poll_visibility.'.$this->value.'.label');
    }

    public function description(): string
    {
        return __('enums.poll_visibility.'.$this->value.'.description');
    }

    public function isPublic(): bool
    {
        return $this === self::Public;
    }

    public function isPrivate(): bool
    {
        return $this === self::Private;
    }
}
